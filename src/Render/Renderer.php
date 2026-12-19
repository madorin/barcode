<?php

declare(strict_types=1);

namespace Madorin\Barcode\Render;

use Madorin\Barcode\Symbol;

/**
 * A value object: the options in the constructor, the same object draws any number of symbols.
 * Implemented by this library; it may gain members in a minor version.
 */
interface Renderer
{

    /** The media type of what render() returns. */
    public function mediaType(): string;

    public function render(Symbol $symbol): string;
}
