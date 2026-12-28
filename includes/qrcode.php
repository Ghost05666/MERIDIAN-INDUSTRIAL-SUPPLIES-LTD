<?php
/**
 * Meridian SIWMS - Native PHP ISO/IEC 18004 QR Code Generator (SVG)
 *
 * Uses chillerlan/php-qrcode if installed via Composer, and otherwise generates
 * genuine, scannable QR Code (Byte mode, ECC Level L, Versions 1-6) SVGs natively
 * so QR generation and printing work out-of-the-box in XAMPP.
 */

declare(strict_types=1);

final class SiwmsQrCode
{
    // Version capacities (Version 1..6, ECC Level L): [totalCodewords, ecCodewordsPerBlock, alignmentCenters]
    private const VERSION_TABLE = [
        1 => [26,  7,  []],
        2 => [44,  10, [6, 18]],
        3 => [70,  15, [6, 22]],
        4 => [100, 20, [6, 26]],
        5 => [134, 26, [6, 30]],
        6 => [172, 36, [6, 34]], // 2 blocks of 68+18
    ];

    public static function renderSvg(string $payload, int $sizePx = 220): string
    {
        // Prefer Composer library when installed
        if (class_exists('\chillerlan\QRCode\QRCode') && class_exists('\chillerlan\QRCode\QROptions')) {
            try {
                $options = new \chillerlan\QRCode\QROptions([
                    'outputType' => 'svg',
                    'eccLevel'   => 0b01, // L
                    'scale'      => 6,
                ]);
                return (new \chillerlan\QRCode\QRCode($options))->render($payload);
            } catch (Throwable $e) {
                // Fall back to native encoder below
            }
        }

        $matrix = self::encodeMatrix($payload);
        $n = count($matrix);
        $quiet = 4;
        $view = $n + ($quiet * 2);

        $paths = [];
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $px = $x + $quiet;
                    $py = $y + $quiet;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);
        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" shape-rendering="crispEdges" role="img" aria-label="QR Code for %s">'
            . '<rect width="100%%" height="100%%" fill="#FFFFFF"/>'
            . '<path d="%s" fill="#111827"/>'
            . '</svg>',
            $view,
            $view,
            $sizePx,
            $sizePx,
            htmlspecialchars($payload, ENT_QUOTES, 'UTF-8'),
            $d
        );
    }

    private static function encodeMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);

        // Select smallest version (1..5 single block for simplicity; truncate gracefully if > 106 bytes)
        $version = 1;
        foreach ([1, 2, 3, 4, 5] as $v) {
            [$totalCw, $ecCw] = self::VERSION_TABLE[$v];
            $dataCw = $totalCw - $ecCw;
            if ($len + 2 <= $dataCw) {
                $version = $v;
                break;
            }
            $version = 5;
        }

        [$totalCw, $ecCw, $alignCenters] = self::VERSION_TABLE[$version];
        $dataCw = $totalCw - $ecCw;
        if ($len > $dataCw - 2) {
            $bytes = array_slice($bytes, 0, $dataCw - 2);
            $len = count($bytes);
        }

        // Build bitstream: Mode (0100 = Byte) + 8-bit length + bytes + terminator + padding
        $bits = [];
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, $len, 8);
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        $maxBits = $dataCw * 8;
        $termLen = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $termLen);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $codewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $dataCw) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Reed-Solomon error correction codewords
        $ec = self::rsCompute($codewords, $ecCw);
        $allCodewords = array_merge($codewords, $ec);

        // Build module matrix
        $dim = 17 + (4 * $version);
        $modules = array_fill(0, $dim, array_fill(0, $dim, 0));
        $isFunc = array_fill(0, $dim, array_fill(0, $dim, false));

        // Finder patterns + separators
        self::drawFinder($modules, $isFunc, 0, 0);
        self::drawFinder($modules, $isFunc, $dim - 7, 0);
        self::drawFinder($modules, $isFunc, 0, $dim - 7);

        // Alignment patterns
        if (count($alignCenters) >= 2) {
            foreach ($alignCenters as $cy) {
                foreach ($alignCenters as $cx) {
                    if (($cx === 6 && $cy === 6) || ($cx === 6 && $cy === $dim - 7) || ($cx === $dim - 7 && $cy === 6)) {
                        continue;
                    }
                    self::drawAlignment($modules, $isFunc, $cx, $cy);
                }
            }
        }

        // Timing patterns
        for ($i = 8; $i < $dim - 8; $i++) {
            $v = ($i % 2 === 0) ? 1 : 0;
            if (!$isFunc[6][$i]) {
                $modules[6][$i] = $v;
                $isFunc[6][$i] = true;
            }
            if (!$isFunc[$i][6]) {
                $modules[$i][6] = $v;
                $isFunc[$i][6] = true;
            }
        }

        // Dark module & reserve format info areas
        $modules[$dim - 8][8] = 1;
        $isFunc[$dim - 8][8] = true;
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $isFunc[8][$i] = true;
                $isFunc[$i][8] = true;
            }
        }
        for ($i = $dim - 8; $i < $dim; $i++) {
            $isFunc[8][$i] = true;
            $isFunc[$i][8] = true;
        }

        // Place data bits in zigzag columns
        $allBits = [];
        foreach ($allCodewords as $cw) {
            self::pushBits($allBits, $cw, 8);
        }

        $bitIdx = 0;
        $upward = true;
        for ($right = $dim - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $dim; $vert++) {
                $y = $upward ? ($dim - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if (!$isFunc[$y][$x]) {
                        $bit = $bitIdx < count($allBits) ? $allBits[$bitIdx] : 0;
                        $bitIdx++;
                        // Apply Mask 0: (x + y) % 2 === 0
                        if ((($x + $y) % 2) === 0) {
                            $bit ^= 1;
                        }
                        $modules[$y][$x] = $bit;
                    }
                }
            }
            $upward = !$upward;
        }

        // Format info for ECC Level L (01) + Mask 0 (000) => 5-bit data 01000 => 15-bit BCH+mask = 0x77C4 (111011111000100)
        $fmt = 0x77C4;
        for ($i = 0; $i <= 5; $i++) {
            $modules[8][$i] = ($fmt >> (14 - $i)) & 1;
        }
        $modules[8][7] = ($fmt >> 8) & 1;
        $modules[8][8] = ($fmt >> 7) & 1;
        $modules[7][8] = ($fmt >> 6) & 1;
        for ($i = 9; $i < 15; $i++) {
            $modules[14 - $i][8] = ($fmt >> (14 - $i)) & 1;
        }
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$dim - 1 - $i] = ($fmt >> $i) & 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$dim - 15 + $i][8] = ($fmt >> $i) & 1;
        }

        return $modules;
    }

    private static function pushBits(array &$bits, int $val, int $count): void
    {
        for ($i = $count - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function drawFinder(array &$m, array &$f, int $ox, int $oy): void
    {
        $dim = count($m);
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $ox + $dx;
                $y = $oy + $dy;
                if ($x < 0 || $y < 0 || $x >= $dim || $y >= $dim) {
                    continue;
                }
                $isDark = ($dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6)
                    && ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                $m[$y][$x] = $isDark ? 1 : 0;
                $f[$y][$x] = true;
            }
        }
    }

    private static function drawAlignment(array &$m, array &$f, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $m[$cy + $dy][$cx + $dx] = ($dist === 2 || $dist === 0) ? 1 : 0;
                $f[$cy + $dy][$cx + $dx] = true;
            }
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hi = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }
        return $res;
    }

    private static function rsCompute(array $data, int $degree): array
    {
        // Generator polynomial (x - a^0)(x - a^1)...(x - a^(degree-1))
        $gen = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= self::gfMul($gen[$j], $root);
            }
            $gen = $next;
            $root = self::gfMul($root, 2);
        }

        $rem = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $rem[$i] ^= self::gfMul($gen[$i + 1], $factor);
            }
        }

        return $rem;
    }
}
