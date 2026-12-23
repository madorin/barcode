<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code39;

/** @internal The table of the standard, the check character, the dimensions and the bars. */
final class Spec
{

    /** What the standard asks, in modules. */
    public const int QUIET_ZONE = 10;

    /** 12.7 mm in modules of 0.254 mm. */
    public const int BAR_HEIGHT = 50;

    /** A limit of ours, for print. */
    public const int MAX_LENGTH = 80;

    private const int MIN_BAR_HEIGHT = 10;

    private const int MAX_BAR_HEIGHT = 200;

    /** In the order of their values, for the check character. */
    private const string CHARACTERS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ-. $/+%';

    /** Rows of ten: a column has the same wide bars, a row the same wide space. The last is the start and the stop. */
    private const string GRID = '1234567890ABCDEFGHIJKLMNOPQRSTUVWXYZ-. *';

    /** By the column of the grid, 1 a wide bar. */
    private const array BARS = ['10001', '01001', '11000', '00101', '10100', '01100', '00011', '10010', '01010', '00110'];

    /** By the row of the grid, 1 a wide space. */
    private const array SPACES = ['0100', '0010', '0001', '1000'];

    /** The spaces of the four that have no wide bar. */
    private const array SIGNS = ['$' => '1110', '/' => '1101', '+' => '1011', '%' => '0111'];

    /** @throws \InvalidArgumentException for an option out of range */
    static public function check(?int $barHeight): void
    {
        if ($barHeight !== null && ($barHeight < self::MIN_BAR_HEIGHT || $barHeight > self::MAX_BAR_HEIGHT)) {
            throw new \InvalidArgumentException(
                'barHeight must be ' . self::MIN_BAR_HEIGHT . '–' . self::MAX_BAR_HEIGHT . " or null, got $barHeight",
            );
        }
    }

    /** @param string $data only of the 43 characters */
    static public function checkCharacter(string $data): string
    {
        $sum = 0;
        foreach (str_split($data) as $character) {
            $sum += strpos(self::CHARACTERS, $character);
        }

        return self::CHARACTERS[$sum % strlen(self::CHARACTERS)];
    }

    /**
     * @param string $data only of the 43 characters, without the start and the stop
     * @return string a row of modules, '1' a dark one
     */
    static public function bars(string $data): string
    {
        return implode('0', array_map(self::character(...), str_split("*$data*")));
    }

    static private function character(string $character): string
    {
        $at = (int) strpos(self::GRID, $character);
        [$bars, $spaces] = isset(self::SIGNS[$character])
            ? ['00000', self::SIGNS[$character]]
            : [self::BARS[$at % 10], self::SPACES[intdiv($at, 10)]];
        $drawn = '';
        for ($i = 0; $i < 5; $i++) {
            $drawn .= $bars[$i] === '1' ? '111' : '1';
            if ($i < 4) {
                $drawn .= $spaces[$i] === '1' ? '000' : '0';
            }
        }

        return $drawn;
    }
}
