<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Ean\Code;
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** EAN-13 and EAN-8 drawn by Png and read back by ZXingReader and by zbarimg, which share no code with this library. */
final class EanReaderTest extends TestCase
{

    /** @return iterable<string, array{0: string, 1: int, 2?: array<string, int|bool>}> the digits, the pixels a module */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(15420));
        for ($first = 0; $first < 10; $first++) {
            foreach ([11 => 'EAN-13', 6 => 'EAN-8'] as $count => $format) {
                $digits = $first . $random->getBytesFromString('0123456789', $count);
                foreach ([2, 3, 4] as $scale) {
                    yield "$format of $first at $scale"               => [$digits, $scale];
                    yield "$format of $first at $scale, without text" => [$digits, $scale, ['text' => false]];
                }
            }
        }
        foreach ([true, false] as $text) {
            yield 'EAN-13, low bars' . ($text ? '' : ', without text') => ['400638133393', 2, ['barHeight' => 10, 'text' => $text]];
            yield 'EAN-8, low bars' . ($text ? '' : ', without text')  => ['9638507', 2, ['barHeight' => 10, 'text' => $text]];
        }
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('data')]
    public function testBothReadersReadWhatWasWritten(string $digits, int $scale, array $options = []): void
    {
        $code = Code::encode($digits, true, ...$options);
        // Not a multiple of the width, as the size is rarely one.
        $png = new Png(size: ($code->width + 2 * $code->quietZone) * $scale + 5)->render($code);
        $ean13 = strlen($code->digits) === 13;

        $this->assertSame($code->digits, $this->read('/usr/bin/ZXingReader -bytes -formats ' . ($ean13 ? 'EAN-13' : 'EAN-8'), $png));
        $this->assertSame("$code->digits\n", $this->read('/usr/bin/zbarimg --quiet --raw -Sdisable -S' . ($ean13 ? 'ean13' : 'ean8') . '.enable', $png));
    }

    private function read(string $command, string $png): string
    {
        $reader = strtok($command, ' ');
        if (!is_executable($reader)) {
            $this->markTestSkipped("$reader is not installed");
        }
        $file = tempnam(sys_get_temp_dir(), 'ean');
        try {
            file_put_contents($file, $png);

            return (string) shell_exec("$command " . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
        }
    }
}
