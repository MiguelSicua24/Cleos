<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarVarianteRequest extends FormRequest
{
    protected $errorBag = 'variante';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'talla' => ['nullable', 'string', 'max:20'],
            'color' => ['nullable', 'string', 'max:30'],
            'material' => ['nullable', 'string', 'max:50'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'stock_minimo' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stock_inicial' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.min' => 'El precio no puede ser negativo.',
            'precio.decimal' => 'El precio admite máximo 2 decimales.',
            'integer' => 'Debe ser un número entero.',
            'min' => 'No puede ser negativo.',
            'max' => 'El valor es demasiado grande.',
        ];
    }
}