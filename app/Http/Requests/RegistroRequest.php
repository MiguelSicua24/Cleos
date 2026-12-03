<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:100', 'unique:usuario,correo'],
            'telefono' => ['nullable', 'regex:/^[+]?[0-9]{7,15}$/'],
            'tipo_documento' => ['required', Rule::in(['CC', 'CE', 'TI', 'NIT', 'PASAPORTE'])],
            'numero_documento' => [
                'required',
                'regex:/^[A-Za-z0-9-]{4,20}$/',
                Rule::unique('usuario', 'numero_documento')
                    ->where('tipo_documento', $this->input('tipo_documento')),
            ],
            'rol' => ['required', Rule::in(['CLIENTE', 'EMPRENDEDOR'])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'correo.email' => 'Ingresa un correo válido.',
            'correo.unique' => 'Ya existe una cuenta con ese correo.',
            'telefono.regex' => 'El teléfono debe tener entre 7 y 15 dígitos (puede iniciar con +).',
            'numero_documento.regex' => 'El documento debe tener entre 4 y 20 letras, números o guiones.',
            'numero_documento.unique' => 'Ya existe una cuenta con ese documento.',
            'rol.in' => 'Selecciona un tipo de cuenta válido.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.letters' => 'La contraseña debe incluir al menos una letra.',
            'password.numbers' => 'La contraseña debe incluir al menos un número.',
        ];
    }
}