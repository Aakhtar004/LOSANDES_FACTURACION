<?php

namespace App\Services;

use App\Models\{Factura, FacturaAuditoria, FacturaAuditoriaDetalle, Log};
use Illuminate\Support\{Arr, Str};
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Validation\ValidationException;

class FacturaService
{
    private const HEADER_FIELDS = [
        'id_factura', 'id_cliente', 'fecha_emision', 'nro_ingreso', 'mic_referencia',
        'cant_bulto', 'nota', 'estado_factura', 'estado_manual', 'estado_sistema',
        'almacenaje_modo_compartido', 'costo_ing_almacenaje', 'monto_total_calculado',
        'costo_ing_balanza', 'costo_ing_zofra', 'costo_ing_formato', 'costo_ing_descarga',
        'costo_ing_hora_extra', 'costo_ing_tramite', 'costo_ing_tarja',
        'costo_ing_rampa', 'costo_ing_montacarga',
    ];

    private const CHILD_FIELDS = [
        'salidas' => [
            'id_salida', 'nro_salida', 'costo_sal_balanza', 'costo_sal_zofra',
            'costo_sal_formato', 'costo_sal_carga', 'costo_sal_hora_extra',
            'costo_sal_tramite', 'costo_sal_rampa', 'costo_sal_montacarga',
        ],
        'almacenajes' => [
            'id_almacenaje', 'fecha_inicio', 'fecha_fin', 'moneda', 'tipo_cambio',
            'monto_original', 'monto_base',
        ],
        'pagos' => [
            'id_pago', 'fecha', 'monto', 'moneda', 'tipo_cambio', 'notas',
        ],
    ];

    private const MONEY_FIELDS = [
        'costo_ing_balanza', 'costo_ing_zofra', 'costo_ing_formato', 'costo_ing_descarga',
        'costo_ing_hora_extra', 'costo_ing_tramite', 'costo_ing_tarja', 'costo_ing_rampa',
        'costo_ing_montacarga', 'costo_ing_almacenaje', 'monto_total_calculado',
        'costo_sal_balanza', 'costo_sal_zofra', 'costo_sal_formato', 'costo_sal_carga',
        'costo_sal_hora_extra', 'costo_sal_tramite', 'costo_sal_rampa', 'costo_sal_montacarga',
        'monto_original', 'monto_base', 'monto',
    ];

    public function snapshot(Factura $factura): array
    {
        $factura->loadMissing(['almacenajes', 'salidas', 'pagos']);

        $header = [];
        foreach (self::HEADER_FIELDS as $field) {
            $header[$field] = $this->snapshotValue($factura->getAttribute($field), $field);
        }

        $snapshot = ['factura' => $header];
        foreach (self::CHILD_FIELDS as $relation => $fields) {
            $rows = $factura->$relation->sortBy(fn ($row) => (int) $row->getKey());
            $snapshot[$relation] = [];
            foreach ($rows as $row) {
                $values = [];
                foreach ($fields as $field) {
                    $values[$field] = $this->snapshotValue($row->getAttribute($field), $field);
                }
                $snapshot[$relation][(string) $row->getKey()] = $values;
            }
        }

        return $snapshot;
    }

    /** Return field-level changes using stable child identities. */
    public function diff(array $before, array $after): array
    {
        $details = [];
        $beforeHeader = $before['factura'] ?? [];
        $afterHeader = $after['factura'] ?? [];
        foreach (array_unique(array_merge(array_keys($beforeHeader), array_keys($afterHeader))) as $field) {
            $old = $beforeHeader[$field] ?? null;
            $new = $afterHeader[$field] ?? null;
            if ($old !== $new) {
                $action = empty($beforeHeader) ? 'alta' : (empty($afterHeader) ? 'baja' : 'cambio');
                $details[] = $this->detail('ingreso', $field, null, $action, $old, $new);
            }
        }

        foreach (array_keys(self::CHILD_FIELDS) as $relation) {
            $section = rtrim($relation, 's');
            $oldRows = $before[$relation] ?? [];
            $newRows = $after[$relation] ?? [];
            foreach (array_unique(array_merge(array_keys($oldRows), array_keys($newRows))) as $key) {
                $oldRow = $oldRows[$key] ?? null;
                $newRow = $newRows[$key] ?? null;
                $action = $oldRow === null ? 'alta' : ($newRow === null ? 'baja' : 'cambio');
                foreach (array_unique(array_merge(array_keys($oldRow ?? []), array_keys($newRow ?? []))) as $field) {
                    $old = $oldRow[$field] ?? null;
                    $new = $newRow[$field] ?? null;
                    if ($action !== 'cambio' || $old !== $new) {
                        $details[] = $this->detail($section, $field, "id_{$section}:{$key}", $action, $old, $new);
                    }
                }
            }
        }

        return $details;
    }

