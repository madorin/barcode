<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code128;

/** @internal The table of the standard, the dimensions and the bars. */
final class Spec
{

    /** What the standard asks, in modules. */
    public const int QUIET_ZONE = 10;

    /** 12.5 mm in modules of 0.25 mm. */
    public const int BAR_HEIGHT = 50;

    /** 31.75 mm in modules of 0.495 mm, rounded up. */
    public const int GS1_BAR_HEIGHT = 65;

    /** A limit of ours, for print: the standard has none. */
    public const int MAX_LENGTH = 80;

    /** The limit of GS1, the separators included. */
    public const int GS1_MAX_LENGTH = 48;

    private const int MIN_BAR_HEIGHT = 10;

    private const int MAX_BAR_HEIGHT = 200;

    /** By the value of the character: the widths of its bars and spaces in turn; the last one is the stop. */
    private const array WIDTHS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213', '221312', '231212',
        '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131',
        '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321', '232121', '111323', '131123', '131321',
        '112313', '132113', '132311', '211313', '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121',
        '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114',
        '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111', '111242', '121142', '121241', '114212',
        '124112', '124211', '411212', '421112', '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113',
        '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    private const int STOP = 106;

    /** @throws \InvalidArgumentException for an option out of range */
    static public function check(?int $barHeight): void
    {
        if ($barHeight !== null && ($barHeight < self::MIN_BAR_HEIGHT || $barHeight > self::MAX_BAR_HEIGHT)) {
            throw new \InvalidArgumentException(
                'barHeight must be ' . self::MIN_BAR_HEIGHT . '–' . self::MAX_BAR_HEIGHT . " or null, got $barHeight",
            );
        }
    }

    /**
     * @param non-empty-list<int> $values the start and the characters after it, without the check character and the stop
     * @return string a row of modules, '1' a dark one
     */
    static public function bars(array $values): string
    {
        $sum = $values[0];
        foreach ($values as $i => $value) {
            $sum += $i * $value;
        }
        $bars = '';
        foreach ([...$values, $sum % 103, self::STOP] as $value) {
            foreach (str_split(self::WIDTHS[$value]) as $i => $width) {
                $bars .= str_repeat($i % 2 === 0 ? '1' : '0', (int) $width);
            }
        }

        return $bars;
    }
}
