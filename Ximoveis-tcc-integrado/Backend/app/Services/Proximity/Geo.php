<?php

namespace App\Services\Proximity;

/**
 * Distâncias curtas (até alguns km) em metros. Numa escala dessas a Terra pode
 * ser tratada como plana em volta do ponto de referência: o erro fica bem
 * abaixo do que importa para "perto da praia".
 */
final class Geo
{
    private const METERS_PER_DEGREE_LAT = 110_574;

    private const METERS_PER_DEGREE_LNG_AT_EQUATOR = 111_320;

    /**
     * Distância do ponto ao lugar. Uma praia é uma linha de centenas de metros:
     * medir só até o centro dela diria que a casa na orla está longe.
     *
     * @param  array{0: float, 1: float}  $point  [latitude, longitude]
     * @param  list<array{0: float, 1: float}>  $path  um ponto (estabelecimento) ou uma linha (contorno)
     */
    public static function distanceToPath(array $point, array $path): float
    {
        $scaleX = self::METERS_PER_DEGREE_LNG_AT_EQUATOR * cos(deg2rad($point[0]));
        $project = fn (array $p) => [($p[1] - $point[1]) * $scaleX, ($p[0] - $point[0]) * self::METERS_PER_DEGREE_LAT];

        $projected = array_map($project, $path);

        if (count($projected) === 1) {
            return hypot($projected[0][0], $projected[0][1]);
        }

        $best = INF;
        for ($i = 1, $n = count($projected); $i < $n; $i++) {
            $best = min($best, self::distanceToSegment($projected[$i - 1], $projected[$i]));
        }

        return $best;
    }

    /** Distância da origem (o imóvel) ao segmento AB, já em metros. */
    private static function distanceToSegment(array $a, array $b): float
    {
        [$dx, $dy] = [$b[0] - $a[0], $b[1] - $a[1]];
        $lengthSquared = $dx * $dx + $dy * $dy;

        $t = $lengthSquared == 0.0 ? 0.0 : max(0.0, min(1.0, -($a[0] * $dx + $a[1] * $dy) / $lengthSquared));

        return hypot($a[0] + $t * $dx, $a[1] + $t * $dy);
    }
}
