<?php

namespace App\Http\Requests;

use App\Enums\EstadoFactura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacturaIndexRequest extends FormRequest
{
    public const SORT_OPTIONS = [
        'todos',
        'cliente',
        'nro_ingreso',
        'mic_referencia',
        'estado_factura',
        'fecha_emision',
        'created_at',
        'updated_at',
    ];

    protected $redirectRoute = 'facturas.index';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $sortBy = $this->input('sort_by', 'todos');

        $searchTermRules = match ($sortBy) {
            'cliente' => ['nullable', 'integer', 'exists:tb_clientes,id_cliente'],
            'estado_factura' => ['nullable', Rule::in(EstadoFactura::values())],
            'fecha_emision', 'created_at' => ['nullable', 'date_format:Y-m-d'],
            default => ['nullable', 'string', 'max:255'],
        };

        $fechaHastaRules = $this->filled('fecha_desde')
            ? ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_desde']
            : ['nullable', 'date_format:Y-m-d'];

        return [
            'sort_by' => ['nullable', Rule::in(self::SORT_OPTIONS)],
            'sort_order' => ['nullable', Rule::in(['asc', 'desc'])],
            'cliente_query' => ['nullable', 'string', 'max:255'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => $fechaHastaRules,
            'search_term' => $searchTermRules,
        ];
    }

    public function messages(): array
    {
        return [
            'sort_by.in' => 'El criterio de filtrado seleccionado no es válido.',
            'sort_order.in' => 'El orden seleccionado no es válido.',
            'search_term.integer' => 'El cliente seleccionado no es válido.',
            'search_term.exists' => 'El cliente seleccionado no existe.',
            'search_term.in' => 'El estado de factura seleccionado no es válido.',
            'search_term.date_format' => 'La fecha de búsqueda debe tener el formato AAAA-MM-DD.',
            'search_term.string' => 'El texto de búsqueda debe ser válido.',
            'search_term.max' => 'El texto de búsqueda no puede superar los 255 caracteres.',
            'cliente_query.string' => 'La búsqueda de cliente debe ser texto válido.',
            'cliente_query.max' => 'La búsqueda de cliente no puede superar los 255 caracteres.',
            'fecha_desde.date_format' => 'La fecha "Desde" debe tener el formato AAAA-MM-DD.',
            'fecha_hasta.date_format' => 'La fecha "Hasta" debe tener el formato AAAA-MM-DD.',
            'fecha_hasta.after_or_equal' => 'La fecha "Hasta" debe ser igual o posterior a la fecha "Desde".',
        ];
    }
}
