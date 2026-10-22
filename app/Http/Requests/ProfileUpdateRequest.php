<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'nombre' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('tb_usuarios', 'email')->ignore($this->user()->id_usuario, 'id_usuario'),
            ],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Mapear 'name' a 'nombre' para compatibilidad con la BD
        if ($this->has('name')) {
            $this->merge([
                'nombre' => $this->input('name'),
            ]);
        }
    }

    /**
     * Get validated data with proper field mapping
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        // Remover 'name' y asegurar que 'nombre' esté presente
        if (is_array($data) && isset($data['name'])) {
            unset($data['name']);
        }

        return $data;
    }
}
