<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

/** A piece of data in a single mode; made only by the factories, so always valid. */
final readonly class Segment
{

    private const string ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    private const int UTF8 = 26;

    private function __construct(
        public Mode $mode,
        /** @internal characters (bytes in Byte mode), what the count field holds; 0 for Eci */
        public int $count,
        /** @internal the data bits, '0' and '1', without the mode indicator and the count */
        public string $bits,
    ) {}

    /** @throws \InvalidArgumentException for anything but digits */
    static public function numeric(string $digits): self
    {
        if (preg_match('/[^0-9]/', $digits, $found, PREG_OFFSET_CAPTURE)) {
            throw new \InvalidArgumentException('numeric: only digits are allowed, got ' . self::describe($found[0]));
        }
        $bits = '';
        foreach (str_split($digits, 3) as $group) {
            $bits .= self::binary((int) $group, [1 => 4, 2 => 7, 3 => 10][strlen($group)]);
        }

        return new self(Mode::Numeric, strlen($digits), $bits);
    }

    /** @throws \InvalidArgumentException for a character outside 0-9 A-Z space $ % * + - . / : */
    static public function alphanumeric(string $text): self
    {
        if (preg_match('/[^0-9A-Z $%*+\-.\/:]/', $text, $found, PREG_OFFSET_CAPTURE)) {
            throw new \InvalidArgumentException(
                'alphanumeric: only 0-9 A-Z space $ % * + - . / : are allowed, got ' . self::describe($found[0]),
            );
        }
        $bits = '';
        foreach (str_split($text, 2) as $pair) {
            if (strlen($pair) === 2) {
                $bits .= self::binary(45 * strpos(self::ALPHABET, $pair[0]) + strpos(self::ALPHABET, $pair[1]), 11);
            } else {
                $bits .= self::binary(strpos(self::ALPHABET, $pair), 6);
            }
        }

        return new self(Mode::Alphanumeric, strlen($text), $bits);
    }

    /** Any bytes, as they are. */
    static public function bytes(string $data): self
    {
        $bits = vsprintf(str_repeat('%08b', strlen($data)), unpack('C*', $data));

        return new self(Mode::Byte, strlen($data), $bits);
    }

    /** Declares the encoding of the byte segments after it; 26 is UTF-8. @throws \InvalidArgumentException outside 0–999999 */
    static public function eci(int $assignment): self
    {
        $bits = match (true) {
            $assignment < 0 || $assignment > 999999
                => throw new \InvalidArgumentException("eci: the assignment must be 0–999999, got $assignment"),
            $assignment < 1 << 7  => '0' . self::binary($assignment, 7),
            $assignment < 1 << 14 => '10' . self::binary($assignment, 14),
            default               => '110' . self::binary($assignment, 21),
        };

        return new self(Mode::Eci, 0, $bits);
    }

    /**
     * The one segment a text needs: numeric for digits only, alphanumeric for that set only, bytes otherwise.
     * @param bool $eci put a UTF-8 ECI before a byte segment that has bytes above 127
     * @return list<self>
     */
    static public function text(string $text, bool $eci = false): array
    {
        return match (true) {
            (bool) preg_match('/^\d+$/D', $text)                  => [self::numeric($text)],
            (bool) preg_match('/^[0-9A-Z $%*+\-.\/:]+$/D', $text) => [self::alphanumeric($text)],
            $eci && preg_match('/[\x80-\xFF]/', $text)            => [self::eci(self::UTF8), self::bytes($text)],
            default                                               => [self::bytes($text)],
        };
    }

    /** @param array{string, int} $found the first byte refused and its offset */
    static private function describe(array $found): string
    {
        [$byte, $offset] = $found;
        $shown = ord($byte) >= 0x20 && ord($byte) < 0x7F ? "'$byte'" : sprintf('byte 0x%02X', ord($byte));

        return "$shown at offset $offset";
    }

    static private function binary(int $value, int $width): string
    {
        return sprintf("%0{$width}b", $value);
    }
}
