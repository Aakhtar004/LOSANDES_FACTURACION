<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreFacturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara los datos antes de la validación
     * Asigna automáticamente el usuario autenticado como creador
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id_usuario_creador' => Auth::id(),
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
            // Costos - máximo 99999999.99 (10 dígitos totales, 2 decimales)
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
            'almacenajes' => 'nullable|array',
            'almacenajes.*.fecha_inicio' => 'required_with:almacenajes|date',
            'almacenajes.*.fecha_fin' => 'required_with:almacenajes|date|after_or_equal:almacenajes.*.fecha_inicio',
            'almacenajes.*.monto_original' => 'required_with:almacenajes|numeric|min:0|max:99999999.99',
            'almacenajes.*.monto_base' => 'required_with:almacenajes|numeric|min:0|max:99999999.99',

            // Salidas múltiples - array opcional
            'salidas' => 'nullable|array',
            'salidas.*.nro_salida'         => 'nullable|string|max:50',
            'salidas.*.costo_sal_balanza'    => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_zofra'      => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_formato'    => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_carga'      => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_hora_extra' => 'nullable|numeric|min:0|max:99999999.99',
            'salidas.*.costo_sal_tramite'    => 'nullable|numeric|min:0|max:99999999.99',

            // Estado de factura (manual override)
            'estado_factura' => 'nullable|in:PENDIENTE,PAGADO,ADEUDADO,CANCELADO',

            // Pagos adelantados - array opcional
            'pagos'                 => 'nullable|array',
            'pagos.*.monto'         => 'required_with:pagos|numeric|min:0.01|max:99999999.99',
            'pagos.*.fecha'         => 'required_with:pagos|date',
            'pagos.*.moneda'        => 'required_with:pagos|in:PEN,USD',
            'pagos.*.tipo_cambio'   => 'nullable|numeric|min:0.0001|max:99999.9999',
            'pagos.*.notas'         => 'nullable|string|max:255',
        ];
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
