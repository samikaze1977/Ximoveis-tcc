<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * O bcrypt, hash padrão do Laravel (não há config/hashing.php), ignora tudo o
 * que passa de 72 BYTES, e não de 72 caracteres: uma letra acentuada ocupa
 * dois. Sem esta regra, uma senha de 60 caracteres com acentos seria cortada
 * em silêncio. O `max:72` conta caracteres; esta conta os bytes.
 */
class PasswordBytes implements ValidationRule
{
    public const MAX_BYTES = 72;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        //strlen conta bytes, de propósito
        if (is_string($value) && strlen($value) > self::MAX_BYTES) {
            $fail('A senha não pode passar de '.self::MAX_BYTES.' bytes (letras acentuadas e símbolos ocupam mais de um).');
        }
    }
}
