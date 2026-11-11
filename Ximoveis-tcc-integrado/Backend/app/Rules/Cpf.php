<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Confere os dois dígitos verificadores do CPF (o mesmo cálculo de
 * Front-end/src/utils/validators.js). Só entra no cadastro: contas antigas têm
 * o CPF que a API externa aceitou na época, e o login as encontra pelo valor
 * guardado, sem recalcular nada.
 */
class Cpf implements ValidationRule
{
    /** Só os dígitos: o campo aceita "123.456.789-09" e grava "12345678909". */
    public static function digits(mixed $value): mixed
    {
        return is_string($value) ? preg_replace('/\D/', '', $value) : $value;
    }

    public static function isValid(string $digits): bool
    {
        if (! preg_match('/^\d{11}$/', $digits) || preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }

        foreach ([9, 10] as $length) {
            $sum = 0;

            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $digits[$i] * ($length + 1 - $i);
            }

            $check = ($sum * 10) % 11 % 10;

            if ($check !== (int) $digits[$length]) {
                return false;
            }
        }

        return true;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        //tamanho e formato são com a regra `digits`; aqui só o cálculo
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('O CPF informado não é válido');
        }
    }
}
