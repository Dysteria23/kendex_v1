<?php

namespace App\Support;

/** Teléfonos de usuario: se guardan solo con dígitos, 10 en total (809, 829 o 849 más el número). */
class Phone
{
    public const INVALID_MESSAGE = 'Escribe solo números: 10 dígitos, por ejemplo 8095550100.';

    /**
     * @return array<int, string>
     */
    public static function rules(): array
    {
        return ['nullable', 'digits:10'];
    }

    /** Valor para precargar un formulario: quita separadores y descarta lo que no sea un teléfono. */
    public static function forForm(?string $value): string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return strlen($digits) === 10 ? $digits : '';
    }
}
