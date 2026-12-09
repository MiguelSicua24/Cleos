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
                    $fail('Pega un enlace de Instagram, Facebook o TikTok.');
                }
            }],
            'forzar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'url_red_social.required' => 'Pega el enlace de tu publicación. Lo copias desde la opción «Compartir» → «Copiar enlace».',
            'url_red_social.url' => 'Ese enlace no se ve completo. Debe empezar por https:// (cópialo de nuevo desde tu red social).',
            'url_red_social.max' => 'Ese enlace es demasiado largo.',
        ];
    }
}