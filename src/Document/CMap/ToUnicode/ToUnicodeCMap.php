<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\CMap\ToUnicode;

use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\PdfParserException;

use function array_key_exists;
use function strlen;

/** @see 9.10.3 */
class ToUnicodeCMap {
    /** @var list<BFRange|BFChar> */
    private readonly array $bfCharRangeInfo;

    /** @var array<int, string|null> */
    private array $charCache = [];

    /** @var array<int, string> */
    private array $unknownCharacterReplacements = [];

    /**
     * @no-named-arguments
     *
     * @param list<CodeSpaceRange> $codeSpaceRanges
     * @param int<1, max> $byteSize
     * @throws InvalidArgumentException
     */
    public function __construct(
        public readonly array   $codeSpaceRanges,
        public readonly int     $byteSize,
        BFRange|BFChar ...$bfCharRangeInfo,
    ) {
        $this->bfCharRangeInfo = $bfCharRangeInfo;
        if ($this->byteSize < 1) {
            throw new InvalidArgumentException('Byte size should not be less than 1');
        }
    }

    /** @param array<int, string> $unknownCharacterReplacements */
    public function setUnknownCharacterReplacements(array $unknownCharacterReplacements): self {
        $this->unknownCharacterReplacements = $unknownCharacterReplacements;

        return $this;
    }

    /** @throws PdfParserException */
    public function textToUnicode(string $binaryString): string {
        $unicode = '';
        $nrOfChunks = strlen($binaryString) / $this->byteSize;
        for ($i = 0; $i < $nrOfChunks; $i++) {
            $binaryChunk = substr($binaryString, $i * $this->byteSize, $this->byteSize);
            $charCode = (int) hexdec(bin2hex($binaryChunk));
            $unicode .= $this->charToUnicode($charCode) ?? '';
        }

        return $unicode;
    }

    /** @throws PdfParserException */
    protected function charToUnicode(int $characterCode): ?string {
        if (array_key_exists($characterCode, $this->charCache)) {
            return $this->charCache[$characterCode];
        }

        $char = null;
        foreach ($this->bfCharRangeInfo as $bfCharRangeInfo) {
            if (!$bfCharRangeInfo->containsCharacterCode($characterCode)) {
                continue;
            }

            if (($char = $bfCharRangeInfo->toUnicode($characterCode)) === "\u{FFFD}") {
                return $this->charCache[$characterCode] = $this->unknownCharacterReplacements[$characterCode] ?? $char;
            }

            if ($char !== "\0") { // Some characters map to NULL in one BFRange and to an actual character in another
                return $this->charCache[$characterCode] = $char;
            }
        }

        if ($char === "\0") {
            return $this->charCache[$characterCode] = $char; // Only return NULL when it is the only character this is mapped to
        }

        if ($characterCode === 0) {
            return $this->charCache[$characterCode] = '';
        }

        return $this->charCache[$characterCode] = null;
    }
}
