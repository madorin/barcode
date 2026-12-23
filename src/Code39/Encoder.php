<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code39;

use Madorin\Barcode\Symbology;

/** Code 39 as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    /** @throws \InvalidArgumentException for an option out of range */
    public function __construct(
        public bool $addCheckCharacter = false,
        public ?int $barHeight = null,
        public bool $text = true,
    ) {
        Spec::check($barHeight);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->addCheckCharacter, $this->barHeight, $this->text);
    }
}
