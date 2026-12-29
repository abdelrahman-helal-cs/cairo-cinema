<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Self-contained QR Code encoder (byte mode, error correction level M, versions 1-10).
 *
 * Written from the ISO/IEC 18004 specification so the project needs no Composer package
 * and no image library: the code is rendered as inline SVG.
 */
final class QrCode
{
    /** Block structure for error correction level M: [count, totalCodewords, dataCodewords, ...] */
    private static $blocksM = [
        1  => [1, 26, 16],
        2  => [1, 44, 28],
        3  => [1, 70, 44],
        4  => [2, 50, 32],
        5  => [2, 67, 43],
        6  => [4, 43, 27],
        7  => [4, 49, 31],
        8  => [2, 60, 38, 2, 61, 39],
        9  => [3, 58, 36, 2, 59, 37],
        10 => [4, 69, 43, 1, 70, 44],
    ];

    /** Alignment pattern centre coordinates per version. */
    private static $alignment = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Build the module matrix for a text payload.
     *
     * @return array<int,array<int,bool>> rows of booleans, true = dark
     */
    public static function matrix(string $text): array
    {
        $bytes    = array_values(unpack('C*', $text) ?: []);
        $length   = count($bytes);
        $version  = 0;
        $capacity = 0;

        for ($v = 1; $v <= 10; $v++) {
            $countBits = $v < 10 ? 8 : 16;
            $dataCw    = self::dataCodewords($v);
            if (4 + $countBits + 8 * $length <= $dataCw * 8) {
                $version  = $v;
                $capacity = $dataCw;
                break;
            }
        }
        if ($version === 0) {
            throw new \InvalidArgumentException('Payload too long for QR versions 1-10.');
        }

        $bits = '0100'; // byte mode
        $countBits = $version < 10 ? 8 : 16;
        $bits .= str_pad(decbin($length), $countBits, '0', STR_PAD_LEFT);
        foreach ($bytes as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        // Terminator, byte alignment, padding bytes 0xEC / 0x11
        $capacityBits = $capacity * 8;
        $bits .= str_repeat('0', min(4, $capacityBits - strlen($bits)));
        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - strlen($bits) % 8);
        }
        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (strlen($bits) < $capacityBits) {
            $bits .= str_pad(decbin($padBytes[$padIndex % 2]), 8, '0', STR_PAD_LEFT);
            $padIndex++;
        }

