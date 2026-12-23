<?php

declare(strict_types=1);

namespace Madorin\Barcode\Render;

use Madorin\Barcode\Symbol;

/**
 * A 1-bit greyscale PNG exactly $size pixels wide. A module takes the largest whole number of pixels that fits, since
 * a fractional one blurs its edges; what is left goes to the quiet zone, split between the two sides. The quiet zone
 * above and below is the one on the left and on the right, so a square symbol makes a square image.
 */
final readonly class Png implements Renderer
{

    /** At most what a stored deflate block holds. */
    private const int STORED_BLOCK = 65535;

    /** In pixels; the image is built in memory: MAX_SIZE a side, the most a higher one may cover too, is about 12 MB. */
    private const int MAX_SIZE = 10000;

    private const int MAX_MARGIN = 100;

    /**
     * @param int $size the width of the image in pixels, the quiet zone included
     * @param ?int $margin the quiet zone, in modules, on each side; null is the one the symbology asks
     * @param bool $compress false writes stored blocks even with zlib loaded
     */
    public function __construct(public int $size, public ?int $margin = null, public bool $compress = true)
    {
        if ($size < 1 || $size > self::MAX_SIZE) {
            throw new \InvalidArgumentException('size must be 1–' . self::MAX_SIZE . ", got $size");
        }
        if ($margin !== null && ($margin < 0 || $margin > self::MAX_MARGIN)) {
            throw new \InvalidArgumentException('margin must be 0–' . self::MAX_MARGIN . " or null, got $margin");
        }
    }

    public function mediaType(): string
    {
        return 'image/png';
    }

    /**
     * @throws \InvalidArgumentException when $size is too small for the symbol and the margin, or makes the image too high,
     *                                   or the margin would cut a label of the symbol, or a label cannot be drawn
     */
    public function render(Symbol $symbol): string
    {
        $size = $this->size;
        $margin = $this->margin ?? $symbol->quietZone;
        Glyphs::check($symbol, $margin);
        $n = $symbol->width + 2 * $margin;
        $scale = intdiv($size, $n);
        if ($scale < 1) {
            throw new \InvalidArgumentException(
                "a symbol $symbol->width modules wide with a margin of $margin needs $n pixels, not $size",
            );
        }
        $offset = intdiv($size - $symbol->width * $scale, 2);
        $after = $size - $offset - $symbol->width * $scale;
        $height = $offset + $symbol->height * $scale + $after;
        if ($size * $height > self::MAX_SIZE ** 2) {
            throw new \InvalidArgumentException(
                "an image of $size × $height pixels is over the " . self::MAX_SIZE ** 2 . ' allowed, take a smaller size',
            );
        }
        $octets = self::octets();

        $blank = "\0" . self::pack(str_repeat('1', $size), $octets);
        $raw = str_repeat($blank, $offset);
        $light = str_repeat('1', $scale);
        $dark = str_repeat('0', $scale);
        $before = str_repeat('1', $offset);
        $tail = str_repeat('1', $after);
        $glyphs = Glyphs::pixels($symbol->labels, $scale);
        $previous = null;
        foreach ($symbol->rows as $y => $row) {
            if ($row !== $previous) {
                $line = $before . strtr($row, ['0' => $light, '1' => $dark]) . $tail;
                $strip = str_repeat("\0" . self::pack($line, $octets), $scale);
                $previous = $row;
            }
            if (!isset($glyphs[$y])) {
                $raw .= $strip;
                continue;
            }
            for ($i = 0; $i < $scale; $i++) {
                $drawn = $line;
                foreach ($glyphs[$y][$i] ?? [] as [$x, $length]) {
                    $drawn = substr_replace($drawn, str_repeat('0', $length), $offset + $x, $length);
                }
                $raw .= "\0" . self::pack($drawn, $octets);
            }
        }
        $raw .= str_repeat($blank, $after);

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNCCCCC', $size, $height, 1, 0, 0, 0, 0))
            . self::chunk('IDAT', $this->deflate($raw))
            . self::chunk('IEND', '');
    }

    /** @param array<string, string> $octets */
    static private function pack(string $bits, array $octets): string
    {
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        // Every 8-bit window is a key, so strtr stays aligned on the octets.
        return strtr($bits, $octets);
    }

    /** @return array<string, string> eight '0' and '1' => the byte they spell */
    static private function octets(): array
    {
        static $octets = [];
        if ($octets === []) {
            for ($byte = 0; $byte < 256; $byte++) {
                $octets[sprintf('%08b', $byte)] = chr($byte);
            }
        }

        return $octets;
    }

    static private function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    private function deflate(string $raw): string
    {
        if ($this->compress && function_exists('gzcompress')) {
            return gzcompress($raw);
        }
        $out = "\x78\x01";
        $blocks = str_split($raw, self::STORED_BLOCK);
        $last = count($blocks) - 1;
        foreach ($blocks as $i => $block) {
            $len = strlen($block);
            $out .= chr($i === $last ? 1 : 0) . pack('vv', $len, $len ^ 0xFFFF) . $block;
        }

        return $out . hex2bin(hash('adler32', $raw));
    }
}
