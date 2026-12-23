<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

/** @internal One of the sizes of the standard, a row of Spec::SIZES. */
final readonly class Size
{

    public function __construct(
        /** in modules, the finders included */
        public int $rows,
        public int $columns,
        /** codewords */
        public int $data,
        /** codewords, of all the blocks */
        public int $correction,
        public int $blocks,
        /** regions */
        public int $down,
        public int $across,
    ) {
    }
}
