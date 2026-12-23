<?php

declare(strict_types=1);

namespace Test\DataMatrix;

use Madorin\Barcode\DataMatrix\{Placement, Spec};
use PHPUnit\Framework\TestCase;

final class PlacementTest extends TestCase
{

    public function testEveryBitIsShownOnceInEverySize(): void
    {
        foreach (array_merge(...array_values(Spec::SIZES)) as [$rows, $columns, $data, $correction, , $down, $across]) {
            $map = Placement::map($rows - 2 * $down, $columns - 2 * $across);
            $this->assertCount($rows - 2 * $down, $map);

            $shown = array_merge(...$map);
            sort($shown);
            $bits = 8 * ($data + $correction);
            $corner = count($shown) > $bits ? [$bits, $bits, $bits + 1, $bits + 1] : [];
            $this->assertSame([...range(0, $bits - 1), ...$corner], $shown, "$rows × $columns");
        }
    }
}
