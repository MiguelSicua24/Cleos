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

        // WhatsApp: se aceptan espacios, guiones y paréntesis. Un celular colombiano de 10 dígitos recibe el +57.
        if (is_string($this->telefono_whatsapp) && trim($this->telefono_whatsapp) !== '') {
            $tel = preg_replace('/[^\d+]/', '', $this->telefono_whatsapp);
            if (preg_match('/^3\d{9}$/', $tel)) {
                $tel = '+57' . $tel;
            }
            $this->merge(['telefono_whatsapp' => $tel]);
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
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'color_primario' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_secundario' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'estado' => ['sometimes', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_tienda.required' => 'Escribe el nombre de tu tienda. Ejemplo: Dulce Aroma Postres.',
            'url_tienda.required' => 'Elige el enlace de tu tienda. Ejemplo: dulce-aroma-postres.',
            'max' => 'Es muy largo: máximo :max caracteres.',
            'url_tienda.regex' => 'Usa solo letras minúsculas sin tildes, números y guiones, sin espacios. Ejemplo: dulce-aroma-postres.',
            'url_tienda.unique' => 'Ese enlace ya lo usa otra tienda. Prueba agregando tu ciudad o un número.',
            'telefono_whatsapp.regex' => 'Escribe tu número de celular con 10 dígitos. Ejemplo: 300 123 4567.',
            'logo.image' => 'El logo debe ser una imagen.',
            'logo.mimes' => 'El logo debe ser JPG, PNG o WEBP.',
            'logo.max' => 'El logo puede pesar máximo 2 MB.',
            'banner.image' => 'La portada debe ser una imagen.',
            'banner.mimes' => 'La portada debe ser JPG, PNG o WEBP.',
            'banner.max' => 'La portada puede pesar máximo 2 MB.',
            'color_primario.regex' => 'Elige el color con el selector.',
            'color_secundario.regex' => 'Elige el color con el selector.',
            'estado.in' => 'Elige una opción válida.',
        ];
    }
}
