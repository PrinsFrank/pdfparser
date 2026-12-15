<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\Decorator;

use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SubtypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Stream\Stream;

/** @mixin Dictionary */
abstract readonly class DecoratedDictionary {
    final public function __construct(
        public Dictionary $dictionary,
    ) {}

    /** @param list<mixed> $arguments */
    public function __call(string $name, array $arguments): mixed {
        // @phpstan-ignore method.dynamicName
        return $this->dictionary->$name(...$arguments);
    }

    public function getContent(): Stream {
        return $this->dictionary->object?->getContent()
            ?? throw new ParseFailureException('Unable to retrieve content for object');
    }

    public function getXMPMetaDataObject(): CompressedObject|UncompressedObject|null {
        if ($this->getTypeForKey(DictionaryKey::METADATA) !== ReferenceValue::class
            || ($metaDataObject = $this->getObjectForReference(DictionaryKey::METADATA)) === null
            || $metaDataObject->getDictionary()->getType() !== TypeNameValue::METADATA
            || $metaDataObject->getDictionary()->getSubType() !== SubtypeNameValue::XML) {
            return null;
        }

        return $metaDataObject;
    }
}