    public function registrar(Factura $factura, array $antes, string $tipo, ?string $motivo = null): void
    {
        $despues = $this->snapshot($factura);
        $details = $this->diff($antes, $despues);
        if ($antes == $despues && $tipo !== 'Eliminación') {
            return;
        }

        $evento = FacturaAuditoria::create([
            'id_factura' => $factura->id_factura,
            'id_usuario' => Auth::id(),
            'usuario' => Auth::user()?->nombre ?? 'Sistema',
            'tipo' => $tipo,
            'antes' => $antes,
            'despues' => $despues,
            'motivo' => $motivo ?: null,
            'ip_origen' => request()->ip(),
            'agente_usuario' => Str::limit((string) request()->userAgent(), 255, ''),
            'operacion_uuid' => (string) Str::uuid(),
        ]);
        foreach ($details as $detail) {
            $evento->detalles()->create($detail);
        }
        Log::create(['tipo' => $tipo, 'mensaje' => "Factura #{$factura->id_factura}", 'id_usuario' => Auth::id()]);
    }

    public function guardar(array $data, ?Factura $factura = null): Factura
    {
        return DB::transaction(function () use ($data, $factura) {
            $existe = $factura !== null;
            if ($existe) {
                $factura = Factura::whereKey($factura->getKey())->lockForUpdate()->firstOrFail();
                abort_unless((int) $factura->id_usuario_creador === (int) Auth::id(), 403);
                if (! empty($data['_version']) && $factura->updated_at?->toISOString() !== $data['_version']) {
                    throw ValidationException::withMessages([
                        '_version' => 'La factura fue modificada por otro proceso. Recarga la página antes de guardar.',
                    ]);
                }
            }

            $antes = $existe ? $this->snapshot($factura) : [];
            $factura ??= new Factura;
            $cabecera = Arr::except($data, ['salidas', 'pagos', 'almacenajes', '_version', 'motivo']);
            $cabecera['id_usuario_creador'] = $existe ? $factura->id_usuario_creador : Auth::id();
            $cabecera['estado_manual'] = ! empty($data['estado_factura']);
            $cabecera['estado_factura'] = $data['estado_factura'] ?: 'PENDIENTE';
            foreach (['balanza', 'zofra', 'formato', 'carga', 'hora_extra', 'tramite'] as $key) {
                $cabecera['costo_sal_' . $key] = 0;
            }
            $factura->fill($cabecera)->save();

            foreach (self::CHILD_FIELDS as $relation => $fields) {
                if (array_key_exists($relation, $data)) {
                    $this->syncChildren($factura, $relation, $data[$relation] ?? [], $fields);
                }
            }

            $factura->load(['salidas', 'almacenajes', 'pagos']);
            $factura->calcularTotal();
            if (! $factura->estado_manual) {
                $factura->calcularEstadoFactura();
            }
            $factura->save();
            $this->registrar($factura, $antes, $existe ? 'Actualización' : 'Creación', $data['motivo'] ?? null);

            return $factura;
        });
    }

    private function syncChildren(Factura $factura, string $relation, array $rows, array $fields): void
    {
        $model = $factura->$relation()->getModel();
        $key = $model->getKeyName();
        $existing = $factura->$relation()->lockForUpdate()->get()->keyBy($key);
        $seen = [];

        foreach ($rows as $row) {
            $id = isset($row[$key]) && $row[$key] !== '' ? (int) $row[$key] : null;
            if ($id !== null) {
                if (isset($seen[$id]) || ! isset($existing[$id])) {
                    throw ValidationException::withMessages([
                        $relation => "El identificador {$id} no pertenece a esta factura o está repetido.",
                    ]);
                }
                $seen[$id] = true;
                $child = $existing[$id];
            } else {
                $child = $model->newInstance(['id_factura' => $factura->id_factura]);
            }

            $values = Arr::only($row, array_diff($fields, [$key, 'id_factura']));
            if ($relation === 'almacenajes') {
                if ((float) ($values['monto_original'] ?? 0) <= 0) {
                    continue;
                }
                $values['tipo_cambio'] = ($values['moneda'] ?? 'PEN') === 'USD'
                    ? ($values['tipo_cambio'] ?? 1) : 1;
                $values['monto_base'] = round((float) $values['monto_original'] * (float) $values['tipo_cambio'], 2);
            }
            if ($relation === 'pagos' && ($values['moneda'] ?? null) === 'PEN') {
                $values['tipo_cambio'] = 1;
            }
            $child->fill($values);
            $child->id_factura = $factura->id_factura;
            $child->save();
        }

        foreach ($existing as $id => $child) {
            if (! isset($seen[$id])) {
                $child->delete();
            }
        }
    }

    private function snapshotValue($value, string $field)
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value === null || $value === '') {
            return $value;
        }
        if (in_array($field, self::MONEY_FIELDS, true)) {
            return number_format((float) $value, 2, '.', '');
        }
        if ($field === 'tipo_cambio') {
            return number_format((float) $value, 4, '.', '');
        }
        return $value;
    }

    private function detail(string $section, string $field, ?string $record, string $action, $old, $new): array
    {
        $money = in_array($field, self::MONEY_FIELDS, true);
        $difference = null;
        if ($money && is_numeric($old) && is_numeric($new)) {
            $difference = number_format((float) $new - (float) $old, 2, '.', '');
        }
        return [
            'seccion' => $section,
            'campo' => str_replace(['costo_ing_', 'costo_sal_'], '', $field),
            'registro_clave' => $record,
            'accion' => $action,
            'valor_anterior' => $old,
            'valor_nuevo' => $new,
            'diferencia_monto' => $difference,
        ];
    }
}
