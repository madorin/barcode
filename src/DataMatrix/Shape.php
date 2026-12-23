<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

/** The sizes the smallest symbol is looked for in. Backed by the name a config holds. */
enum Shape: string
{

    case Square = 'square';         // 24 sizes, 10 × 10 to 144 × 144
    case Rectangle = 'rectangle';   // 6 sizes, 8 × 18 to 16 × 48
}
