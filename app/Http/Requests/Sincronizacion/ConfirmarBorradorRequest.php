<?php

namespace App\Http\Requests\Sincronizacion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmarBorradorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
{
    return [
        'nombre'        => ['required', 'string', 'max:100'],
        'descripcion'   => ['nullable', 'string', 'max:255'],
        'marca'         => ['nullable', 'string', 'max:80'],
        'id_categoria'  => ['required', 'integer', 'exists:categoria,id_categoria'],
        'talla'         => ['nullable', 'string', 'max:20'],
        'color'         => ['nullable', 'string', 'max:30'],
        'precio'        => ['required', 'numeric', 'min:0', 'max:99999999'],
        'stock_inicial' => ['required', 'integer', 'min:0', 'max:100000'],
        'stock_minimo'  => ['required', 'integer', 'min:0', 'max:100000'],
    ];
}


}
