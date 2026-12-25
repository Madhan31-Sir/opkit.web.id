<?php

declare(strict_types=1);

namespace OpKit\Services;

/**
 * Generator SVG QR deterministik untuk tampilan QRIS / GoPay / DANA Mode Simulasi.
 * Untuk mode produksi Midtrans/Tripay, gambar QR resmi dari API payment gateway akan ditampilkan langsung.
 */
class QrSvgGenerator
{
    public static function render(string $payload, int $size = 220): string
    {
        $grid = 25;
        $matrix = array_fill(0, $grid, array_fill(0, $grid, false));

        // 3 Finder patterns (top-left, top-right, bottom-left)
        self::placeFinder($matrix, 0, 0);
        self::placeFinder($matrix, $grid - 7, 0);
        self::placeFinder($matrix, 0, $grid - 7);

        // Alignment pattern near bottom-right
        self::placeAlignment($matrix, $grid - 9, $grid - 9);

        // Timing patterns
        for ($i = 8; $i < $grid - 8; $i++) {
            $matrix[6][$i] = ($i % 2 === 0);
            $matrix[$i][6] = ($i % 2 === 0);
        }

        // Deterministic payload bits
        $hashStream = '';
        for ($round = 0; $round < 12; $round++) {
            $hashStream .= hash('sha256', $payload . '|' . $round, true);
        }
        $bitIdx = 0;
        $totalBits = strlen($hashStream) * 8;

        for ($y = 0; $y < $grid; $y++) {
            for ($x = 0; $x < $grid; $x++) {
                if (self::isReserved($x, $y, $grid)) {
                    continue;
                }
                $byte = ord($hashStream[(int) floor($bitIdx / 8) % strlen($hashStream)]);
                $bit = ($byte >> ($bitIdx % 8)) & 1;
                $matrix[$y][$x] = ($bit === 1);
                $bitIdx = ($bitIdx + 1) % $totalBits;
            }
        }

        $cell = $size / ($grid + 4);
        $offset = $cell * 2;
        $rects = '';
        for ($y = 0; $y < $grid; $y++) {
            for ($x = 0; $x < $grid; $x++) {
                if ($matrix[$y][$x]) {
                    $rx = number_format($offset + $x * $cell, 2, '.', '');
                    $ry = number_format($offset + $y * $cell, 2, '.', '');
                    $cw = number_format($cell + 0.15, 2, '.', '');
                    $rects .= "<rect x=\"{$rx}\" y=\"{$ry}\" width=\"{$cw}\" height=\"{$cw}\" fill=\"#0f172a\"/>";
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $size . '" height="' . $size . '" role="img" aria-label="QR Code Pembayaran">'
            . '<rect width="100%" height="100%" rx="12" fill="#ffffff"/>'
            . $rects
            . '</svg>';
    }

    private static function placeFinder(array &$m, int $ox, int $oy): void
    {
        for ($y = 0; $y < 7; $y++) {
            for ($x = 0; $x < 7; $x++) {
                $border = ($x === 0 || $x === 6 || $y === 0 || $y === 6);
                $center = ($x >= 2 && $x <= 4 && $y >= 2 && $y <= 4);
                $m[$oy + $y][$ox + $x] = $border || $center;
            }
        }
    }

    private static function placeAlignment(array &$m, int $ox, int $oy): void
    {
        for ($y = 0; $y < 5; $y++) {
            for ($x = 0; $x < 5; $x++) {
                $border = ($x === 0 || $x === 4 || $y === 0 || $y === 4);
                $center = ($x === 2 && $y === 2);
                $m[$oy + $y][$ox + $x] = $border || $center;
            }
        }
    }

    private static function isReserved(int $x, int $y, int $grid): bool
    {
        if ($x < 8 && $y < 8) return true;
        if ($x >= $grid - 8 && $y < 8) return true;
        if ($x < 8 && $y >= $grid - 8) return true;
        if ($x === 6 || $y === 6) return true;
        if ($x >= $grid - 9 && $x <= $grid - 5 && $y >= $grid - 9 && $y <= $grid - 5) return true;
        return false;
    }
}
