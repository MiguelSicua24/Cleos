<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $padre = $this->input('id_categoria_padre') ?: 0;

        return [
            'nombre' => [
                'required', 'string', 'max:50',
                Rule::unique('categoria', 'nombre')
                    ->where(fn ($q) => $q->where('padre_clave', $padre))
                    ->ignore($this->route('id'), 'id_categoria'),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'id_categoria_padre' => [
                'nullable', 'integer',
                Rule::exists('categoria', 'id_categoria')->whereNull('id_categoria_padre'),
                'not_in:' . ($this->route('id') ?? 0),
            ],
            'estado' => ['sometimes', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'max' => 'No puede superar :max caracteres.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre en el mismo nivel.',
            'id_categoria_padre.exists' => 'La categoría principal elegida no es válida.',
            'id_categoria_padre.not_in' => 'Una categoría no puede ser su propia subcategoría.',
            'estado.in' => 'Estado no válido.',
        ];
    }
}