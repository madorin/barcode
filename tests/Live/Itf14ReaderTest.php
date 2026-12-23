<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Itf\Code;
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** ITF-14 drawn by Png and read back by ZXingReader and by zbarimg, which share no code with this library. */
final class Itf14ReaderTest extends TestCase
{

    /** @return iterable<string, array{0: string, 1: int, 2?: array<string, int|bool>}> the digits, the pixels a module */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(16390));
        for ($first = 0; $first < 10; $first++) {
            $digits = $first . $random->getBytesFromString('0123456789', 12);
            foreach ([1, 2, 3] as $scale) {
                yield "$first at $scale"                      => [$digits, $scale];
                yield "$first at $scale, without text"        => [$digits, $scale, ['text' => false]];
                yield "$first at $scale, without bearer bars" => [$digits, $scale, ['bearerBars' => false]];
                yield "$first at $scale, only the bars"       => [$digits, $scale, ['bearerBars' => false, 'text' => false]];
            }
        }
        yield 'low bars' => ['1540014128876', 1, ['barHeight' => 20]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('data')]
    public function testBothReadersReadWhatWasWritten(string $digits, int $scale, array $options = []): void
    {
        $code = Code::encode($digits, true, ...$options);
        // Not a multiple of the width, as the size is rarely one.
        $png = new Png(size: ($code->width + 2 * $code->quietZone) * $scale + 5)->render($code);

        $this->assertSame($code->digits, $this->read('/usr/bin/ZXingReader -bytes -formats ITF', $png));
        $this->assertSame("$code->digits\n", $this->read('/usr/bin/zbarimg --quiet --raw -Sdisable -Si25.enable', $png));
    }

    private function read(string $command, string $png): string
    {
        $reader = strtok($command, ' ');
        if (!is_executable($reader)) {
            $this->markTestSkipped("$reader is not installed");
        }
        $file = tempnam(sys_get_temp_dir(), 'itf14');
        try {
            file_put_contents($file, $png);

            return (string) shell_exec("$command " . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
        }
    }
}
