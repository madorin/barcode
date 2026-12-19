<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Qr\{Code, Level, Segment};
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Codes drawn by Png and read back by zbarimg, a reader that shares no code with this library. */
final class ReaderTest extends TestCase
{

    /** @return iterable<string, array{string, Level, bool}> */
    static public function texts(): iterable
    {
        yield 'digits'         => ['0123456789012345678901234567890', Level::M, false];
        yield 'alphanumeric'   => ['HTTPS://EXAMPLE.COM/INV-0001', Level::Q, false];
        yield 'url'            => ['https://example.com/invoice/018f3c2e-7b1a-7c00-8000-000000000001', Level::M, false];
        yield 'romanian'       => ['Factură fiscală nr. 42 — Șase lei, țară, înșiră', Level::H, false];
        yield 'romanian, eci'  => ['Factură fiscală nr. 42 — Șase lei, țară, înșiră', Level::L, true];
        yield 'cyrillic'       => ['Счёт-фактура № 42, Кишинёв', Level::M, false];
        yield 'emoji'          => ['Paid ✓ 🎉', Level::L, false];
        yield 'version 7+'     => [str_repeat('Invoice ', 20), Level::M, false];
        yield 'version 40'     => [str_repeat('https://example.com/a?b=c&', 113), Level::L, false];
    }

    #[DataProvider('texts')]
    public function testZbarReadsWhatWasWritten(string $text, Level $level, bool $eci): void
    {
        $code = Code::encode($text, $level, $eci);

        $this->assertSame("$text\n", $this->read(new Png(size: ($code->width + 8) * 4)->render($code)));
    }

    public function testMixedSegmentsAreReadInOrder(): void
    {
        $code = Code::of([Segment::alphanumeric('INV-'), Segment::numeric('000123'), Segment::bytes(' paid')], Level::Q);

        $this->assertSame("INV-000123 paid\n", $this->read(new Png(size: 400)->render($code)));
    }

    public function testStoredBlocksAreReadToo(): void
    {
        $text = str_repeat('Invoice ', 40);

        $this->assertSame("$text\n", $this->read(new Png(size: 1000, compress: false)->render(Code::encode($text))));
    }

    private function read(string $png): ?string
    {
        if (!is_executable('/usr/bin/zbarimg')) {
            $this->markTestSkipped('zbarimg is not installed');
        }
        $base = tempnam(sys_get_temp_dir(), 'qr');
        $file = "$base.png";
        try {
            file_put_contents($file, $png);
            // shell_exec, not exec, which trims the trailing spaces of the text; stderr has only D-Bus noise.
            $read = shell_exec('/usr/bin/zbarimg --quiet --raw -Sdisable -Sqrcode.enable ' . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
            unlink($base);
        }

        return $read === false ? null : $read;
    }
}
