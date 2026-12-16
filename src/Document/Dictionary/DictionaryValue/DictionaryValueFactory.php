<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue;

use BackedEnum;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryFactory;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\CIDFontWidths;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\CrossReferenceStreamByteSizes;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DictionaryArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DifferencesArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\NumberTreeArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Boolean\BooleanValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Date\DateValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Float\FloatValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\NameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Security\EncryptionContext;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;

/** @internal */
class DictionaryValueFactory {
    /**
     * @param string|array<string, mixed> $dictionaryValue
     * @throws PdfParserException
     */
    public static function fromKeyValuePair(CompressedObject|UncompressedObject|null $object, ?EncryptionContext $encryptionContext, NameObjectStringValue|DictionaryKey $dictionaryKey, string|array $dictionaryValue): Dictionary|DictionaryValue|NameValue|null {
        if (is_array($dictionaryValue)) {
            return DictionaryFactory::fromArray($object, $encryptionContext, $dictionaryValue);
        }

        if (str_starts_with($dictionaryValue, '<') && str_ends_with($dictionaryValue, '>')) {
            if ($encryptionContext !== null) {
                $hexadecimalStringValue = HexadecimalStringValue::fromValue($dictionaryValue) ?? throw new ParseFailureException('Malformed hexadecimal string');
                $dictionaryValue = '<' . bin2hex($encryptionContext->decryptString($hexadecimalStringValue->getBinaryString())) . '>';
            }

            return DateValue::fromValue($dictionaryValue)
                ?? HexadecimalStringValue::fromValue($dictionaryValue)
                ?? throw new ShouldNotHappenException();
        }

        if (str_starts_with($dictionaryValue, '(') && str_ends_with($dictionaryValue, ')')) {
            if ($encryptionContext !== null) {
                $literalStringValue = LiteralStringValue::fromValue($dictionaryValue) ?? throw new ParseFailureException('Malformed literal');
                $dictionaryValue = '(' . $encryptionContext->decryptString($literalStringValue->getBinaryString()) . ')';
            }

            return DateValue::fromValue($dictionaryValue)
                ?? LiteralStringValue::fromValue($dictionaryValue)
                ?? throw new ShouldNotHappenException();
        }

        if (str_starts_with($dictionaryValue, '[') && str_ends_with($dictionaryValue, ']')) {
            if ($dictionaryKey === DictionaryKey::NUMS) {
                return NumberTreeArrayValue::fromValue($dictionaryValue);
            }

            if ($dictionaryKey === DictionaryKey::DIFFERENCES) {
                return DifferencesArrayValue::fromValue($dictionaryValue);
            }

            if ($dictionaryKey === DictionaryKey::W) {
                return CrossReferenceStreamByteSizes::fromValue($dictionaryValue)
                    ?? CIDFontWidths::fromValue($dictionaryValue);
            }

            return DictionaryArrayValue::fromValue($dictionaryValue)
                ?? Rectangle::fromValue($dictionaryValue)
                ?? ArrayValue::fromValue($dictionaryValue)
                ?? throw new ShouldNotHappenException();
        }

        if (str_starts_with($dictionaryValue, 'D:')) {
            return DateValue::fromValue($dictionaryValue) ?? throw new ParseFailureException('Invalid date format');
        }

        if (strlen($trimmedValue = trim($dictionaryValue)) === 4 && strtolower($trimmedValue) === 'null') {
            return null; // @see 7.3.9, null objects as value for dictionary entry shall be equivalent to omitting the entry entirely
        }

        if (($referenceValue = ReferenceValue::fromValue($dictionaryValue)) !== null) {
            return $referenceValue;
        }

        $allowedValueTypes = $dictionaryKey->getValueTypes();
        foreach ($allowedValueTypes as $allowedValueType) {
            if (is_a($allowedValueType, BackedEnum::class, true)
                && ($nameObject = NameObjectStringValue::fromValue(str_starts_with($dictionaryValue, '/') ? $dictionaryValue : '/' . $dictionaryValue)) !== null
                && ($resolvedValue = $allowedValueType::tryFrom($nameObject->getText())) !== null) {
                return $resolvedValue;
            }
        }

        foreach ($allowedValueTypes as $allowedValueType) {
            if (!is_a($allowedValueType, DictionaryValue::class, true)) {
                continue;
            }

            if (is_a($allowedValueType, DocumentAwareDictionaryValue::class, true) && ($valueObject = $allowedValueType::fromValue($dictionaryValue, $object)) !== null) {
                return $valueObject;
            }

            if (($valueObject = $allowedValueType::fromValue($dictionaryValue)) !== null) {
                return $valueObject;
            }
        }

        if (in_array(NameObjectStringValue::class, $allowedValueTypes, true) && ($nameObjectStringValue = NameObjectStringValue::fromValue($dictionaryValue)) !== null) {
            return $nameObjectStringValue;
        }

        return IntegerValue::fromValue($dictionaryValue)
            ?? FloatValue::fromValue($dictionaryValue)
            ?? BooleanValue::fromValue($dictionaryValue)
            ?? throw new ParseFailureException('Value for dictionary key could not be parsed to a valid value type');
    }
}
