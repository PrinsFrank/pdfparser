<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array;

use Override;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValue;
use PrinsFrank\PdfParser\Exception\RuntimeException;

use function count;
use function sprintf;

/** @api */
readonly class CrossReferenceStreamByteSizes implements DictionaryValue {
    public function __construct(
        public int $lengthRecord1InBytes,
        public int $lengthRecord2InBytes,
        public int $lengthRecord3InBytes,
    ) {}

    /**
     * @throws RuntimeException
     * @return int<0, max>
     */
    public function getTotalLengthInBytes(): int {
        $totalLength = $this->lengthRecord1InBytes + $this->lengthRecord2InBytes + $this->lengthRecord3InBytes;
        if ($totalLength < 0) {
            throw new RuntimeException(sprintf('Total length should not be less than 0, got %d', $totalLength));
        }

        return $totalLength;
    }

    #[Override]
    public static function fromValue(string $valueString): ?self {
        $valueString = trim($valueString);
        if (!str_starts_with($valueString, '[') || !str_ends_with($valueString, ']')) {
            return null;
        }

        $values = explode(' ', trim(rtrim(ltrim($valueString, '['), ']')));
        if (count($values) !== 3) {
            return null;
        }

        if ((string) (int) trim($values[0]) !== trim($values[0])
            || (string) (int) trim($values[1]) !== trim($values[1])
            || (string) (int) trim($values[2]) !== trim($values[2])) {
            return null;
        }

        return new self((int) $values[0], (int) $values[1], (int) $values[2]);
    }
}
