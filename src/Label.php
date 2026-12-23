<?php

declare(strict_types=1);

namespace Madorin\Barcode;

/**
 * A line of text that goes with a symbol, in modules from its top left corner. $x may be negative, in the quiet zone;
 * the lines stay within the height of the symbol. Only visible ASCII; a letter with a tail goes below its label, by at
 * most a quarter of the height.
 */
final readonly class Label
{

    /** The characters share the width equally and stand on the bottom of the label. */
    public function __construct(
        public string $text,
        public int $x,
        public int $y,
        public int $width,
        public int $height,
    ) {
    }
}
