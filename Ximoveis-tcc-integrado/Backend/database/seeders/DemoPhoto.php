<?php

namespace Database\Seeders;

/**
 * Ilustrações para os anúncios de demonstração, desenhadas com a extensão GD:
 * fachada de casa, prédio, casa na praia, serviço e um ambiente interno. As
 * cores variam com o id do anúncio, para os cards da vitrine não ficarem
 * iguais. Só para o DemoSeeder — anúncios reais usam as fotos enviadas.
 */
final class DemoPhoto
{
    private const WIDTH = 960;

    private const HEIGHT = 640;

    /** Cores de parede e telhado; o id do anúncio escolhe o par. */
    private const PALETTES = [
        [[236, 226, 208], [168, 72, 54]],
        [[214, 232, 226], [70, 96, 120]],
        [[245, 236, 214], [120, 84, 60]],
        [[226, 220, 236], [96, 70, 110]],
        [[240, 222, 214], [150, 90, 70]],
        [[222, 234, 214], [84, 110, 70]],
    ];

    /** @return string JPEG */
    public static function render(string $kind, int $seed): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imageantialias($image, true);
        [$wall, $roof] = self::PALETTES[$seed % count(self::PALETTES)];

        match ($kind) {
            'beach' => self::beach($image, $wall, $roof),
            'building' => self::building($image, $wall, $seed),
            'service' => self::service($image, $seed),
            'interior' => self::interior($image, $wall, $seed),
            default => self::house($image, $wall, $roof, self::grass($image)),
        };

        ob_start();
        imagejpeg($image, null, 85);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    private static function color($image, array $rgb)
    {
        return imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
    }

    /** Céu em degradê do topo até $horizon. */
    private static function sky($image, int $horizon, array $top = [110, 170, 230], array $bottom = [200, 228, 250]): void
    {
        for ($y = 0; $y < $horizon; $y++) {
            $t = $y / max(1, $horizon);
            $rgb = array_map(fn ($a, $b) => (int) ($a + ($b - $a) * $t), $top, $bottom);
            imageline($image, 0, $y, self::WIDTH, $y, self::color($image, $rgb));
        }
        //sol
        imagefilledellipse($image, 800, 110, 110, 110, self::color($image, [255, 226, 130]));
    }

    private static function grass($image): int
    {
        $horizon = 430;
        self::sky($image, $horizon);
        imagefilledrectangle($image, 0, $horizon, self::WIDTH, self::HEIGHT, self::color($image, [120, 170, 96]));
        imagefilledrectangle($image, 0, 560, self::WIDTH, self::HEIGHT, self::color($image, [150, 150, 150]));

        return $horizon;
    }

    private static function house($image, array $wall, array $roof, int $ground, bool $tree = true): void
    {
        [$x1, $x2, $top] = [260, 700, $ground - 230];
        imagefilledrectangle($image, $x1, $top, $x2, $ground, self::color($image, $wall));
        imagefilledpolygon($image, [$x1 - 40, $top, ($x1 + $x2) / 2, $top - 150, $x2 + 40, $top], self::color($image, $roof));
        //porta e janelas
        imagefilledrectangle($image, 450, $ground - 130, 520, $ground, self::color($image, [110, 74, 50]));
        foreach ([300, 580] as $x) {
            imagefilledrectangle($image, $x, $top + 50, $x + 90, $top + 130, self::color($image, [170, 210, 235]));
            imagerectangle($image, $x, $top + 50, $x + 90, $top + 130, self::color($image, [255, 255, 255]));
        }
        if (! $tree) {
            return;
        }
        //árvore
        imagefilledrectangle($image, 120, $ground - 120, 140, $ground, self::color($image, [110, 80, 50]));
        imagefilledellipse($image, 130, $ground - 150, 130, 130, self::color($image, [70, 130, 70]));
    }

