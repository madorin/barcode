<?php

declare(strict_types=1);

namespace Test\Render;

use Madorin\Barcode\{Label, Symbol};

/** A symbol wider than tall, with a quiet zone of its own, as a linear code would be. */
final readonly class Strip implements Symbol
{

    public int $width;

    public int $height;

    public int $quietZone;

    /**
     * @param list<string> $rows
     * @param list<Label> $labels
     */
    public function __construct(
        public array $rows = ['1011001110001', '1011001110001', '1111111111111'],
        public array $labels = [],
    ) {
        $this->width = strlen($rows[0]);
        $this->height = count($rows);
        $this->quietZone = 3;
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
