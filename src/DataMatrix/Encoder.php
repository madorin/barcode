<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

use Madorin\Barcode\Symbology;

/** Data Matrix as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    public Shape $shape;

    /**
     * @param Shape|string $shape a Shape, or its name in any case, as a config holds it
     * @throws \InvalidArgumentException for a shape or a size not known, or both $gs1 and $eci
     */
    public function __construct(
        Shape|string $shape = Shape::Square,
        public ?int $rows = null,
        public ?int $columns = null,
        public bool $gs1 = false,
        public bool $eci = false,
    ) {
        $this->shape = $shape instanceof Shape ? $shape : Shape::tryFrom(strtolower($shape))
            ?? throw new \InvalidArgumentException("shape must be square or rectangle, got '$shape'");
        Spec::check($rows, $columns, $gs1, $eci);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->shape, $this->rows, $this->columns, $this->gs1, $this->eci);
    }
}
