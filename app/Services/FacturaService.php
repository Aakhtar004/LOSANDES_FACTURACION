<?php
namespace App\Services;
use App\Models\{Factura, FacturaAuditoria, Log};
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
class FacturaService
{
    public function snapshot(Factura $factura): array
    {
        $factura->load(['almacenajes','salidas','pagos']);
        $data = Arr::only($factura->getAttributes(), $factura->getFillable());
        foreach (['almacenajes','salidas','pagos'] as $relation) {
            $data[$relation] = $factura->$relation->map(fn ($row) => Arr::except($row->getAttributes(), ['id_almacenaje','id_salida','id_pago','id_factura','created_at','updated_at','subtotal','monto_pen']))->all();
        }
        return $data;
    }
    public function registrar(Factura $factura, array $antes, string $tipo): void
    {
        $despues = $this->snapshot($factura);
        if ($antes == $despues && $tipo !== 'Eliminación') return;
        FacturaAuditoria::create(['id_factura'=>$factura->id_factura,'id_usuario'=>Auth::id(), 'usuario'=>Auth::user()?->nombre ?? 'Sistema', 'tipo'=>$tipo, 'antes'=>$antes, 'despues'=>$despues]);
        Log::create(['tipo'=>$tipo, 'mensaje'=>"Factura #{$factura->id_factura}", 'id_usuario'=>Auth::id()]);
    }
    public function guardar(array $data, ?Factura $factura = null): Factura
    {
        return DB::transaction(function () use ($data, $factura) {
            $existe = $factura !== null;
            if ($existe) {
                $factura = Factura::whereKey($factura->getKey())->lockForUpdate()->firstOrFail();
                abort_unless((int)$factura->id_usuario_creador === (int)Auth::id(), 403);

                if (! empty($data['_version']) && $factura->updated_at?->toISOString() !== $data['_version']) {
                    throw ValidationException::withMessages([
                        '_version' => 'La factura fue modificada por otro proceso. Recarga la página antes de guardar.',
                    ]);
                }
            }
            $antes = $existe ? $this->snapshot($factura) : [];
            $factura ??= new Factura;
            $cabecera = Arr::except($data, ['salidas','pagos','almacenajes','_version']);
            $cabecera['id_usuario_creador'] = $existe ? $factura->id_usuario_creador : Auth::id();
            $cabecera['estado_manual'] = !empty($data['estado_factura']);
            $cabecera['estado_factura'] = $data['estado_factura'] ?: 'PENDIENTE';
            // Once edited, the new salida collection is authoritative, including an empty collection.
            foreach (['balanza','zofra','formato','carga','hora_extra','tramite'] as $key) $cabecera['costo_sal_'.$key] = 0;
            $factura->fill($cabecera)->save();
            foreach (['almacenajes','salidas','pagos'] as $relation) {
                $factura->$relation()->delete();
                foreach ($data[$relation] ?? [] as $row) {
                    if ($relation === 'almacenajes') {
                        if ((float)$row['monto_original'] <= 0) continue;
                        $row['tipo_cambio'] = $row['moneda'] === 'USD' ? $row['tipo_cambio'] : 1;
                        $row['monto_base'] = round($row['monto_original'] * $row['tipo_cambio'], 2);
                    }
                    if ($relation === 'pagos' && $row['moneda'] === 'PEN') $row['tipo_cambio'] = 1;
                    $factura->$relation()->create($row);
                }
            }
            $factura->load(['salidas','almacenajes','pagos']);
            $factura->calcularTotal();
            if (!$factura->estado_manual) $factura->calcularEstadoFactura();
            $factura->save();
            $this->registrar($factura, $antes, $existe ? 'Actualización' : 'Creación');
            return $factura;
        });
    }
}
