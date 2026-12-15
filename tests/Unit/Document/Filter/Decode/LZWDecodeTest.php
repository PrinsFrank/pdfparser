<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Filter\Decode;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\FilterNameValue;
use PrinsFrank\PdfParser\Document\Filter\Decode\LZWDecode;
use PrinsFrank\PdfParser\Document\Filter\Decode\LZWFlatePredictorValue;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

#[CoversClass(LZWDecode::class)]
#[CoversClass(FilterNameValue::class)]
class LZWDecodeTest extends TestCase {
    /** Example from Section 7.4.4.2: codes 256 45 258 258 65 259 66 257 */
    private const SPEC_EXAMPLE_ENCODED = "\x80\x0B\x60\x50\x22\x0C\x0C\x85\x01";
    private const SPEC_EXAMPLE_DECODED = '-----A---B';

    public function testDecodeBinarySpecExample(): void {
        static::assertSame(
            self::SPEC_EXAMPLE_DECODED,
            LZWDecode::decodeBinary(self::SPEC_EXAMPLE_ENCODED),
        );
    }

    public function testFilterNameValueDecodesLZWContent(): void {
        static::assertSame(
            self::SPEC_EXAMPLE_DECODED,
            FilterNameValue::LZW_DECODE->decodeBinary(self::SPEC_EXAMPLE_ENCODED, null),
        );
    }

    public function testDecodeBinaryEmptyStream(): void {
        static::assertSame('', LZWDecode::decodeBinary(self::encode('')));
    }

    public function testDecodeBinaryWithoutEndOfDataMarker(): void {
        static::assertSame(
            self::SPEC_EXAMPLE_DECODED,
            LZWDecode::decodeBinary(self::encode(self::SPEC_EXAMPLE_DECODED, withEndOfData: false)),
        );
    }

    /**
     * Long enough to grow the code length from 9 up to 12 bits and to fill the table,
     * which makes the encoder emit a clear table code.
     */
    #[DataProvider('earlyChangeValues')]
    public function testDecodeBinaryRoundTrip(int $earlyChange): void {
        $data = '';
        for ($i = 0; $i < 20_000; $i++) {
            $data .= chr(($i * 7 + intdiv($i, 13)) % 256);
        }

        static::assertSame(
            $data,
            LZWDecode::decodeBinary(self::encode($data, $earlyChange), LZWFlatePredictorValue::None, 1, $earlyChange),
        );
    }

    /** @return iterable<string, array{0: int}> */
    public static function earlyChangeValues(): iterable {
        yield 'EarlyChange 0' => [0];
        yield 'EarlyChange 1' => [1];
    }

    public function testDecodeBinaryWithPNGPredictor(): void {
        static::assertSame(
            "\x01\x02\x03" . "\x02\x03\x04" . "\x03\x05\x06",
            LZWDecode::decodeBinary(
                self::encode("\x00\x01\x02\x03" . "\x02\x01\x01\x01" . "\x01\x03\x02\x01"),
                LZWFlatePredictorValue::PngOptimum,
                3,
            ),
        );
    }

    public function testDecodeBinaryThrowsExceptionForInvalidCode(): void {
        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Invalid LZW code 511 at start of sequence');
        LZWDecode::decodeBinary("\xFF\xFF\xFF\xFF");
    }

    public function testDecodeBinaryThrowsExceptionForInvalidEarlyChange(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('EarlyChange should be 0 or 1, 2 given');
        LZWDecode::decodeBinary(self::SPEC_EXAMPLE_ENCODED, LZWFlatePredictorValue::None, 1, 2);
    }

    /** Minimal LZW encoder mirroring Section 7.4.4.2, used to produce test input */
    private static function encode(string $data, int $earlyChange = 1, bool $withEndOfData = true): string {
        $output = '';
        $bitBuffer = $bitCount = 0;
        $codeLength = 9;
        $emit = function (int $code) use (&$output, &$bitBuffer, &$bitCount, &$codeLength): void {
            $bitBuffer = ($bitBuffer << $codeLength) | $code;
            $bitCount += $codeLength;
            while ($bitCount >= 8) {
                $bitCount -= 8;
                $output .= chr(($bitBuffer >> $bitCount) & 0xFF);
                $bitBuffer &= (1 << $bitCount) - 1;
            }
        };

        $resetTable = static function (): array {
            $table = [];
            for ($i = 0; $i < 256; $i++) {
                $table[chr($i)] = $i;
            }

            return $table;
        };

        $table = $resetTable();
        $nextCode = 258;
        $emit(256);
        $current = '';
        for ($i = 0, $length = strlen($data); $i < $length; $i++) {
            $extended = $current . $data[$i];
            if (isset($table[$extended])) {
                $current = $extended;
                continue;
            }

            $emit($table[$current]);
            $table[$extended] = $nextCode++;
            if ($codeLength < 12 && $nextCode + $earlyChange > (1 << $codeLength)) {
                $codeLength++;
            }

            if ($nextCode >= 4094) {
                $emit(256);
                $table = $resetTable();
                $nextCode = 258;
                $codeLength = 9;
            }

            $current = $data[$i];
        }

        if ($current !== '') {
            $emit($table[$current]);
            $nextCode++;
            if ($codeLength < 12 && $nextCode + $earlyChange > (1 << $codeLength)) {
                $codeLength++;
            }
        }

        if ($withEndOfData) {
            $emit(257);
        }

        if ($bitCount > 0) {
            $output .= chr(($bitBuffer << (8 - $bitCount)) & 0xFF);
        }

        return $output;
    }
}
