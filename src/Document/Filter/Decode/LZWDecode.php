<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Filter\Decode;

use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;

/**
 * See Section 7.4.4
 *
 * Variable-length LZW as used by PDF: codes are 9 to 12 bits wide and packed high-order bit first,
 * code 256 clears the table and code 257 marks the end of the data. With EarlyChange 1 (the default)
 * the code width increases one code earlier than strictly necessary.
 *
 * @internal
 */
class LZWDecode {
    private const CLEAR_TABLE = 256;
    private const END_OF_DATA = 257;
    private const FIRST_FREE_CODE = 258;
    private const MIN_CODE_LENGTH = 9;
    private const MAX_CODE_LENGTH = 12;
    private const MAX_TABLE_SIZE = 1 << self::MAX_CODE_LENGTH;

    /**
     * @throws PdfParserException
     * @return string in binary format
     */
    public static function decodeBinary(string $value, LZWFlatePredictorValue $predictor = LZWFlatePredictorValue::None, int $columns = 1, int $earlyChange = 1): string {
        if ($earlyChange !== 0 && $earlyChange !== 1) {
            throw new InvalidArgumentException(sprintf('EarlyChange should be 0 or 1, %d given', $earlyChange));
        }

        return FlateDecode::applyPredictor(self::decode($value, $earlyChange), $predictor, $columns);
    }

    /** @throws ParseFailureException */
    private static function decode(string $value, int $earlyChange): string {
        $table = self::initialTable();
        $nextCode = self::FIRST_FREE_CODE;
        $codeLength = self::MIN_CODE_LENGTH;
        $previous = null;
        $decoded = '';
        $bitBuffer = $bitCount = 0;

        for ($offset = 0, $length = strlen($value); $offset < $length || $bitCount >= $codeLength;) {
            while ($bitCount < $codeLength && $offset < $length) {
                $bitBuffer = ($bitBuffer << 8) | ord($value[$offset++]);
                $bitCount += 8;
            }

            if ($bitCount < $codeLength) {
                break; // Remaining bits are padding, data ended without an explicit EOD marker
            }

            $bitCount -= $codeLength;
            $code = ($bitBuffer >> $bitCount) & ((1 << $codeLength) - 1);
            $bitBuffer &= (1 << $bitCount) - 1;

            if ($code === self::CLEAR_TABLE) {
                $table = self::initialTable();
                $nextCode = self::FIRST_FREE_CODE;
                $codeLength = self::MIN_CODE_LENGTH;
                $previous = null;
                continue;
            }

            if ($code === self::END_OF_DATA) {
                break;
            }

            if ($previous === null) {
                $entry = $table[$code] ?? throw new ParseFailureException(sprintf('Invalid LZW code %d at start of sequence', $code));
            } elseif ($code < $nextCode) {
                $entry = $table[$code];
                if ($nextCode < self::MAX_TABLE_SIZE) {
                    $table[$nextCode++] = $previous . $entry[0];
                }
            } elseif ($code === $nextCode && $nextCode < self::MAX_TABLE_SIZE) {
                $entry = $previous . $previous[0];
                $table[$nextCode++] = $entry;
            } else {
                throw new ParseFailureException(sprintf('Invalid LZW code %d, next available code is %d', $code, $nextCode));
            }

            $decoded .= $entry;
            if (strlen($decoded) > FlateDecode::MAX_DECODED_SIZE_IN_BYTES) {
                throw new ParseFailureException(sprintf('Unable to LZW decode value as the resulting decoded value was larger than %d megabytes', FlateDecode::MAX_DECODED_SIZE_IN_MEGABYTES));
            }

            $previous = $entry;
            if ($codeLength < self::MAX_CODE_LENGTH && $nextCode + $earlyChange >= (1 << $codeLength)) {
                $codeLength++;
            }
        }

        return $decoded;
    }

    /** @return array<int, string> */
    private static function initialTable(): array {
        $table = [];
        for ($i = 0; $i < 256; $i++) {
            $table[$i] = chr($i);
        }

        return $table;
    }
}
