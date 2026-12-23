<?php

declare(strict_types=1);

namespace Test\Code39;

use Madorin\Barcode\Code39\Spec;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpecTest extends TestCase
{

    /** @return iterable<string, array{string, string}> */
    static public function texts(): iterable
    {
        yield 'the example of MIL-STD-1189B' => ['12345/ABCDE', 'T'];
        yield 'one that is a space'          => ['Z3', ' '];
        yield 'a sum of 43'                  => ['%1', '0'];
    }

    #[DataProvider('texts')]
    public function testTheCheckCharacter(string $data, string $expected): void
    {
        $this->assertSame($expected, Spec::checkCharacter($data));
    }
}