        $codewords = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $codewords[] = bindec(substr($bits, $i, 8));
        }

        $final = self::interleave($codewords, $version);

        $size     = 17 + 4 * $version;
        $matrix   = array_fill(0, $size, array_fill(0, $size, 0));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFunctionPatterns($matrix, $reserved, $version, $size);
        self::placeData($matrix, $reserved, $final, $size);

        $bestMask    = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix  = $matrix;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $matrix;
            self::applyMask($candidate, $reserved, $mask, $size);
            self::placeFormat($candidate, $mask, $size);
            $penalty = self::penalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask    = $mask;
                $bestMatrix  = $candidate;
            }
        }

        $result = [];
        for ($r = 0; $r < $size; $r++) {
            $row = [];
            for ($c = 0; $c < $size; $c++) {
                $row[] = $bestMatrix[$r][$c] === 1;
            }
            $result[] = $row;
        }
        return $result;
    }

    /**
     * Render the QR code as a standalone SVG string.
     */
    public static function svg(string $text, int $moduleSize = 5, int $margin = 4): string
    {
        $matrix = self::matrix($text);
        $count  = count($matrix);
        $dim    = ($count + 2 * $margin) * $moduleSize;

        $path = '';
        foreach ($matrix as $r => $row) {
            foreach ($row as $c => $dark) {
                if (!$dark) {
                    continue;
                }
                $x = ($c + $margin) * $moduleSize;
                $y = ($r + $margin) * $moduleSize;
                $path .= 'M' . $x . ' ' . $y . 'h' . $moduleSize . 'v' . $moduleSize . 'h-' . $moduleSize . 'z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $dim . '" height="' . $dim
            . '" viewBox="0 0 ' . $dim . ' ' . $dim . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#ffffff"/>'
            . '<path d="' . $path . '" fill="#000000"/></svg>';
    }

    private static function dataCodewords(int $version): int
    {
        $total = 0;
        $groups = self::$blocksM[$version];
        for ($i = 0; $i < count($groups); $i += 3) {
            $total += $groups[$i] * $groups[$i + 2];
        }
        return $total;
    }

    /**
     * Split data into blocks, add Reed-Solomon codewords and interleave.
     *
     * @param array<int,int> $codewords
     * @return array<int,int>
     */
    private static function interleave(array $codewords, int $version): array
    {
        $groups = self::$blocksM[$version];
        $blocks = [];
        $offset = 0;

        for ($i = 0; $i < count($groups); $i += 3) {
            $count     = $groups[$i];
            $totalCw   = $groups[$i + 1];
            $dataCw    = $groups[$i + 2];
            $eccLen    = $totalCw - $dataCw;

            for ($b = 0; $b < $count; $b++) {
                $data     = array_slice($codewords, $offset, $dataCw);
                $offset  += $dataCw;
                $blocks[] = ['data' => $data, 'ecc' => self::rsEncode($data, $eccLen)];
            }
        }

        $out      = [];
        $maxData  = 0;
        $eccLen   = 0;
        foreach ($blocks as $block) {
            $maxData = max($maxData, count($block['data']));
            $eccLen  = max($eccLen, count($block['ecc']));
        }

        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $block) {
                if (isset($block['data'][$i])) {
                    $out[] = $block['data'][$i];
                }
            }
        }
        for ($i = 0; $i < $eccLen; $i++) {
            foreach ($blocks as $block) {
                if (isset($block['ecc'][$i])) {
                    $out[] = $block['ecc'][$i];
                }
            }
        }
        return $out;
    }

    /**
     * @param array<int,int> $data
     * @return array<int,int>
     */
    private static function rsEncode(array $data, int $eccLen): array
    {
        $generator = self::generatorPoly($eccLen);
        $remainder = array_fill(0, $eccLen, 0);

        foreach ($data as $value) {
            $factor = $value ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $eccLen; $i++) {
                $remainder[$i] ^= self::gfMul($generator[$i + 1], $factor);
            }
        }
        return $remainder;
    }

    /**
     * @return array<int,int>
     */
    private static function generatorPoly(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $alpha = self::gfPow($i);
            $next  = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $j => $coef) {
                $next[$j]     ^= $coef;
                $next[$j + 1] ^= self::gfMul($coef, $alpha);
            }
            $poly = $next;
        }
        return $poly;
    }

    private static function gfMul(int $a, int $b): int
    {
        $result = 0;
        while ($b > 0) {
            if ($b & 1) {
                $result ^= $a;
            }
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11D;
            }
            $b >>= 1;
        }
        return $result & 0xFF;
    }

    private static function gfPow(int $exponent): int
    {
        $result = 1;
        for ($i = 0; $i < $exponent; $i++) {
            $result = self::gfMul($result, 2);
        }
        return $result;
    }

    /**
     * @param array<int,array<int,int>>  $matrix
     * @param array<int,array<int,bool>> $reserved
     */
    private static function placeFunctionPatterns(array &$matrix, array &$reserved, int $version, int $size): void
    {
        // Finder patterns with separators
        $origins = [[0, 0], [0, $size - 7], [$size - 7, 0]];
        foreach ($origins as $origin) {
            $top = $origin[0];
            $left = $origin[1];
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $row = $top + $r;
                    $col = $left + $c;
                    if ($row < 0 || $col < 0 || $row >= $size || $col >= $size) {
                        continue;
                    }
                    $isDark = ($r >= 0 && $r <= 6 && ($c === 0 || $c === 6))
                        || ($c >= 0 && $c <= 6 && ($r === 0 || $r === 6))
                        || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                    $matrix[$row][$col]   = $isDark ? 1 : 0;
                    $reserved[$row][$col] = true;
                }
            }
        }

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $value = $i % 2 === 0 ? 1 : 0;
            $matrix[6][$i]   = $value;
            $reserved[6][$i] = true;
            $matrix[$i][6]   = $value;
            $reserved[$i][6] = true;
        }

        // Alignment patterns
        $positions = self::$alignment[$version];
        $last      = count($positions) - 1;
        foreach ($positions as $i => $rowCentre) {
            foreach ($positions as $j => $colCentre) {
                $overlapsFinder = ($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0);
                if ($overlapsFinder) {
                    continue;
                }
                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        $isDark = max(abs($r), abs($c)) !== 1;
                        $matrix[$rowCentre + $r][$colCentre + $c]   = $isDark ? 1 : 0;
                        $reserved[$rowCentre + $r][$colCentre + $c] = true;
                    }
                }
            }
        }

        // Reserve format information areas and the dark module
        for ($i = 0; $i <= 8; $i++) {
            if (!$reserved[8][$i]) {
                $reserved[8][$i] = true;
            }
            if (!$reserved[$i][8]) {
                $reserved[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
        $matrix[$size - 8][8]   = 1;
        $reserved[$size - 8][8] = true;

        // Version information (versions 7 and above)
        if ($version >= 7) {
            $versionBits = self::versionBits($version);
            for ($i = 0; $i < 18; $i++) {
                $bit = ($versionBits >> $i) & 1;
                $row = intdiv($i, 3);
                $col = $size - 11 + ($i % 3);
                $matrix[$row][$col]   = $bit;
                $reserved[$row][$col] = true;
                $matrix[$col][$row]   = $bit;
                $reserved[$col][$row] = true;
            }
        }
    }

    private static function versionBits(int $version): int
    {
        $data = $version;
        $rem  = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
        }
        return (($data << 12) | ($rem & 0xFFF));
    }

    /**
     * @param array<int,array<int,int>>  $matrix
     * @param array<int,array<int,bool>> $reserved
     * @param array<int,int>             $codewords
     */
    private static function placeData(array &$matrix, array $reserved, array $codewords, int $size): void
    {
        $bits = '';
        foreach ($codewords as $codeword) {
            $bits .= str_pad(decbin($codeword), 8, '0', STR_PAD_LEFT);
        }

        $index  = 0;
        $length = strlen($bits);
        $upward = true;

        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col = 5;
            }
            for ($i = 0; $i < $size; $i++) {
                $row = $upward ? $size - 1 - $i : $i;
                foreach ([$col, $col - 1] as $c) {
                    if (!empty($reserved[$row][$c])) {
                        continue;
                    }
                    $bit = $index < $length ? (int) $bits[$index] : 0;
                    $index++;
                    $matrix[$row][$c] = $bit;
                }
            }
            $upward = !$upward;
        }
    }

    /**
     * @param array<int,array<int,int>>  $matrix
     * @param array<int,array<int,bool>> $reserved
     */
    private static function applyMask(array &$matrix, array $reserved, int $mask, int $size): void
    {
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if (!empty($reserved[$r][$c])) {
                    continue;
                }
                $invert = false;
                switch ($mask) {
                    case 0: $invert = ($r + $c) % 2 === 0; break;
                    case 1: $invert = $r % 2 === 0; break;
                    case 2: $invert = $c % 3 === 0; break;
                    case 3: $invert = ($r + $c) % 3 === 0; break;
                    case 4: $invert = (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0; break;
                    case 5: $invert = (($r * $c) % 2 + ($r * $c) % 3) === 0; break;
                    case 6: $invert = ((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0; break;
                    case 7: $invert = ((($r + $c) % 2 + ($r * $c) % 3) % 2) === 0; break;
                }
                if ($invert) {
                    $matrix[$r][$c] = $matrix[$r][$c] === 1 ? 0 : 1;
                }
            }
        }
    }

    /**
     * @param array<int,array<int,int>> $matrix
     */
    private static function placeFormat(array &$matrix, int $mask, int $size): void
    {
        $eccBits = 0; // level M
        $data    = ($eccBits << 3) | $mask;
        $rem     = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $format = (($data << 10) | ($rem & 0x3FF)) ^ 0x5412;

        for ($i = 0; $i < 15; $i++) {
            $bit = ($format >> $i) & 1;

            if ($i < 6) {
                $matrix[$i][8] = $bit;
            } elseif ($i === 6) {
                $matrix[7][8] = $bit;
            } elseif ($i === 7) {
                $matrix[8][8] = $bit;
            } elseif ($i === 8) {
                $matrix[8][7] = $bit;
            } else {
                $matrix[8][14 - $i] = $bit;
            }

            if ($i < 8) {
                $matrix[8][$size - 1 - $i] = $bit;
            } else {
                $matrix[$size - 7 + ($i - 8)][8] = $bit;
            }
        }
        $matrix[$size - 8][8] = 1;
    }

    /**
     * @param array<int,array<int,int>> $matrix
     */
    private static function penalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // Rule 1: runs of five or more same-colour modules
        for ($r = 0; $r < $size; $r++) {
            $run  = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($matrix[$r][$c] === $matrix[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $penalty += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }
        }
        for ($c = 0; $c < $size; $c++) {
            $run = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($matrix[$r][$c] === $matrix[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $penalty += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }
        }

        // Rule 2: 2x2 blocks of the same colour
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $matrix[$r][$c];
                if ($v === $matrix[$r][$c + 1] && $v === $matrix[$r + 1][$c] && $v === $matrix[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        // Rule 3: finder-like patterns
        $pattern1 = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0];
        $pattern2 = [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c <= $size - 11; $c++) {
                $slice = array_slice($matrix[$r], $c, 11);
                if ($slice === $pattern1 || $slice === $pattern2) {
                    $penalty += 40;
                }
            }
        }
        for ($c = 0; $c < $size; $c++) {
            for ($r = 0; $r <= $size - 11; $r++) {
                $slice = [];
                for ($k = 0; $k < 11; $k++) {
                    $slice[] = $matrix[$r + $k][$c];
                }
                if ($slice === $pattern1 || $slice === $pattern2) {
                    $penalty += 40;
                }
            }
        }

        // Rule 4: balance of dark modules
        $dark = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $dark++;
                }
            }
        }
        $ratio  = $dark * 100 / ($size * $size);
        $dev    = (int) (floor(abs($ratio - 50) / 5));
        $penalty += $dev * 10;

        return $penalty;
    }
}
