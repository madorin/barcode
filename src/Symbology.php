<?php

declare(strict_types=1);

namespace Madorin\Barcode;

/**
 * A kind of barcode with its options, in the constructor; the same object encodes any number of texts.
 * $renderer->render($symbology->encode($data)) draws any symbology in any format.
 * Implemented by this library; it may gain members in a minor version.
 */
interface Symbology
{

    /**
     * @throws \LengthException when the data does not fit the largest symbol allowed
     * @throws \InvalidArgumentException for data the symbology cannot hold, or options out of range
     */
    public function encode(string $data): Symbol;
}
