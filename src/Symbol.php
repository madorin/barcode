<?php

declare(strict_types=1);

namespace Madorin\Barcode;

/**
 * An encoded barcode: a grid of dark and light modules, without the quiet zone; what every renderer draws.
 * Implemented by this library's symbologies; it may gain members in a minor version, as new symbologies need them.
 */
interface Symbol
{

    /** in modules */
    public int $width { get; }

    /** in modules */
    public int $height { get; }

    /** What the standard of the symbology asks, in modules; a renderer's margin overrides it. */
    public int $quietZone { get; }

    /** @var list<string> a string a row, $width characters, '1' a dark module */
    public array $rows { get; }

    /** @var list<Label> the text to draw with the modules, which are not in $rows; empty for a 2D code */
    public array $labels { get; }

    /** False outside the symbol, so a reader of the grid may ask for the quiet zone too. */
    public function dark(int $x, int $y): bool;
}
