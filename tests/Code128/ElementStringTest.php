<?php

declare(strict_types=1);

namespace Test\Code128;

use Madorin\Barcode\Code128\ElementString;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ElementStringTest extends TestCase
{

    /** @return iterable<string, array{string, string}> */
    static public function texts(): iterable
    {
        yield 'one field'                             => ['00340123450000000018', '(00)340123450000000018'];
        yield 'fixed, then variable, then the last'   => ["01095011015300031726063010AB-123\x1D21456", '(01)09501101530003(17)260630(10)AB-123(21)456'];
        yield 'a separator that is not needed'        => ["0109501101530003\x1D10AB", '(01)09501101530003(10)AB'];
        yield 'identifiers of three and four digits'  => ["3103001250240X1\x1D800512", '(3103)001250(240)X1(8005)12'];
        yield 'three digits and a fixed length'       => ['410950110153000739221999', '(410)9501101530007(3922)1999'];
        yield 'a number sign'                         => ['8010AB#1', '(8010)AB#1'];
        yield 'parentheses in a field'                => ['10A(21)B', '(10)A(21)B'];
        yield 'a separator missing, which shows only' => ['10AB-12321456', '(10)AB-12321456'];
    }

    #[DataProvider('texts')]
    public function testTheIdentifiersAreShownInParentheses(string $data, string $text): void
    {
        $this->assertSame($text, ElementString::text($data));
    }

    /** @return iterable<string, array{string, string}> */
    static public function refusals(): iterable
    {
        yield 'parentheses'            => ['(01)09501101530003', "no GS1 application identifier begins with '(0', at '(01)09501101530003'; give the data without parentheses"];
        yield 'an unknown identifier'  => ['010950110153000304', "no GS1 application identifier begins with '04', at '04'"];
        yield 'a field cut short'      => ['01095011015300', "the GS1 field 01 takes 14 digits, got '095011015300'"];
        yield 'a letter for a digit'   => ['17260X30', "the GS1 field 17 takes 6 digits, got '260X30'"];
        yield 'a space'                => ['10A B', 'GS1 data cannot have the byte 0x20'];
        yield 'a separator at the end' => ["10AB\x1D", 'an empty GS1 field: "\x1D" goes only between two fields'];
        yield 'two separators'         => ["10AB\x1D\x1D21C", 'an empty GS1 field'];
        yield 'no data in a field'     => ["10\x1D21C", "the GS1 field '10' has no data or a wrong identifier"];
        yield 'an identifier cut'      => ['31A3001250', "the GS1 field '31A3001250' has no data or a wrong identifier"];
        yield 'one digit left'         => ['01095011015300031', "no GS1 application identifier begins with '1', at '1'"];
    }

    #[DataProvider('refusals')]
    public function testFieldsThatCannotBeToldApartAreRefused(string $data, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        ElementString::text($data);
    }
}
