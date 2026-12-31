<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Filter\Decode;

use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Exception\RuntimeException;

use function chr;
use function ord;
use function sprintf;
use function strlen;

use const ZLIB_ENCODING_RAW;
use const ZLIB_STREAM_END;

/** @internal */
class FlateDecode {
    public const MAX_DECODED_SIZE_IN_MEGABYTES = 64;
    private const BYTES_IN_MEGABYTE = 1024 ** 2;
    public const MAX_DECODED_SIZE_IN_BYTES = self::MAX_DECODED_SIZE_IN_MEGABYTES * self::BYTES_IN_MEGABYTE;
    private const INFLATE_CHUNK_SIZE_IN_BYTES = 7168;
    private const ZLIB_HEADER_LENGTH_IN_BYTES = 2;

    /**
     * @throws PdfParserException
     * @return string in binary format
     */
    public static function decodeBinary(string $value, LZWFlatePredictorValue $predictor, int $columns = 1): string {
        return self::applyPredictor(self::decode($value), $predictor, $columns);
    }

    /**
     * @throws PdfParserException
     * @return string in binary format
     */
    public static function applyPredictor(string $decodedValue, LZWFlatePredictorValue $predictor, int $columns = 1): string {
        if ($columns < 1) {
            throw new InvalidArgumentException(sprintf('Nr of columns should be equal to or bigger than 1, %d given', $columns));
        }

        if ($predictor === LZWFlatePredictorValue::None) {
            return $decodedValue;
        }

        if ($predictor === LZWFlatePredictorValue::TIFFPredictor2) {
            throw new ParseFailureException('Unsupported predictor ' . $predictor->value);
        }

        $predictedValue = '';
        $previousRow = str_repeat("\0", $columns);
        for ($offset = 0, $length = strlen($decodedValue); $offset < $length; $offset += $columns + 1) {
            if (($row = substr($decodedValue, $offset + 1, $columns)) === '') {
                throw new RuntimeException('Expected at least 2 items per row, got 1');
            }

            $rowAlgorithm = PNGPredictorAlgorithm::tryFrom($algorithmNumber = ord($decodedValue[$offset]))
                ?? throw new ParseFailureException(sprintf('Unrecognized row algorithm %d', $algorithmNumber));
            if ($rowAlgorithm !== PNGPredictorAlgorithm::None) {
                for ($columnIndex = 0, $rowLength = strlen($row); $columnIndex < $rowLength; $columnIndex++) {
                    $left = $columnIndex > 0 ? ord($row[$columnIndex - 1]) : 0;
                    $above = ord($previousRow[$columnIndex]);
                    $upperLeft = $columnIndex > 0 ? ord($previousRow[$columnIndex - 1]) : 0;
                    $row[$columnIndex] = chr((ord($row[$columnIndex]) + match ($rowAlgorithm) {
                        PNGPredictorAlgorithm::Sub => $left,
                        PNGPredictorAlgorithm::Up => $above,
                        PNGPredictorAlgorithm::Average => intdiv($left + $above, 2),
                        PNGPredictorAlgorithm::Paeth => self::paethPredictor($left, $above, $upperLeft),
                    }) % 256);
                }
            }

            $predictedValue .= $row;
            $previousRow = $row;
        }

        return $predictedValue;
    }

    private static function paethPredictor(int $left, int $above, int $upperLeft): int {
        $p = $left + $above - $upperLeft;
        $pa = abs($p - $left);
        $pb = abs($p - $above);
        $pc = abs($p - $upperLeft);
        if ($pa <= $pb && $pa <= $pc) {
            return $left;
        }

        return $pb <= $pc ? $above : $upperLeft;
    }

    protected static function decode(string $value): string {
        $decodedValue = @gzuncompress($value, self::MAX_DECODED_SIZE_IN_BYTES);
        if ($decodedValue === false) {
            if (($inflateContext = inflate_init(ZLIB_ENCODING_RAW)) === false) {
                throw new RuntimeException('Unable to initialize inflate context');
            }

            $decodedValue = '';
            foreach (str_split(substr($value, self::ZLIB_HEADER_LENGTH_IN_BYTES), self::INFLATE_CHUNK_SIZE_IN_BYTES) as $chunk) {
                $decodedValue .= (string) @inflate_add($inflateContext, $chunk);
                if (strlen($decodedValue) > self::MAX_DECODED_SIZE_IN_BYTES || inflate_get_status($inflateContext) === ZLIB_STREAM_END) {
                    break;
                }
            }

            if ($decodedValue === '' && inflate_get_status($inflateContext) !== ZLIB_STREAM_END) {
                throw new ParseFailureException('Unable to gzuncompress value');
            }
        }

        if (strlen($decodedValue) > self::MAX_DECODED_SIZE_IN_BYTES) {
            throw new ParseFailureException(sprintf('Unable to gzuncompress value as the resulting decoded value was larger than %d megabytes', self::MAX_DECODED_SIZE_IN_MEGABYTES));
        }

        return $decodedValue;
    }
}
