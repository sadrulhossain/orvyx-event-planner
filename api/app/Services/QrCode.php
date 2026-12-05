<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Minimal QR Code encoder for short ticket codes: version 1 (21 x 21), error correction M, byte mode, mask 0.
 * Holds up to 14 bytes, enough for a reference code such as `EV-7KQ3M9XP`. No dependency.
 */
class QrCode
{
    private const SIZE = 21;

    private const DATA_WORDS = 16;

    private const EC_WORDS = 10;

    /** @var array<int, array<int, bool>> */
    private array $modules = [];

    /** @var array<int, array<int, bool>> */
    private array $isFunction = [];

    /** An SVG image of the code with a 4-module quiet zone; `$scale` is the pixel size of one module. */
    public function svg(string $text, int $scale = 8): string
    {
        $this->build($text);
        $border = 4;
        $dim = self::SIZE + $border * 2;
        $path = '';

        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                if ($this->modules[$y][$x]) {
                    $path .= 'M'.($x + $border).','.($y + $border).'h1v1h-1z';
                }
            }
        }

        $px = $dim * $scale;

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            ."<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$dim} {$dim}\" width=\"{$px}\" height=\"{$px}\" shape-rendering=\"crispEdges\">"
            ."<rect width=\"{$dim}\" height=\"{$dim}\" fill=\"#fff\"/><path d=\"{$path}\" fill=\"#000\"/></svg>\n";
    }

    /** @return array<int, array<int, bool>> rows of dark (true) and light modules, without the quiet zone */
    public function matrix(string $text): array
    {
        $this->build($text);

        return $this->modules;
    }

    private function build(string $text): void
    {
        $length = strlen($text);

        if ($length === 0 || $length > 14) {
            throw new InvalidArgumentException('A version 1-M QR code holds 1 to 14 bytes.');
        }

        $this->modules = array_fill(0, self::SIZE, array_fill(0, self::SIZE, false));
        $this->isFunction = array_fill(0, self::SIZE, array_fill(0, self::SIZE, false));

        $this->drawFunctionPatterns();
        $this->drawCodewords($this->codewords($text));
        $this->drawFormat();
    }

    /** @return list<int> data followed by error correction codewords */
    private function codewords(string $text): array
    {
        $bits = '0100'.str_pad(decbin(strlen($text)), 8, '0', STR_PAD_LEFT);

        foreach (str_split($text) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $capacity = self::DATA_WORDS * 8;
        $bits .= str_repeat('0', min(4, $capacity - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        $data = array_map('bindec', str_split($bits, 8));

        for ($pad = 0xEC; count($data) < self::DATA_WORDS; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }

        return [...$data, ...$this->reedSolomon($data)];
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private function reedSolomon(array $data): array
    {
        [$exp, $log] = $this->galoisTables();

        // Generator polynomial: product of (x - 2^i), i = 0..9; coefficients highest degree first, leading 1 omitted.
        $gen = [1];

        for ($i = 0; $i < self::EC_WORDS; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);

            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= $coef === 0 ? 0 : $exp[($log[$coef] + $i) % 255];
            }

            $gen = $next;
        }

        $rem = array_fill(0, self::EC_WORDS, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;

            if ($factor !== 0) {
                for ($i = 0; $i < self::EC_WORDS; $i++) {
                    $g = $gen[$i + 1];
                    $rem[$i] ^= $g === 0 ? 0 : $exp[($log[$g] + $log[$factor]) % 255];
                }
            }
        }

        return $rem;
    }

    /** @return array{0: list<int>, 1: list<int>} exp and log tables of GF(256) with polynomial 0x11D */
    private function galoisTables(): array
    {
        $exp = [];
        $log = array_fill(0, 256, 0);
        $x = 1;

        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;

            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }

        return [$exp, $log];
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < self::SIZE; $i++) {
            $this->setFunction($i, 6, $i % 2 === 0);
            $this->setFunction(6, $i, $i % 2 === 0);
        }

        foreach ([[3, 3], [self::SIZE - 4, 3], [3, self::SIZE - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;

                    if ($x >= 0 && $x < self::SIZE && $y >= 0 && $y < self::SIZE) {
                        $this->setFunction($x, $y, ! in_array(max(abs($dx), abs($dy)), [2, 4], true));
                    }
                }
            }
        }

        $this->drawFormat();
    }

    /** Format information: error correction M (bits 00) and mask 0, BCH protected, written twice. */
    private function drawFormat(): void
    {
        $data = 0b00 << 3 | 0;
        $rem = $data;

        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }

        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn (int $i): bool => (($bits >> $i) & 1) === 1;
        $n = self::SIZE;

        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction(8, $i, $bit($i));
        }

        $this->setFunction(8, 7, $bit(6));
        $this->setFunction(8, 8, $bit(7));
        $this->setFunction(7, 8, $bit(8));

        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->setFunction($n - 1 - $i, 8, $bit($i));
        }

        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $n - 15 + $i, $bit($i));
        }

        $this->setFunction(8, $n - 8, true);
    }

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    /** @param  list<int>  $words */
    private function drawCodewords(array $words): void
    {
        $bits = '';

        foreach ($words as $word) {
            $bits .= str_pad(decbin($word), 8, '0', STR_PAD_LEFT);
        }

        $i = 0;

        for ($right = self::SIZE - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($vert = 0; $vert < self::SIZE; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $y = ((($right + 1) & 2) === 0) ? self::SIZE - 1 - $vert : $vert;

                    if (! $this->isFunction[$y][$x] && $i < strlen($bits)) {
                        // Mask 0 flips the modules where (x + y) is even.
                        $this->modules[$y][$x] = (($bits[$i] === '1') xor (($x + $y) % 2 === 0));
                        $i++;
                    }
                }
            }
        }
    }
}
