<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary;

use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValueFactory;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Security\EncryptionContext;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;

use function gettype;
use function is_array;
use function is_string;
use function sprintf;

/** @internal */
class DictionaryFactory {
    /**
     * @param array<string, mixed> $dictionaryArray
     * @throws PdfParserException
     */
    public static function fromArray(CompressedObject|UncompressedObject|null $object, ?EncryptionContext $encryptionContext, array $dictionaryArray): Dictionary {
        $dictionaryEntries = [];
        foreach ($dictionaryArray as $keyString => $value) {
            if (!is_string($value) && (!is_array($value) || array_is_list($value))) {
                throw new InvalidArgumentException(sprintf('values should be either strings or non-list array, %s given', gettype($value)));
            }

            $dictionaryKey = DictionaryKey::tryFromKeyString($keyString)
                ?? NameObjectStringValue::fromValue($keyString)
                ?? throw new ParseFailureException('Dictionary key is not in a recognized key format');

            /** @var non-empty-array<string, mixed>|string $value */
            $dictionaryEntry = DictionaryValueFactory::fromKeyValuePair($object, $encryptionContext, $dictionaryKey, $value);
            if ($dictionaryEntry === null) {
                continue;
            }

            $dictionaryEntries[$dictionaryKey->value] = $dictionaryEntry;
        }

        return new Dictionary($object, $dictionaryEntries);
    }
}
