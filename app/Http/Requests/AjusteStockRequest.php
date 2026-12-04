<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjusteStockRequest extends FormRequest
{
    protected $errorBag = 'stock';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tipo_movimiento' => ['required', Rule::in(['AJUSTE_ENTRADA', 'AJUSTE_SALIDA'])],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'motivo' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_movimiento.required' => 'Elige si es entrada o salida.',
            'tipo_movimiento.in' => 'Tipo de movimiento no válido.',
            'cantidad.required' => 'Indica la cantidad.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
            'motivo.required' => 'Escribe el motivo del ajuste.',
            'motivo.max' => 'El motivo no puede superar 255 caracteres.',
        ];
    }
}