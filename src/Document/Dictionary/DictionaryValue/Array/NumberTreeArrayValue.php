<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array;

use Override;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DocumentAwareDictionaryValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

use const PREG_SET_ORDER;

readonly class NumberTreeArrayValue implements DocumentAwareDictionaryValue {
    /** @param array<int, Dictionary|ReferenceValue> $numberTree */
    public function __construct(
        public array $numberTree,
    ) {}

    #[Override]
    public static function fromValue(string $valueString, UncompressedObject|CompressedObject|null $object = null): ?self {
        $sanitizedValueString = trim($valueString);
        if (!str_starts_with($sanitizedValueString, '[') || !str_ends_with($sanitizedValueString, ']')) {
            return null;
        }

        $sanitizedValueString = trim(substr(preg_replace('/%[^\n]*/', '', $sanitizedValueString) ?? throw new ShouldNotHappenException(), 1, -1));
        if (preg_match_all('/(-?\d+)\s*((<<(?:[^<>]|<(?!<)|>(?!>)|(?R))*>>)|\d+\s+\d+\s+R)/', $sanitizedValueString, $matches, PREG_SET_ORDER) === 0) {
            return null;
        }

        $pageLabelDictionaries = [];
        foreach ($matches as $match) {
            $index = (int) $match[1];
            if (preg_match('/^(\d+)\s+(\d+)\s+R$/', $match[2], $referenceMatch) === 1) {
                $pageLabelDictionaries[$index] = new ReferenceValue((int) $referenceMatch[1], (int) $referenceMatch[2]);
                continue;
            }

            $pageLabelDictionaries[$index] = DictionaryParser::parse($object, null, $dictionaryStream = new InMemoryStream($match[2]), 0, $dictionaryStream->getSizeInBytes());
        }

        return new self($pageLabelDictionaries);
    }
}
