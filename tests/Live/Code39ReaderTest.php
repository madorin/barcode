<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Code39\Code;
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Code 39 drawn by Png and read back by ZXingReader and by zbarimg, which share no code with this library. */
final class Code39ReaderTest extends TestCase
{

    /** Not $ / + %: ZXingReader takes them and the letter after them for a character of Full ASCII. */
    private const string CHARACTERS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ-. ';

    /** @return iterable<string, array{0: string, 1: int, 2?: array<string, int|bool>}> the data, the pixels a module */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(16388));
        foreach ([2, 5, 10, 20, 40] as $length) {
            $data = $random->getBytesFromString(self::CHARACTERS, $length);
            foreach ([1, 2, 3] as $scale) {
                yield "$length at $scale"                         => [$data, $scale];
                yield "$length at $scale, without text"           => [$data, $scale, ['text' => false]];
                yield "$length at $scale, with a check character" => [$data, $scale, ['addCheckCharacter' => true]];
            }
        }
        yield 'the longest' => [$random->getBytesFromString(self::CHARACTERS, 80), 1];
        yield 'low bars'    => ['INV-0001', 2, ['barHeight' => 10]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('data')]
    public function testBothReadersReadWhatWasWritten(string $data, int $scale, array $options = []): void
    {
        $code = Code::encode($data, ...$options);
        // Not a multiple of the width, as the size is rarely one.
        $png = new Png(size: ($code->width + 2 * $code->quietZone) * $scale + 5)->render($code);

        $this->assertSame($code->text, $this->read('/usr/bin/ZXingReader -bytes -formats Code39', $png));
        $this->assertSame($code->text, $this->read('/usr/bin/zbarimg --quiet --raw --oneshot -Sdisable -Scode39.enable', $png));
    }

    private function read(string $command, string $png): string
    {
        $reader = strtok($command, ' ');
        if (!is_executable($reader)) {
            $this->markTestSkipped("$reader is not installed");
        }
        $file = tempnam(sys_get_temp_dir(), 'code39');
        try {
            file_put_contents($file, $png);

            return (string) shell_exec("$command " . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
        }
    }
}
