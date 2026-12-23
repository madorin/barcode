<?php

declare(strict_types=1);

namespace Madorin\Barcode\Itf;

use Madorin\Barcode\Symbology;

/** ITF-14 as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    /** @throws \InvalidArgumentException for an option out of range */
    public function __construct(
        public bool $addCheckDigit = false,
        public ?int $barHeight = null,
        public bool $bearerBars = true,
        public bool $text = true,
    ) {
        Spec::check($barHeight);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->addCheckDigit, $this->barHeight, $this->bearerBars, $this->text);
    }
}
