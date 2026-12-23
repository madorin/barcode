<?php

declare(strict_types=1);

namespace Test\Live;

use Madorin\Barcode\Code128\Code;
use Madorin\Barcode\Render\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Code 128 and GS1-128 drawn by Png and read back by ZXingReader and by zbarimg, which share no code with this library. */
final class Code128ReaderTest extends TestCase
{

    /** @return iterable<string, array{0: string, 1: int, 2?: array<string, int|bool>}> the data, the pixels a module */
    static public function data(): iterable
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(15417));
        $ascii = implode(array_map(chr(...), range(1, 127)));
        $kinds = [
            'digits'            => '0123456789',
            'capitals, digits'  => 'ABCDEFGH0123456789-',
            'letters, digits'   => 'abcdefXYZ0123456789 ',
            'visible ASCII'     => substr($ascii, 31, 95),
            'every character'   => $ascii,
        ];
        foreach ($kinds as $kind => $characters) {
            foreach ([1, 7, 20, 40] as $length) {
                $data = $random->getBytesFromString($characters, $length);
                foreach ([2, 3, 4] as $scale) {
                    yield "$kind, $length at $scale"               => [$data, $scale];
                    yield "$kind, $length at $scale, without text" => [$data, $scale, ['text' => false]];
                }
            }
        }
        foreach (['00340123450000000018', "01095011015300031726063010AB-123\x1D21456", "10a/B_%\x1D37120\x1D8005012345"] as $data) {
            foreach ([2, 3, 4] as $scale) {
                yield "GS1 $data at $scale"               => [$data, $scale, ['gs1' => true]];
                yield "GS1 $data at $scale, without text" => [$data, $scale, ['gs1' => true, 'text' => false]];
            }
        }
        yield 'the longest' => [$random->getBytesFromString($ascii, 80), 2];
        yield 'low bars'    => ['INV-0001', 2, ['barHeight' => 10]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('data')]
    public function testBothReadersReadWhatWasWritten(string $data, int $scale, array $options = []): void
    {
        $code = Code::encode($data, ...$options);
        // Not a multiple of the width, as the size is rarely one.
        $png = new Png(size: ($code->width + 2 * $code->quietZone) * $scale + 5)->render($code);

        $this->assertSame(bin2hex($data), bin2hex($this->read('/usr/bin/ZXingReader -bytes -formats Code128', $png)));
        $this->assertSame(bin2hex($data), bin2hex($this->read('/usr/bin/zbarimg --quiet --raw --oneshot -Sdisable -Scode128.enable', $png)));
    }

    public function testGs1IsReportedAsSuch(): void
    {
        $code = Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true);
        $report = $this->read('/usr/bin/ZXingReader -formats Code128', new Png(size: ($code->width + 20) * 3)->render($code));

        $this->assertStringContainsString(']C1', $report);
        $this->assertStringContainsString($code->text, $report);
    }

    private function read(string $command, string $png): string
    {
        $reader = strtok($command, ' ');
        if (!is_executable($reader)) {
            $this->markTestSkipped("$reader is not installed");
        }
        $file = tempnam(sys_get_temp_dir(), 'code128');
        try {
            file_put_contents($file, $png);

            return (string) shell_exec("$command " . escapeshellarg($file) . ' 2>/dev/null');
        } finally {
            unlink($file);
        }
    }
}
