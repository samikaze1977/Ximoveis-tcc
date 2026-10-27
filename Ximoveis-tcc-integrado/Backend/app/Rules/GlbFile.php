<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Confere o conteúdo, e não só o nome: todo .glb (glTF binário) começa com os
 * 4 bytes "glTF" seguidos da versão (2, num inteiro de 4 bytes). Um arquivo
 * renomeado para .glb não passa.
 */
class GlbFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        //arquivo ausente ou falho é com as regras 'file' e 'uploaded'
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $handle = fopen($value->getRealPath(), 'rb');
        $header = fread($handle, 8);
        fclose($handle);

        $isGlb = strlen($header) === 8
            && substr($header, 0, 4) === 'glTF'
            && unpack('V', substr($header, 4, 4))[1] === 2;

        if (! $isGlb) {
            $fail('Este arquivo não é um .glb válido. Exporte o modelo de novo no programa de modelagem.');
        }
    }
}
