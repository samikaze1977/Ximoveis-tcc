<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * Um .glb mínimo de verdade: o cabeçalho "glTF", versão 2 e o tamanho
     * total, completado até $kilobytes. Passa na regra GlbFile, ao contrário
     * de UploadedFile::fake()->create(), que é só um arquivo de zeros.
     */
    protected function fakeGlb(string $name = 'casa.glb', int $kilobytes = 200): UploadedFile
    {
        $length = $kilobytes * 1024;
        $content = 'glTF'.pack('V', 2).pack('V', $length);

        return UploadedFile::fake()->createWithContent($name, str_pad($content, $length, "\0"));
    }
}
