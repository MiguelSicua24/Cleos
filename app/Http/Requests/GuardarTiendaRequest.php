<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarTiendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->url_tienda)) {
            $this->merge(['url_tienda' => mb_strtolower(trim($this->url_tienda))]);
        }
    }

    public function rules(): array
    {
        $idLocalPropio = $this->user()->local?->id_local;

        return [
            'nombre_tienda' => ['required', 'string', 'max:100'],
            'url_tienda' => [
                'required', 'string', 'max:100',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('local_virtual', 'url_tienda')->ignore($idLocalPropio, 'id_local'),
            ],
            'eslogan' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'historia_marca' => ['nullable', 'string', 'max:1000'],
            'telefono_whatsapp' => ['nullable', 'regex:/^[+]?[0-9]{7,15}$/'],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'direccion' => ['nullable', 'string', 'max:150'],
            'logo_url' => ['nullable', 'url:http,https', 'max:255'],
            'banner_url' => ['nullable', 'url:http,https', 'max:255'],
            'color_primario' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_secundario' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'estado' => ['sometimes', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'max' => 'No puede superar :max caracteres.',
            'url' => 'Ingresa un enlace válido que empiece por http:// o https://.',
            'url_tienda.regex' => 'Usa solo minúsculas, números y guiones (sin espacios ni guiones al inicio o al final).',
            'url_tienda.unique' => 'Esa dirección ya la usa otra tienda. Elige otra.',
            'telefono_whatsapp.regex' => 'Ingresa entre 7 y 15 dígitos, con + opcional al inicio.',
            'color_primario.regex' => 'El color debe tener formato #RRGGBB.',
            'color_secundario.regex' => 'El color debe tener formato #RRGGBB.',
            'estado.in' => 'Estado no válido.',
        ];
    }
}