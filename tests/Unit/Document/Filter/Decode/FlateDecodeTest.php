<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Filter\Decode;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Filter\Decode\FlateDecode;
use PrinsFrank\PdfParser\Document\Filter\Decode\LZWFlatePredictorValue;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\RuntimeException;

use function sprintf;
use function strlen;

#[CoversClass(FlateDecode::class)]
class FlateDecodeTest extends TestCase {
    public function testDecodeBinary(): void {
        $compressedData = gzcompress('foobar');
        static::assertNotFalse($compressedData);

        static::assertSame(
            'foobar',
            FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::None),
        );
    }

    public function testDecodeBinaryEmptyStream(): void {
        $emptyCompressedData = gzcompress('');
        static::assertNotFalse($emptyCompressedData);

        static::assertSame(
            '',
            FlateDecode::decodeBinary($emptyCompressedData, LZWFlatePredictorValue::None),
        );
    }

    public function testDecodeBinaryStringThatDecodesToEmptyString(): void {
        static::assertNotFalse($binary = hex2bin('4889030000000001'));
        static::assertSame(
            '',
            FlateDecode::decodeBinary($binary, LZWFlatePredictorValue::None),
            'Partial zlib stream',
        );

        static::assertNotFalse($binary = hex2bin('48890300'));
        static::assertSame(
            '',
            FlateDecode::decodeBinary($binary, LZWFlatePredictorValue::None),
            'Partial zlib stream',
        );
    }

    public function testDecodeBinaryWithMissingEnd(): void {
        $compressedValue = gzcompress('abcdefghijklmnopqrstuvwxyz');
        static::assertNotFalse($compressedValue);

        static::assertSame(
            'abcdefghijklmn',
            FlateDecode::decodeBinary(substr($compressedValue, 0, 17), LZWFlatePredictorValue::None),
        );
    }

    public function testDecodeBinaryWithMissingChecksum(): void {
        $compressedData = gzcompress('foobar');
        static::assertNotFalse($compressedData);

        static::assertSame(
            'foobar',
            FlateDecode::decodeBinary(substr($compressedData, 0, -4), LZWFlatePredictorValue::None),
        );
    }

    public function testDecodeBinaryWithInvalidChecksum(): void {
        $compressedData = gzcompress('foobar');
        static::assertNotFalse($compressedData);

        static::assertSame(
            'foobar',
            FlateDecode::decodeBinary(substr($compressedData, 0, -4) . "\x00\x00\x00\x00", LZWFlatePredictorValue::None),
        );
    }

    public function testDecodeBinaryThrowsExceptionForInvalidData(): void {
        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Unable to gzuncompress value');
        FlateDecode::decodeBinary('not a zlib stream', LZWFlatePredictorValue::None);
    }

    public function testDecodeBinaryThrowsExceptionWhenDecodedValueIsTooLarge(): void {
        $compressedData = gzcompress(str_repeat("\0", FlateDecode::MAX_DECODED_SIZE_IN_BYTES + 1));
        static::assertNotFalse($compressedData);

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage(sprintf('Unable to gzuncompress value as the resulting decoded value was larger than %d megabytes', FlateDecode::MAX_DECODED_SIZE_IN_MEGABYTES));
        FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::None);
    }

    public function testDecodeBinaryWithMissingChecksumWhenDecodedValueIsMaxSize(): void {
        $compressedData = gzcompress(str_repeat("\0", FlateDecode::MAX_DECODED_SIZE_IN_BYTES));
        static::assertNotFalse($compressedData);

        static::assertSame(
            FlateDecode::MAX_DECODED_SIZE_IN_BYTES,
            strlen(FlateDecode::decodeBinary(substr($compressedData, 0, -4), LZWFlatePredictorValue::None)),
        );
    }

    public function testDecodeBinaryWithMissingChecksumThrowsExceptionWhenDecodedValueIsTooLarge(): void {
        $compressedData = gzcompress(str_repeat("\0", FlateDecode::MAX_DECODED_SIZE_IN_BYTES + 1));
        static::assertNotFalse($compressedData);

        $this->expectException(ParseFailureException::class);
        FlateDecode::decodeBinary(substr($compressedData, 0, -4), LZWFlatePredictorValue::None);
    }

    public function testDecodeBinaryWithPNGPredictor(): void {
        $compressedData = gzcompress("\x00\x01\x02\x03" . "\x01\x01\x01\x01" . "\x02\x01\x01\x01" . "\x03\x02\x02\x02" . "\x04\x01\x01\x01" . "\x01\xff\x02");
        static::assertNotFalse($compressedData);

        static::assertSame(
            "\x01\x02\x03" . "\x01\x02\x03" . "\x02\x03\x04" . "\x03\x05\x06" . "\x04\x06\x07" . "\xff\x01",
            FlateDecode::decodeBinary(
                $compressedData,
                LZWFlatePredictorValue::PngOptimum,
                3,
            ),
        );
    }

    public function testDecodeBinaryWithPNGPredictorInFirstRow(): void {
        $compressedData = gzcompress("\x02\x01\x02\x03");
        static::assertNotFalse($compressedData);
        static::assertSame("\x01\x02\x03", FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::PngOptimum, 3));

        $compressedData = gzcompress("\x03\x02\x04\x06");
        static::assertNotFalse($compressedData);
        static::assertSame("\x02\x05\x08", FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::PngOptimum, 3));

        $compressedData = gzcompress("\x04\x01\x01\x01");
        static::assertNotFalse($compressedData);
        static::assertSame("\x01\x02\x03", FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::PngOptimum, 3));
    }

    public function testDecodeBinaryThrowsExceptionForUnrecognizedRowAlgorithm(): void {
        $compressedData = gzcompress("\x05\x01\x02\x03");
        static::assertNotFalse($compressedData);

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Unrecognized row algorithm 5');
        FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::PngOptimum, 3);
    }

    public function testDecodeBinaryThrowsExceptionForRowWithoutData(): void {
        $compressedData = gzcompress("\x00\x01\x02\x03\x00");
        static::assertNotFalse($compressedData);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Expected at least 2 items per row, got 1');
        FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::PngOptimum, 3);
    }

    public function testDecodeBinaryThrowsExceptionForInvalidNumberOfColumns(): void {
        $compressedData = gzcompress('');
        static::assertNotFalse($compressedData);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Nr of columns should be equal to or bigger than 1, 0 given');
        FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::None, 0);
    }

    public function testDecodeBinaryThrowsExceptionForTIFFPredictor(): void {
        $compressedData = gzcompress('');
        static::assertNotFalse($compressedData);

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Unsupported predictor 2');
        FlateDecode::decodeBinary($compressedData, LZWFlatePredictorValue::TIFFPredictor2);
    }
}
