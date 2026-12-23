<?php

declare(strict_types=1);

namespace Madorin\Barcode\Pdf417;

use Madorin\Barcode\Symbology;

/** PDF417 as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    /** @throws \InvalidArgumentException for an option out of range */
    public function __construct(
        public ?int $level = null,
        public bool $eci = false,
        public ?int $columns = null,
        public ?int $rows = null,
        public int $rowHeight = 3,
    ) {
        Spec::check($level, $columns, $rows, $rowHeight);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->level, $this->eci, $this->columns, $this->rows, $this->rowHeight);
    }
}
