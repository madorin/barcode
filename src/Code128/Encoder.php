<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code128;

use Madorin\Barcode\Symbology;

/** Code 128, GS1-128 included, as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    /** @throws \InvalidArgumentException for an option out of range */
    public function __construct(
        public bool $gs1 = false,
        public ?int $barHeight = null,
        public bool $text = true,
    ) {
        Spec::check($barHeight);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->gs1, $this->barHeight, $this->text);
    }
}
