<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary;

use PrinsFrank\PdfParser\Document\Dictionary\Decorator\DecoratedDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DictionaryArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DocumentAwareDictionaryValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\NameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SubtypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

use function count;
use function get_class;
use function in_array;
use function sprintf;

readonly class Dictionary {
    /** @param array<string, DictionaryValue|Dictionary|NameValue> $dictionaryEntries */
    public function __construct(
        public CompressedObject|UncompressedObject|null $object,
        public array $dictionaryEntries,
    ) {}

    /**
     * @template T of DictionaryValue|NameValue|Dictionary
     * @param class-string<T> $expectedValueType
     * @return T|null
     */
    public function getValueForKey(DictionaryKey|NameObjectStringValue $dictionaryKey, string $expectedValueType): DictionaryValue|Dictionary|NameValue|null {
        if (isset($this->dictionaryEntries[$dictionaryKey->value]) === false) {
            return null;
        }

        $value = $this->dictionaryEntries[$dictionaryKey->value];
        if ($value instanceof Dictionary && $expectedValueType !== Dictionary::class) {
            $value = $value->getValueForKey($dictionaryKey, $expectedValueType)
                ?? throw new InvalidArgumentException('Value type is dictionary but subdictionary not found');
        }

        if ($value instanceof ReferenceValue && $this->object !== null && $expectedValueType !== ReferenceValue::class) {
            $content = ($this->object->document->getObject($value->objectNumber) ?? throw new InvalidArgumentException(sprintf('Object with nr %d not found', $value->objectNumber)))
                ->getContent();
            if ($expectedValueType === Dictionary::class) {
                $value = DictionaryParser::parse($this->object, null, $content, 0, $content->getSizeInBytes());
            } elseif (is_a($expectedValueType, NameValue::class, true)) {
                $value = $expectedValueType::tryFrom($content->toString())
                    ?? throw new ParseFailureException(sprintf('Unable to parse content of referenced object %d as %s', $value->objectNumber, $expectedValueType));
            } elseif (is_a($expectedValueType, DocumentAwareDictionaryValue::class, true)) {
                $value = $expectedValueType::fromValue($content->toString(), $this->object)
                    ?? throw new ParseFailureException(sprintf('Unable to parse content of referenced object %d as %s', $value->objectNumber, $expectedValueType));
            } elseif (is_a($expectedValueType, DictionaryValue::class, true)) {
                $value = $expectedValueType::fromValue($content->toString())
                    ?? throw new ParseFailureException(sprintf('Unable to parse content of referenced object %d as %s', $value->objectNumber, $expectedValueType));
            }
        }

        if ($value instanceof ReferenceValueArray && $this->object !== null && $expectedValueType !== ReferenceValueArray::class) {
            $content = '';
            foreach ($value->referenceValues as $referenceValue) {
                $content .= ($this->object->document->getObject($referenceValue->objectNumber) ?? throw new InvalidArgumentException(sprintf('Object with nr %d not found', $referenceValue->objectNumber)))
                    ->getContent()
                    ->toString();
            }

            $content = new InMemoryStream($content);
            if ($expectedValueType === Dictionary::class) {
                $value = DictionaryParser::parse($this->object, null, $content, 0, $content->getSizeInBytes());
            } elseif (is_a($expectedValueType, NameValue::class, true)) {
                $value = $expectedValueType::tryFrom($content->toString())
                    ?? throw new ParseFailureException('Unable to parse content of referenced value array');
            } elseif (is_a($expectedValueType, DictionaryValue::class, true)) {
                if (in_array($expectedValueType, [Rectangle::class, ArrayValue::class], true)) {
                    $content = new InMemoryStream('[' . $content->toString() . ']');
                }

                $value = (
                    is_a($expectedValueType, DocumentAwareDictionaryValue::class, true)
                    ? $expectedValueType::fromValue($content->toString(), $this->object)
                    : $expectedValueType::fromValue($content->toString())
                ) ?? throw new ParseFailureException('Unable to parse content of referenced value array');
            }
        }

        if ($value instanceof Rectangle && $expectedValueType === ArrayValue::class) {
            $value = new ArrayValue([(int) $value->xTopLeft, (int) $value->yTopLeft, (int) $value->xBottomRight, (int) $value->yBottomRight]);
        }

        if ($value instanceof ArrayValue
            && $expectedValueType === Rectangle::class
            && count($value->value) === 4
            && is_numeric($value->value[0]) && is_numeric($value->value[1]) && is_numeric($value->value[2]) && is_numeric($value->value[3])) {
            $value = new Rectangle((float) $value->value[0], (float) $value->value[1], (float) $value->value[2], (float) $value->value[3]);
        }

        if (is_a($value, $expectedValueType) === false) {
            throw new InvalidArgumentException(sprintf('Expected value to be of type %s, got %s', $expectedValueType, get_class($value)));
        }

        return $value;
    }

    public function getStringValue(DictionaryKey|NameObjectStringValue $dictionaryKey): HexadecimalStringValue|LiteralStringValue|NameObjectStringValue|null {
        if (($type = $this->getTypeForKey($dictionaryKey)) === null) {
            return null;
        }

        if (in_array($type, [HexadecimalStringValue::class, LiteralStringValue::class, NameObjectStringValue::class], true)) {
            return $this->getValueForKey($dictionaryKey, $type);
        }

        if ($type === ReferenceValue::class) {
            $object = $this->getObjectForReference($dictionaryKey) ?? throw new ParseFailureException('Unable to retrieve referenced object');

            return HexadecimalStringValue::fromValue($object->getContent()->toString())
                ?? LiteralStringValue::fromValue($object->getContent()->toString())
                ?? NameObjectStringValue::fromValue($object->getContent()->toString());
        }

        return null;
    }

    /** @return class-string<DictionaryValue|NameValue|Dictionary> */
    public function getTypeForKey(DictionaryKey|NameObjectStringValue $dictionaryKey): ?string {
        if (isset($this->dictionaryEntries[$dictionaryKey->value]) === false) {
            return null;
        }

        return $this->dictionaryEntries[$dictionaryKey->value]::class;
    }

    public function getSubDictionary(DictionaryKey $dictionaryKey): ?Dictionary {
        $subDictionaryType = $this->getTypeForKey($dictionaryKey);
        if ($subDictionaryType === null) {
            return null;
        }

        if ($subDictionaryType === Dictionary::class) {
            return $this->getValueForKey($dictionaryKey, Dictionary::class) ?? throw new ShouldNotHappenException();
        }

        if ($subDictionaryType === DictionaryArrayValue::class) {
            return ($this->getValueForKey($dictionaryKey, DictionaryArrayValue::class) ?? throw new ShouldNotHappenException())->toSingleDictionary($this->object);
        }

        if ($subDictionaryType === ReferenceValue::class) {
            return $this->getObjectForReference($dictionaryKey)
                ?->getDictionary()
                ->dictionary
                ?? new Dictionary(null, []);
        }

        throw new ParseFailureException(sprintf('Invalid type "%s" for subDictionary', $subDictionaryType));
    }

    /**
     * @template T of DecoratedDictionary
     * @param class-string<T> $expectedDecorator
     * @return list<T>
     */
    public function getSubDictionaries(DictionaryKey $dictionaryKey, string $expectedDecorator): array {
        $subDictionaryType = $this->getTypeForKey($dictionaryKey);
        if ($subDictionaryType === null
            || ($subDictionaryType === ArrayValue::class && ($this->getValueForKey($dictionaryKey, ArrayValue::class)->value ?? []) === [])) {
            return [];
        }

        if ($subDictionaryType === Dictionary::class) {
            return [new $expectedDecorator($this->getValueForKey($dictionaryKey, Dictionary::class))];
        }

        if ($subDictionaryType === DictionaryArrayValue::class) {
            return array_map(
                static fn(Dictionary $dictionary) => new $expectedDecorator($dictionary),
                $this->getValueForKey($dictionaryKey, DictionaryArrayValue::class)->dictionaries ?? [],
            );
        }

        if ($subDictionaryType === ReferenceValue::class || $subDictionaryType === ReferenceValueArray::class) {
            $dictionaries = [];
            foreach ($this->getObjectsForReference($dictionaryKey) as $object) {
                if (($objectDictionary = $object->getDictionary($expectedDecorator))->dictionary->dictionaryEntries !== []) {
                    $dictionaries[] = $objectDictionary;
                } elseif (($referenceValue = ReferenceValue::fromValue($object->getContent()->toString())) !== null) {
                    $dictionaries[] = $this->object?->objectNumber === $referenceValue->objectNumber
                        ? throw new ParseFailureException('The subdictionary references itself')
                        : $this->object?->document?->getObject($referenceValue->objectNumber)?->getDictionary($expectedDecorator);
                } elseif (($referenceValueArray = ReferenceValueArray::fromValue($object->getContent()->toString())) !== null) {
                    $dictionaries = [
                        ...$dictionaries,
                        ...array_map(
                            fn(ReferenceValue $referenceValue) => $this->object?->objectNumber === $referenceValue->objectNumber
                                ? throw new ParseFailureException('The subdictionary references itself')
                                : $this->object?->document?->getObject($referenceValue->objectNumber)?->getDictionary($expectedDecorator),
                            $referenceValueArray->referenceValues,
                        ),
                    ];
                }
            }

            return array_values(array_filter($dictionaries));
        }

        throw new ParseFailureException(sprintf('Invalid type "%s" for subDictionary', $subDictionaryType));
    }

    public function getObjectForReference(DictionaryKey|NameObjectStringValue $dictionaryKey): CompressedObject|UncompressedObject|null {
        $reference = $this->getValueForKey($dictionaryKey, ReferenceValue::class);
        if ($reference === null) {
            return null;
        }

        return $this->object?->document?->getObject($reference->objectNumber);
    }

    /** @return list<UncompressedObject|CompressedObject> */
    public function getObjectsForReference(DictionaryKey|NameObjectStringValue $dictionaryKey): array {
        if ($this->getTypeForKey($dictionaryKey) === ReferenceValue::class) {
            return ($object = $this->getObjectForReference($dictionaryKey)) !== null ? [$object] : [];
        }

        $references = $this->getValueForKey($dictionaryKey, ReferenceValueArray::class);
        if ($references === null) {
            return [];
        }

        $objects = [];
        foreach ($references->referenceValues as $referenceValue) {
            $objects[] = $this->object?->document?->getObject($referenceValue->objectNumber)
                ?? throw new ParseFailureException('Unable to retrieve object');
        }

        return $objects;
    }

    public function getType(): ?TypeNameValue {
        return $this->getValueForKey(DictionaryKey::TYPE, TypeNameValue::class);
    }

    public function getSubType(): SubtypeNameValue|NameObjectStringValue|null {
        if (($subTypeType = $this->getTypeForKey(DictionaryKey::SUBTYPE)) === NameObjectStringValue::class) {
            return $this->getValueForKey(DictionaryKey::SUBTYPE, NameObjectStringValue::class);
        }

        if ($subTypeType === SubtypeNameValue::class || $subTypeType === Dictionary::class) {
            return $this->getValueForKey(DictionaryKey::SUBTYPE, SubtypeNameValue::class);
        }

        return null;
    }
}
