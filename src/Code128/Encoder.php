<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code128;

use Madorin\Barcode\Symbology;

/** Code 128 as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    /** @throws \InvalidArgumentException for an option out of range */
    public function __construct(
        public ?int $barHeight = null,
        public bool $text = true,
    ) {
        Spec::check($barHeight);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->barHeight, $this->text);
    }
}
