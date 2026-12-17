<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue;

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

use function is_array;
use function strlen;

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
                return NumberTreeArrayValue::fromValue($dictionaryValue, $object);
            }

            if ($dictionaryKey === DictionaryKey::DIFFERENCES) {
                return DifferencesArrayValue::fromValue($dictionaryValue);
            }

            if ($dictionaryKey === DictionaryKey::W) {
                return CrossReferenceStreamByteSizes::fromValue($dictionaryValue)
                    ?? CIDFontWidths::fromValue($dictionaryValue);
            }

            return DictionaryArrayValue::fromValue($dictionaryValue, $object)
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

        $primaryValue = IntegerValue::fromValue($dictionaryValue)
            ?? FloatValue::fromValue($dictionaryValue)
            ?? BooleanValue::fromValue($dictionaryValue);
        if ($primaryValue !== null) {
            return $primaryValue;
        }

        if (str_starts_with($dictionaryValue, '/') === false) {
            $dictionaryValue = '/' . $dictionaryValue;
        }

        $nameObjectStringValue = NameObjectStringValue::fromValue($dictionaryValue) ?? throw new ShouldNotHappenException();
        if ($dictionaryKey instanceof DictionaryKey === false) {
            return $nameObjectStringValue;
        }

        foreach ($dictionaryKey->getNameValueTypes() as $nameValueType) {
            if (($nameValue = $nameValueType::tryFrom($nameObjectStringValue->getText())) !== null) {
                return $nameValue;
            }
        }

        return $nameObjectStringValue;
    }
}
