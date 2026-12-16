<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue;

use BackedEnum;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryFactory;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\NameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Security\EncryptionContext;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;

/** @internal */
class DictionaryValueFactory {
    /**
     * @param string|array<string, mixed> $dictionaryValue
     * @throws PdfParserException
     */
    public static function fromKeyValuePair(CompressedObject|UncompressedObject|null $object, ?EncryptionContext $encryptionContext, NameObjectStringValue|DictionaryKey $dictionaryKey, string|array $dictionaryValue): Dictionary|DictionaryValue|NameValue|null {
        if ($encryptionContext !== null && is_string($dictionaryValue)) {
            if (str_starts_with($dictionaryValue, '<') && str_ends_with($dictionaryValue, '>') && ($binaryValue = hex2bin(substr($dictionaryValue, 1, -1))) !== false) {
                $dictionaryValue = '<' . bin2hex($encryptionContext->decryptString($binaryValue)) . '>';
            } elseif (str_starts_with($dictionaryValue, '(') && str_ends_with($dictionaryValue, ')')) {
                $literalStringValue = LiteralStringValue::fromValue($dictionaryValue) ?? throw new ParseFailureException('Malformed literal');
                $dictionaryValue = '(' . $encryptionContext->decryptString($literalStringValue->getBinaryString()) . ')';
            }
        }

        if (is_string($dictionaryValue) && strlen($trimmedValue = trim($dictionaryValue)) === 4 && strtolower($trimmedValue) === 'null') {
            return null; // @see 7.3.9, null objects as value for dictionary entry shall be equivalent to omitting the entry entirely
        }

        $allowedValueTypes = $dictionaryKey->getValueTypes();
        if ((in_array(Dictionary::class, $allowedValueTypes, true) || in_array(ArrayValue::class, $allowedValueTypes, true))
            && is_array($dictionaryValue)) {
            return DictionaryFactory::fromArray($object, $encryptionContext, $dictionaryValue);
        }

        if (is_string($dictionaryValue)
            && ($referenceValue = ReferenceValue::fromValue($dictionaryValue)) !== null) {
            return $referenceValue;
        }

        foreach ($allowedValueTypes as $allowedValueType) {
            if (is_a($allowedValueType, BackedEnum::class, true)
                && is_string($dictionaryValue)
                && ($nameObject = NameObjectStringValue::fromValue(str_starts_with($dictionaryValue, '/') ? $dictionaryValue : '/' . $dictionaryValue)) !== null
                && ($resolvedValue = $allowedValueType::tryFrom($nameObject->getText())) !== null) {
                return $resolvedValue;
            }
        }

        foreach ($allowedValueTypes as $allowedValueType) {
            if (!is_a($allowedValueType, DictionaryValue::class, true)) {
                continue;
            }

            if (!is_string($dictionaryValue)) {
                continue;
            }

            if (is_a($allowedValueType, DocumentAwareDictionaryValue::class, true) && ($valueObject = $allowedValueType::fromValue($dictionaryValue, $object)) !== null) {
                return $valueObject;
            }

            if (($valueObject = $allowedValueType::fromValue($dictionaryValue)) !== null) {
                return $valueObject;
            }
        }

        if (is_string($dictionaryValue) && ($referenceValueArray = ReferenceValueArray::fromValue($dictionaryValue)) !== null) {
            return $referenceValueArray;
        }

        if (in_array(NameObjectStringValue::class, $allowedValueTypes, true) && is_string($dictionaryValue) && ($nameObjectStringValue = NameObjectStringValue::fromValue($dictionaryValue)) !== null) {
            return $nameObjectStringValue;
        }

        throw new ParseFailureException('Value for dictionary key could not be parsed to a valid value type');
    }
}
