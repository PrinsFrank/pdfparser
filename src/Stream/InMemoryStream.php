<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Stream;

use Override;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\ToUnicodeCMapOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\TextObjectOperator;
use PrinsFrank\PdfParser\Document\Generic\Character\DelimiterCharacter;
use PrinsFrank\PdfParser\Document\Generic\Character\WhitespaceCharacter;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;

use function sprintf;
use function strlen;
use function in_array;

class InMemoryStream extends AbstractStream {
    public function __construct(
        private readonly string $content,
    ) {}

    #[Override]
    public function getSizeInBytes(): int {
        return strlen($this->content);
    }

    #[Override]
    public function read(int $from, int $nrOfBytes): string {
        if ($nrOfBytes <= 0) {
            throw new InvalidArgumentException(sprintf('$nrOfBytes must be greater than 0, %d given', $nrOfBytes));
        }

        return substr($this->content, $from, $nrOfBytes);
    }

    #[Override]
    public function slice(int $startByteOffset, int $endByteOffset): string {
        if ($startByteOffset <= 0) {
            throw new InvalidArgumentException(sprintf('$startByteOffset must be greater than 0, %d given', $startByteOffset));
        }

        if ($endByteOffset - $startByteOffset < 1) {
            throw new InvalidArgumentException(sprintf('End byte offset %d should be bigger than start byte offset %d', $endByteOffset, $startByteOffset));
        }

        return substr($this->content, $startByteOffset, $endByteOffset - $startByteOffset);
    }

    #[Override]
    public function chars(int $from, int $nrOfBytes): iterable {
        if ($from < 0) {
            throw new InvalidArgumentException(sprintf('$from must be greater than zero, %d given', $from));
        }

        if ($nrOfBytes <= 0) {
            throw new InvalidArgumentException(sprintf('$nrOfBytes to read must be greater than zero, %d given', $nrOfBytes));
        }

        foreach (str_split(substr($this->content, $from, $nrOfBytes)) as $char) {
            yield $char;
        }
    }

    #[Override]
    public function firstPos(WhitespaceCharacter|DelimiterCharacter|ToUnicodeCMapOperator|Marker|TextObjectOperator $needle, int $offsetFromStart, int $before): ?int {
        if ($offsetFromStart >= $this->getSizeInBytes()) {
            return null;
        }

        $firstPos = strpos($this->content, $needle->value, $offsetFromStart);
        if ($firstPos === false || $firstPos > $before) {
            return null;
        }

        return $firstPos;
    }

    #[Override]
    public function lastPos(WhitespaceCharacter|DelimiterCharacter|ToUnicodeCMapOperator|Marker $needle, int $offsetFromEnd): ?int {
        $pos = strrpos($this->content, $needle->value, -$offsetFromEnd);
        if ($pos === false) {
            return null;
        }

        return $pos;
    }

    #[Override]
    public function firstNonWhiteSpaceCharPos(int $afterIncl, int $beforeIncl): ?int {
        $sizeInBytes = $this->getSizeInBytes();
        for ($currentByteOffset = $afterIncl; $currentByteOffset <= $beforeIncl; $currentByteOffset++) {
            if ($currentByteOffset >= $sizeInBytes) {
                return null;
            }

            if (in_array($this->content[$currentByteOffset], ["\0", "\t", "\n", "\r", "\f", ' '], true) === false) {
                return $currentByteOffset;
            }
        }

        return null;
    }

    #[Override]
    public function getStartOfPrecedingWhiteSpacePos(int $beforeExcl, int $afterIncl): ?int {
        for ($currentByteOffset = $beforeExcl - 1; $currentByteOffset >= $afterIncl; $currentByteOffset--) {
            if ($currentByteOffset < 0) {
                return null;
            }

            if (in_array($this->content[$currentByteOffset], ["\0", "\t", "\n", "\r", "\f", ' '], true) === false) {
                return $currentByteOffset + 1;
            }
        }

        return null;
    }

    /**
     * @internal
     *
     * @return array<string, int>
     */
    public function __debugInfo(): array {
        return [
            'size' => $this->getSizeInBytes(),
        ];
    }
}
