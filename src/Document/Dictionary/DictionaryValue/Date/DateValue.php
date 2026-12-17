<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Date;

use DateTimeImmutable;
use Override;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use ValueError;

use function in_array;
use function strlen;

/**
 * @api
 *
 * @see 7.9.4
 */
readonly class DateValue implements DictionaryValue {
    public function __construct(
        public ?DateTimeImmutable $value,
    ) {}

    #[Override]
    public static function fromValue(string $valueString): ?self {
        $valueString = trim($valueString);
        if (str_starts_with($valueString, '<') && str_ends_with($valueString, '>')) {
            $hexValue = HexadecimalStringValue::fromValue($valueString);
            if ($hexValue === null) {
                throw new InvalidArgumentException('String is not hexadecimal');
            }
            $valueString = $hexValue->getBinaryString();
            if ($valueString === '') {
                return new self(null);
            }
        }

        if (str_starts_with($valueString, '(') && str_ends_with($valueString, ')')) {
            $literalString = LiteralStringValue::fromValue($valueString);
            if ($literalString === null) {
                return null;
            }
            $valueString = $literalString->getBinaryString();
            if ($valueString === '') {
                return new self(null);
            }
        }

        if (!str_starts_with($valueString, 'D:')) {
            $valueFromUTF16 = mb_convert_encoding($valueString, 'UTF-8', 'UTF-16');
            if (str_starts_with($valueFromUTF16, 'D:')) {
                $valueString = $valueFromUTF16;
            }
        }

        if (!str_starts_with($valueString, 'D:')) {
            $valueString = 'D:' . $valueString;
        }

        try {
            $valueString = preg_replace('/Z(\d)/', '+$1', $valueString) ?? throw new ValueError();
            $datePart = preg_match('/^D:(\d+)/', $valueString, $matches) === 1 ? $matches[1] : '';
            if (in_array(strlen($datePart), [4, 6, 8, 10, 12, 14], true) === false) { // Only year, optionally month, day, hour, minute and second
                return null;
            }

            $defaults = '0101000000';
            $valueString = 'D:' . $datePart . substr($defaults, strlen($datePart) - 4) . substr($valueString, 2 + strlen($datePart));
            $parsedDate = DateTimeImmutable::createFromFormat(
                preg_match('/^D:\d{14}$/', $valueString) === 1 ? '\D\:YmdHis' : '\D\:YmdHisP',
                str_replace("'", '', $valueString),
            );
        } catch (ValueError) {
            return null;
        }

        if ($parsedDate === false) {
            return null;
        }

        return new self($parsedDate);
    }
}