    private static function beach($image, array $wall, array $roof): void
    {
        self::sky($image, 330);
        imagefilledrectangle($image, 0, 330, self::WIDTH, 440, self::color($image, [40, 130, 190]));
        //ondas
        for ($x = 0; $x < self::WIDTH; $x += 60) {
            imagearc($image, $x + 30, 440, 60, 24, 180, 360, self::color($image, [235, 245, 250]));
        }
        imagefilledrectangle($image, 0, 440, self::WIDTH, self::HEIGHT, self::color($image, [236, 214, 160]));
        //coqueiro
        imagefilledpolygon($image, [150, 600, 170, 600, 200, 380, 185, 380], self::color($image, [140, 100, 60]));
        foreach ([[-90, -20], [-60, -60], [0, -80], [60, -60], [90, -20]] as [$dx, $dy]) {
            imagefilledellipse($image, 192 + $dx / 2, 380 + $dy / 2, 110, 36, self::color($image, [60, 140, 70]));
        }
        self::house($image, $wall, $roof, 600, tree: false);
    }

    private static function building($image, array $wall, int $seed): void
    {
        $ground = 560;
        self::sky($image, $ground);
        imagefilledrectangle($image, 0, $ground, self::WIDTH, self::HEIGHT, self::color($image, [150, 150, 150]));
        //prédio vizinho, mais escuro
        imagefilledrectangle($image, 80, 220, 280, $ground, self::color($image, [150, 160, 175]));
        imagefilledrectangle($image, 340, 90, 660, $ground, self::color($image, $wall));
        $glass = self::color($image, [140, 190, 225]);
        for ($y = 120; $y < $ground - 60; $y += 70) {
            for ($x = 370; $x < 640; $x += 70) {
                imagefilledrectangle($image, $x, $y, $x + 40, $y + 40, $glass);
            }
        }
        imagefilledrectangle($image, 470, $ground - 70, 530, $ground, self::color($image, [90, 90, 100]));
        imagefilledrectangle($image, 720, 300 - ($seed % 3) * 40, 880, $ground, self::color($image, [180, 170, 160]));
    }

    private static function service($image, int $seed): void
    {
        $backgrounds = [[236, 242, 248], [248, 240, 230], [236, 246, 236]];
        imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, self::color($image, $backgrounds[$seed % 3]));
        //caixa de ferramentas
        imagefilledrectangle($image, 300, 300, 660, 500, self::color($image, [200, 70, 60]));
        imagefilledrectangle($image, 300, 300, 660, 340, self::color($image, [170, 50, 45]));
        imagesetthickness($image, 14);
        imagearc($image, 480, 300, 160, 110, 180, 360, self::color($image, [90, 90, 90]));
        //chave inglesa
        imageline($image, 380, 250, 560, 150, self::color($image, [120, 120, 130]));
        imagesetthickness($image, 1);
        imagefilledellipse($image, 575, 142, 60, 60, self::color($image, [120, 120, 130]));
    }

    private static function interior($image, array $wall, int $seed): void
    {
        imagefilledrectangle($image, 0, 0, self::WIDTH, 430, self::color($image, $wall));
        imagefilledrectangle($image, 0, 430, self::WIDTH, self::HEIGHT, self::color($image, [176, 132, 92]));
        //janela com vista
        imagefilledrectangle($image, 560, 90, 840, 320, self::color($image, [170, 215, 240]));
        imagerectangle($image, 560, 90, 840, 320, self::color($image, [255, 255, 255]));
        imageline($image, 700, 90, 700, 320, self::color($image, [255, 255, 255]));
        //sofá
        $sofa = [[90, 110, 140], [140, 90, 80], [100, 130, 100]][$seed % 3];
        imagefilledrectangle($image, 120, 330, 480, 470, self::color($image, $sofa));
        imagefilledrectangle($image, 120, 280, 480, 340, self::color($image, array_map(fn ($c) => max(0, $c - 25), $sofa)));
        //tapete e luminária
        imagefilledellipse($image, 320, 560, 420, 90, self::color($image, [220, 200, 170]));
        imageline($image, 900, 430, 900, 250, self::color($image, [60, 60, 60]));
        imagefilledpolygon($image, [860, 250, 940, 250, 920, 200, 880, 200], self::color($image, [240, 220, 160]));
    }
}
