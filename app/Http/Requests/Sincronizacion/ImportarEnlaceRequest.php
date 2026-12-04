<?php

namespace App\Http\Requests\Sincronizacion;

use Illuminate\Foundation\Http\FormRequest;

class ImportarEnlaceRequest extends FormRequest
{
    public const DOMINIOS = ['instagram.com', 'facebook.com', 'fb.com', 'fb.watch', 'tiktok.com'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url_red_social' => ['required', 'url:http,https', 'max:500', function ($attr, $value, $fail) {
                $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                $ok = collect(self::DOMINIOS)->contains(
                    fn ($d) => $host === $d || str_ends_with($host, '.' . $d)
                );
                if (! $ok) {
                    $fail('El enlace debe ser de Instagram, Facebook o TikTok.');
                }
            }],
            'forzar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'url_red_social.required' => 'Pega el enlace de la publicación.',
            'url_red_social.url' => 'El enlace no es válido. Debe empezar por https://',
            'url_red_social.max' => 'El enlace es demasiado largo.',
        ];
    }
}