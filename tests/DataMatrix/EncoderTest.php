<?php

declare(strict_types=1);

namespace Test\DataMatrix;

use Madorin\Barcode\Barcode;
use Madorin\Barcode\DataMatrix\{Code, Encoder, Shape};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    /** @return iterable<string, array{array<string, mixed>}> */
    static public function options(): iterable
    {
        yield 'none'             => [[]];
        yield 'shape and eci'    => [['shape' => Shape::Rectangle, 'eci' => true]];
        yield 'the size and gs1' => [['rows' => 16, 'columns' => 48, 'gs1' => true]];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('options')]
    public function testEveryOptionReachesTheCode(array $options): void
    {
        $this->assertEquals(Code::encode('Șase', ...$options), new Encoder(...$options)->encode('Șase'));
        $this->assertEquals(new Encoder(...$options), Barcode::symbology('datamatrix', ...$options));
    }

    public function testTheShapeMayBeGivenByName(): void
    {
        $this->assertSame(Shape::Rectangle, new Encoder('Rectangle')->shape);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    static public function refusals(): iterable
    {
        yield 'shape' => [['shape' => 'round'], "shape must be square or rectangle, got 'round'"];
        yield 'size'  => [['rows' => 11, 'columns' => 11], 'got 11 × 11'];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('refusals')]
    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(array $options, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        new Encoder(...$options);
    }
}
