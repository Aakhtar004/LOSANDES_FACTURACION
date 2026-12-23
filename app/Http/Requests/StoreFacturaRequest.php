<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreFacturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $factura = $this->route('factura');

        return $this->user() !== null
            && (! $factura
                || (int) $factura->id_usuario_creador === (int) $this->user()->getAuthIdentifier());
    }

    /**
     * Prepara los datos antes de la validación
     * Asigna automáticamente el usuario autenticado como creador
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id_usuario_creador' => Auth::id(),
            'estado_factura' => $this->input('estado_factura'),
            // Inicializar costo_ing_almacenaje en 0 - se calculará automáticamente
            'costo_ing_almacenaje' => 0,
            'almacenaje_modo_compartido' => $this->boolean('almacenaje_modo_compartido'),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_usuario_creador' => 'required|exists:tb_usuarios,id_usuario',
            'id_cliente' => 'required|exists:tb_clientes,id_cliente',
            'fecha_emision' => 'required|date',
            'mic_referencia' => 'nullable|string|max:255',
            'nro_ingreso' => 'nullable|string|max:255',
            'cant_bulto' => 'nullable|integer|min:0',
            'nota' => 'nullable|string|max:1000',
            '_version' => 'nullable|string|max:64',
            // Costos - máximo 99999999.99 (10 dígitos totales, 2 decimales)
            'costo_ing_rampa' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_montacarga' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_balanza' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_zofra' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_formato' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_descarga' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_hora_extra' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_tramite' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_tarja' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_ing_almacenaje' => 'nullable|numeric|min:0|max:99999999.99',
            'almacenaje_modo_compartido' => 'nullable|boolean',

            'costo_sal_balanza' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_sal_zofra' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_sal_formato' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_sal_carga' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_sal_hora_extra' => 'nullable|numeric|min:0|max:99999999.99',
            'costo_sal_tramite' => 'nullable|numeric|min:0|max:99999999.99',

            // Almacenajes por períodos de 30 días - array opcional
            'almacenajes' => 'nullable|array|list|max:150',
            'almacenajes.*.id_almacenaje' => 'nullable|integer|min:1',
            'almacenajes.*.fecha_inicio' => 'required_with:almacenajes|date',
            'almacenajes.*.fecha_fin' => 'required_with:almacenajes|date|after_or_equal:almacenajes.*.fecha_inicio',
            'almacenajes.*.monto_original' => 'required_with:almacenajes|numeric|min:0|max:99999999.99',
            'almacenajes.*.moneda' => 'required_with:almacenajes|in:PEN,USD',
            'almacenajes.*.tipo_cambio' => 'required_with:almacenajes|numeric|min:0.0001|max:99999.9999',

            // Salidas múltiples - array opcional
            'salidas' => 'nullable|array|list|max:150',
            'salidas.*.id_salida'          => 'nullable|integer|min:1',
            'salidas.*.costo_sal_rampa' => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_montacarga' => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.nro_salida'         => 'nullable|string|max:50',
            'salidas.*.costo_sal_balanza'    => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_zofra'      => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_formato'    => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_carga'      => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_hora_extra' => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_tramite'    => 'nullable|numeric|min:0|max:99999999.99',

            // Estado de factura (manual override)
            'estado_factura' => ['nullable', \Illuminate\Validation\Rule::in(\App\Enums\EstadoFactura::values())],

            // Pagos adelantados - array opcional
            'pagos'                 => 'nullable|array|list|max:150',
            'pagos.*.id_pago'       => 'nullable|integer|min:1',
            'pagos.*.monto'         => 'required_with:pagos|numeric|min:0.01|max:99999999.99',
            'pagos.*.fecha'         => 'required_with:pagos|date',
            'pagos.*.moneda'        => 'required_with:pagos|in:PEN,USD',
            'pagos.*.tipo_cambio'   => 'required_with:pagos|numeric|min:0.0001|max:99999.9999',
            'pagos.*.notas'         => 'nullable|string|max:255',
            'motivo'               => 'nullable|string|max:500',
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) return;

            $factura = $this->route('factura');
            $clienteValido = \App\Models\Cliente::whereKey($this->integer('id_cliente'))
                ->where(function ($query) use ($factura) {
                    $query->where('estado', 1);
                    if ($factura) {
                        $query->orWhere('id_cliente', $factura->id_cliente);
                    }
                })
                ->exists();

            if (! $clienteValido) {
                $validator->errors()->add('id_cliente', 'Selecciona un cliente activo.');
            }

            $total = 0;
            foreach (array_keys(config('facturacion.ingreso')) as $key) $total += (float)$this->input('costo_ing_'.$key, 0);
            foreach ($this->input('salidas', []) ?? [] as $row) {
                $subtotal = 0;
                foreach (array_keys(config('facturacion.salida')) as $key) $subtotal += (float)($row['costo_sal_'.$key] ?? 0);
                if ($subtotal > 99999999.99) $validator->errors()->add('salidas', 'El subtotal de una salida supera el límite permitido.');
                $total += $subtotal;
            }
            foreach ($this->input('almacenajes', []) ?? [] as $i => $row) {
                $base = round($row['monto_original'] * ($row['moneda'] === 'USD' ? $row['tipo_cambio'] : 1), 2);
                if ($base > 99999999.99) $validator->errors()->add("almacenajes.$i.monto_original", 'El equivalente en PEN supera el límite.');
                $days = \Carbon\Carbon::parse($row['fecha_inicio'])->diffInDays(\Carbon\Carbon::parse($row['fecha_fin']));
                if ($days > 29) $validator->errors()->add("almacenajes.$i.fecha_fin", 'Cada período debe tener como máximo 30 días.');
                $total += $base;

                if ($i > 0) {
                    $anterior = $this->input("almacenajes.".($i - 1));
                    $inicioEsperado = \Carbon\Carbon::parse($anterior['fecha_fin'])
                        ->addDays($this->boolean('almacenaje_modo_compartido') ? 0 : 1)
                        ->toDateString();

                    if ($row['fecha_inicio'] !== $inicioEsperado) {
                        $validator->errors()->add(
                            "almacenajes.$i.fecha_inicio",
                            'Los períodos de almacenaje deben ser consecutivos según el modo seleccionado.',
                        );
                    }

                    if ($row['moneda'] !== $anterior['moneda']) {
                        $validator->errors()->add("almacenajes.$i.moneda", 'Todos los períodos deben usar la misma moneda.');
                    }

                    if ($row['moneda'] === 'USD' && (float) $row['tipo_cambio'] !== (float) $anterior['tipo_cambio']) {
                        $validator->errors()->add("almacenajes.$i.tipo_cambio", 'Todos los períodos en USD deben usar el mismo tipo de cambio.');
                    }
                }
            }
            foreach ($this->input('pagos', []) ?? [] as $i => $row) {
                if ($row['monto'] * ($row['moneda'] === 'USD' ? $row['tipo_cambio'] : 1) > 99999999.99) $validator->errors()->add("pagos.$i.monto", 'El equivalente del pago supera el límite.');
            }
            if (round($total, 2) > 99999999.99) $validator->errors()->add('monto_total_calculado', 'El total supera 99,999,999.99 PEN.');
        }];
    }

    public function messages(): array
    {
        return [
            'costo_ing_balanza.max' => 'El costo de balanza ingreso no puede superar 99,999,999.99',
            'costo_ing_zofra.max' => 'El costo de zofra ingreso no puede superar 99,999,999.99',
            'costo_ing_formato.max' => 'El costo de formato ingreso no puede superar 99,999,999.99',
            'costo_ing_descarga.max' => 'El costo de descarga no puede superar 99,999,999.99',
            'costo_ing_hora_extra.max' => 'El costo de hora extra ingreso no puede superar 99,999,999.99',
            'costo_ing_tramite.max' => 'El costo de trámite ingreso no puede superar 99,999,999.99',
            'costo_ing_tarja.max' => 'El costo de tarja no puede superar 99,999,999.99',
            'costo_ing_almacenaje.max' => 'El costo de almacenaje no puede superar 99,999,999.99',
            'almacenaje_modo_compartido.boolean' => 'La configuración de almacenaje debe ser válida',
            
            'costo_sal_balanza.max' => 'El costo de balanza salida no puede superar 99,999,999.99',
            'costo_sal_zofra.max' => 'El costo de zofra salida no puede superar 99,999,999.99',
            'costo_sal_formato.max' => 'El costo de formato salida no puede superar 99,999,999.99',
            'costo_sal_carga.max' => 'El costo de carga no puede superar 99,999,999.99',
            'costo_sal_hora_extra.max' => 'El costo de hora extra salida no puede superar 99,999,999.99',
            'costo_sal_tramite.max' => 'El costo de trámite salida no puede superar 99,999,999.99',
            
            // Mensajes para almacenajes
            'almacenajes.*.fecha_inicio.required_with' => 'La fecha de inicio es requerida para cada período de almacenaje',
            'almacenajes.*.fecha_fin.required_with' => 'La fecha de fin es requerida para cada período de almacenaje',
            'almacenajes.*.fecha_fin.after_or_equal' => 'La fecha de fin debe ser posterior o igual a la fecha de inicio',
            'almacenajes.*.monto_original.required_with' => 'El monto original es requerido para cada período de almacenaje',
            'almacenajes.*.monto_original.max' => 'El monto original de almacenaje no puede superar 99,999,999.99',
            'almacenajes.*.monto_base.required_with' => 'El monto base es requerido para cada período de almacenaje',
            'almacenajes.*.monto_base.max' => 'El monto base de almacenaje no puede superar 99,999,999.99',
            'nota.max' => 'La nota no puede superar 1000 caracteres',
            
            '*.numeric' => 'El valor debe ser numérico',
            '*.min' => 'El valor no puede ser negativo',
        ];
    }
}
