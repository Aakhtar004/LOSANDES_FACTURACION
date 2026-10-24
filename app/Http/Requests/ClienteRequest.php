<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class ClienteRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        return ['nombre_cliente'=>'required|string|max:255','ruc_cliente'=>['required','regex:/^\d{11}$/',Rule::unique('tb_clientes','ruc_cliente')->ignore($this->route('cliente')?->id_cliente,'id_cliente')]];
    }
}
