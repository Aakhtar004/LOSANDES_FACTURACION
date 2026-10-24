<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class FacturaLoteRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        return ['factura_ids'=>['required','json',function ($attribute, $value, $fail) {
            $ids = json_decode($value, true);
            if (!is_array($ids) || !array_is_list($ids) || count($ids) < 1 || count($ids) > 100) { $fail('Selecciona entre 1 y 100 facturas.'); return; }
            foreach ($ids as $id) if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) { $fail('Los identificadores deben ser enteros positivos.'); break; }
        }], 'estado_factura'=>[$this->routeIs('facturas.bulk-estado') ? 'required' : 'nullable','in:CANCELADO,PENDIENTE']];
    }
}
