<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code128;

/** @internal The data of a GS1-128: its fields told apart as a receiving system does it, by the first digits of each. */
final class ElementString
{

    /** By the first two digits: the digits of the identifier; GS1 General Specifications, table 7-5. */
    private const array IDENTIFIERS = [
        '00' => 2, '01' => 2, '02' => 2, '03' => 2, '10' => 2, '11' => 2, '12' => 2, '13' => 2, '15' => 2, '16' => 2, '17' => 2,
        '20' => 2, '21' => 2, '22' => 2, '23' => 3, '24' => 3, '25' => 3, '30' => 2, '31' => 4, '32' => 4, '33' => 4, '34' => 4,
        '35' => 4, '36' => 4, '37' => 2, '39' => 4, '40' => 3, '41' => 3, '42' => 3, '43' => 4, '70' => 4, '71' => 3, '72' => 4,
        '80' => 4, '81' => 4, '82' => 4, '90' => 2, '91' => 2, '92' => 2, '93' => 2, '94' => 2, '95' => 2, '96' => 2, '97' => 2,
        '98' => 2, '99' => 2,
    ];

    /** By the same: the digits of a field that ends by itself, its identifier included; table 7-6, which GS1 will not change. */
    private const array PREDEFINED = [
        '00' => 20, '01' => 16, '02' => 16, '03' => 16, '11' => 8, '12' => 8, '13' => 8, '15' => 8, '16' => 8, '17' => 8, '20' => 4,
        '31' => 10, '32' => 10, '33' => 10, '34' => 10, '35' => 10, '36' => 10, '41' => 16,
    ];

    /** All but those of tables 7-20 and 7-21 and the separator. */
    private const string FORBIDDEN = '/[^!"#%&\'()*+,.\/0-9:;<=>?A-Z_a-z\x1D-]/';

    /**
     * @return string the text to show: the identifiers in parentheses, without the separators
     * @throws \InvalidArgumentException when the fields cannot be told apart
     */
    static public function text(string $data): string
    {
        if (preg_match(self::FORBIDDEN, $data, $found) === 1) {
            throw new \InvalidArgumentException(sprintf('GS1 data cannot have the byte 0x%02X', ord($found[0])));
        }
        $text = '';
        foreach (explode("\x1D", $data) as $part) {
            if ($part === '') {
                throw new \InvalidArgumentException('an empty GS1 field: "\x1D" goes only between two fields');
            }
            while ($part !== '') {
                [$identifier, $field] = self::first($part);
                $text .= "($identifier)$field";
                $part = substr($part, strlen($identifier . $field));
            }
        }

        return $text;
    }

    /**
     * @param string $part one or more fields, all but the last of a predefined length
     * @return array{string, string} the identifier and the data of the first one
     */
    static private function first(string $part): array
    {
        $first = substr($part, 0, 2);
        $digits = self::IDENTIFIERS[$first] ?? throw new \InvalidArgumentException(
            "no GS1 application identifier begins with '$first', at '$part'"
            . ($first[0] === '(' ? '; give the data without parentheses' : ''),
        );
        $length = self::PREDEFINED[$first] ?? strlen($part);
        $identifier = substr($part, 0, $digits);
        $field = substr($part, $digits, $length - $digits);
        if (strspn($identifier, '0123456789') !== $digits || $field === '') {
            throw new \InvalidArgumentException("the GS1 field '$part' has no data or a wrong identifier");
        }
        if (isset(self::PREDEFINED[$first]) && strspn($field, '0123456789') !== $length - $digits) {
            throw new \InvalidArgumentException("the GS1 field $identifier takes " . $length - $digits . " digits, got '$field'");
        }

        return [$identifier, $field];
    }
}
