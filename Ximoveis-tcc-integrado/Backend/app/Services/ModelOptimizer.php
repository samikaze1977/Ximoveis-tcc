<?php

namespace App\Services;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

/**
 * Deixa o modelo 3D mais leve antes de guardar, com o glTF Transform (Node):
 * malhas comprimidas com Draco e texturas em WebP. É o mesmo comando que dá
 * para rodar no terminal:
 *
 *   gltf-transform optimize entrada.glb saida.glb --compress draco --texture-compress webp
 *
 * Plano B: se a otimização estiver desligada, falhar, passar do tempo ou não
 * deixar o arquivo menor, o original é guardado. O anúncio é salvo do mesmo
 * jeito, e o motivo vai para o log.
 */
class ModelOptimizer
{
    /**
     * @return string o arquivo a guardar: o otimizado (temporário) ou o original
     */
    public static function optimize(string $original): string
    {
        $config = config('services.model_3d');

        if (! $config['optimize']) {
            return $original;
        }

        $optimized = sys_get_temp_dir().DIRECTORY_SEPARATOR.Str::random(24).'.glb';
        $cli = base_path('node_modules/@gltf-transform/cli/bin/cli.js');

        try {
            $result = Process::timeout($config['timeout'])->run([
                $config['node'], $cli, 'optimize', $original, $optimized,
                '--compress', 'draco',
                '--texture-compress', 'webp',
            ]);
        } catch (ProcessTimedOutException) {
            Log::warning("Modelo 3D: otimização passou de {$config['timeout']} s; guardado o original.");
            self::discard($optimized);

            return $original;
        } catch (Throwable $exception) {
            //Node ausente ou o processo nem chegou a rodar
            Log::warning('Modelo 3D: otimização não rodou ('.$exception->getMessage().'); guardado o original.');
            self::discard($optimized);

            return $original;
        }

        if ($result->failed() || ! is_file($optimized) || filesize($optimized) === 0) {
            Log::warning('Modelo 3D: otimização falhou; guardado o original. '.Str::limit(trim($result->errorOutput()), 300));
            self::discard($optimized);

            return $original;
        }

        $before = filesize($original);
        $after = filesize($optimized);

        if ($after >= $before) {
            Log::info('Modelo 3D: a otimização não diminuiu o arquivo; guardado o original.');
            self::discard($optimized);

            return $original;
        }

        Log::info(sprintf('Modelo 3D otimizado: %.1f MB -> %.1f MB.', $before / 1048576, $after / 1048576));

        return $optimized;
    }

    /** Apaga o arquivo temporário da otimização (o original fica com o PHP). */
    public static function discard(?string $file, ?string $original = null): void
    {
        if ($file !== null && $file !== $original && is_file($file)) {
            @unlink($file);
        }
    }
}
