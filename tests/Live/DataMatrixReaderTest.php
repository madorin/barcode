<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\DataMatrix\{Code, Shape, Spec};
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Data Matrix drawn by Png and read back by ZXingReader, which shares no code with this library; zbar does not read it. */
final class DataMatrixReaderTest extends TestCase
{

    /** @return iterable<string, array{0: string, 1?: array<string, mixed>}> */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(16022));
        yield 'url'                       => ['https://example.com/invoice/018f3c2e-7b1a-7c00-8000-000000000001'];
        yield 'utf-8'                     => ['Factură fiscală nr. 42 — Șase lei, Кишинёв, 🎉'];
        yield 'utf-8, eci'                => ['Factură fiscală nr. 42 — Șase lei, Кишинёв, 🎉', ['eci' => true]];
        yield 'every byte'                => [implode(array_map(chr(...), range(0, 255)))];
        yield 'random bytes, the most'    => [$random->getBytes(1555)];
        yield 'bytes to the end'          => [str_repeat("\xE9", 278)];
        yield 'one character'             => ['7'];
        yield 'rectangle'                 => ['INV-0001 paid', ['shape' => Shape::Rectangle]];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('data')]
    public function testZxingReadsWhatWasWritten(string $data, array $options = []): void
    {
        $this->assertRead($data, Code::encode($data, ...$options));
    }

    public function testEverySizeIsRead(): void
    {
        foreach (array_merge(...array_values(Spec::SIZES)) as [$rows, $columns, $codewords]) {
            foreach (['PAD', str_repeat('0123456789', 312)] as $text) {
                $data = substr($text, 0, 2 * $codewords);
                $this->assertRead($data, Code::encode($data, rows: $rows, columns: $columns));
            }
        }
    }

    public function testEveryEndOfDataIsRead(): void
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(16022));
        $sets = ['0123456789', 'ABCDEFGHI 123', 'abcdefghi 123', "\r*>ABC123", '#$%&()+,-./:;', "\xE9\xC8\x99\x80"];
        for ($length = 1; $length <= 60; $length++) {
            $data = '';
            while (strlen($data) < $length) {
                $data .= $random->getBytesFromString($sets[$random->getInt(0, 5)], $random->getInt(1, 14));
            }
            $data = substr($data, 0, $length);
            $this->assertRead($data, Code::encode($data));
        }
    }

    public function testGs1IsReportedAsSuch(): void
    {
        $data = "01095011015300031726063010AB-123\x1D21456";
        $code = Code::encode($data, gs1: true);

        $this->assertRead($data, $code);
        $this->assertStringContainsString(']d2', $this->read($code, ''));
    }

    private function assertRead(string $data, Code $code): void
    {
        $this->assertSame(bin2hex($data), bin2hex($this->read($code, '-bytes')), "$code->height × $code->width");
    }

    private function read(Code $code, string $option): string
    {
        if (!is_executable('/usr/bin/ZXingReader')) {
            $this->markTestSkipped('ZXingReader is not installed');
        }
        $file = tempnam(sys_get_temp_dir(), 'datamatrix');
        try {
            file_put_contents($file, new Png(size: ($code->width + 2) * 3)->render($code));

            return (string) shell_exec(
                "/usr/bin/ZXingReader -formats DataMatrix $option " . escapeshellarg($file) . ' 2>/dev/null',
            );
        } finally {
            unlink($file);
        }
    }
}
