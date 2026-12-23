<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Pdf417\Code;
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** PDF417 drawn by Png and read back by ZXingReader, which shares no code with this library; zbar does not read it. */
final class Pdf417ReaderTest extends TestCase
{

    /** @return iterable<string, array{0: string, 1?: array<string, int|bool>}> */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(417));
        yield 'url'                         => ['https://example.com/invoice/018f3c2e-7b1a-7c00-8000-000000000001'];
        yield 'utf-8'                       => ['Factură fiscală nr. 42 — Șase lei, Кишинёв, 🎉'];
        yield 'utf-8, eci'                  => ['Factură fiscală nr. 42 — Șase lei, Кишинёв, 🎉', ['eci' => true]];
        yield 'digits, leading zeros'       => [str_repeat('0001234567', 10)];
        yield 'every byte'                  => [implode(array_map(chr(...), range(0, 255)))];
        yield 'text characters'             => [implode(array_map(chr(...), [9, 10, 13, ...range(32, 126)]))];
        yield 'odd punctuation, a byte'     => ["?????\xE9ABCDEF"];
        yield 'odd lower case, a byte'      => ["abcdef\xE9abcdef"];
        yield 'six bytes, then text'        => ["\x80\x81\x82\x83\x84\x85abcdef"];
        yield 'text, digits, bytes, text'   => ["abcdef0001234567890123\x80\x81\x82ABCDEF\xE9?????\x80abcdef"];
        yield 'fixed shape, pads'           => ['PDF417', ['columns' => 9, 'rows' => 20]];
        yield 'one column'                  => ['PDF417', ['columns' => 1]];
        yield 'high rows'                   => ['PDF417', ['rowHeight' => 10]];
        yield 'level 0'                     => ['PDF417', ['level' => 0]];
        yield 'level 8'                     => ['PDF417', ['level' => 8]];
        yield 'random bytes, the most at 5' => [$random->getBytes(1033), ['level' => 5]];
        yield 'digits, the most at 0'       => [str_repeat('1234567890', 271), ['level' => 0]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('data')]
    public function testZxingReadsWhatWasWritten(string $data, array $options = []): void
    {
        $code = Code::encode($data, ...$options);

        $this->assertSame(bin2hex($data), bin2hex($this->read(new Png(size: ($code->width + 4) * 3)->render($code))));
    }

    private function read(string $png): string
    {
        if (!is_executable('/usr/bin/ZXingReader')) {
            $this->markTestSkipped('ZXingReader is not installed');
        }
        $file = tempnam(sys_get_temp_dir(), 'pdf417');
        try {
            file_put_contents($file, $png);

            return (string) shell_exec('/usr/bin/ZXingReader -formats PDF417 -bytes ' . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
        }
    }
}
