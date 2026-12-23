<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Aztec\{Code, Spec};
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Aztec Code drawn by Png and read back by ZXingReader, which shares no code with this library; zbar does not read it. */
final class AztecReaderTest extends TestCase
{

    /** @return iterable<string, array{0: string, 1?: array<string, mixed>}> */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(24778));
        yield 'url'                     => ['https://example.com/invoice/018f3c2e-7b1a-7c00-8000-000000000001'];
        yield 'utf-8'                   => ['Factură fiscală nr. 42 — Șase lei, Кишинёв, 🎉'];
        yield 'utf-8, eci'              => ['Factură fiscală nr. 42 — Șase lei, Кишинёв, 🎉', ['eci' => true]];
        yield 'every byte'              => [implode(array_map(chr(...), range(0, 255)))];
        yield 'pairs'                   => ["One. Two, three: four\r\nfive. , : \r\n"];
        yield 'pairs, the most'         => [str_repeat('. ', 3065)];
        yield 'random bytes'            => [$random->getBytes(1900)];
        yield 'two runs of bytes'       => [str_repeat("\xE9\x80", 1180), ['level' => 5]];
        yield 'digits, the most'        => [str_repeat('1234567890', 383)];
        yield 'one character'           => ['7'];
        yield 'one character, level 95' => ['7', ['level' => 95]];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('data')]
    public function testZxingReadsWhatWasWritten(string $data, array $options = []): void
    {
        $this->assertRead($data, Code::encode($data, ...$options));
    }

    public function testEverySizeIsRead(): void
    {
        foreach (Spec::sizes(null, null) as $size) {
            $digits = intdiv($size->data(23) * $size->bits, 4) - 4;
            foreach (['AZTEC', substr(str_repeat('0123456789', 383), 0, $digits)] as $data) {
                $code = Code::encode($data, compact: $size->compact, layers: $size->layers);
                $this->assertRead($data, $code);
                $this->assertRead($data, $code, margin: 2);
            }
        }
    }

    public function testEveryEndOfDataIsRead(): void
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(24778));
        $sets = ['0123456789', 'ABCDEFGHI ', 'abcdefghi ', "@\\^_`|~\x01\x1B", '!#$%&()+-./:;', "\xE9\xC8\x99\x80"];
        for ($length = 1; $length <= 60; $length++) {
            $data = '';
            while (strlen($data) < $length) {
                $data .= $random->getBytesFromString($sets[$random->getInt(0, 5)], $random->getInt(1, 14));
            }
            $data = substr($data, 0, $length);
            $this->assertRead($data, Code::encode($data));
        }
    }

    private function assertRead(string $data, Code $code, ?int $margin = null): void
    {
        if (!is_executable('/usr/bin/ZXingReader')) {
            $this->markTestSkipped('ZXingReader is not installed');
        }
        $file = tempnam(sys_get_temp_dir(), 'aztec');
        try {
            file_put_contents($file, new Png(size: ($code->width + 2 * (int) $margin) * 3, margin: $margin)->render($code));
            $read = (string) shell_exec('/usr/bin/ZXingReader -formats Aztec -bytes ' . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
        }

        $this->assertSame(bin2hex($data), bin2hex($read), ($code->compact ? 'compact' : 'full') . ", $code->layers layers");
    }
}
