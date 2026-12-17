<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array;

use Override;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\Item\ConsecutiveCIDWidth;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\Item\RangeCIDWidth;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValue;

use function array_key_exists;
use function count;
use function is_int;
use function is_string;

/** @see 9.7.4.3 Glyph metrics in CIDFonts */
class CIDFontWidths implements DictionaryValue {
    /** @var array<int, float|null> */
    private array $widthCache = [];

    /** @var list<ConsecutiveCIDWidth|RangeCIDWidth> */
    private readonly array $widths;

    /** @no-named-arguments */
    public function __construct(
        ConsecutiveCIDWidth|RangeCIDWidth ...$widths,
    ) {
        $this->widths = $widths;
    }

    public function getWidthForCharacter(int $characterCode): ?float {
        if (array_key_exists($characterCode, $this->widthCache)) {
            return $this->widthCache[$characterCode];
        }

        foreach ($this->widths as $widthItem) {
            if (($widthForCharacterCode = $widthItem->getWidthForCharacterCode($characterCode)) !== null) {
                return $this->widthCache[$characterCode] = $widthForCharacterCode;
            }
        }

        return $this->widthCache[$characterCode] = null;
    }

    #[Override]
    public static function fromValue(string $valueString): ?self {
        $valueString = trim(str_replace("\n", ' ', $valueString));
        if (str_starts_with($valueString, '[') && str_ends_with($valueString, ']') && trim(rtrim(ltrim($valueString, '['), ']')) === '') {
            return new self();
        }

        if (($arrayValue = ArrayValue::fromValue($valueString)) instanceof ArrayValue === false) {
            return null;
        }

        $widths = [];
        $nrOfTopLevelItems = count($arrayValue->value);
        for ($i = 0; $i < $nrOfTopLevelItems; $i++) {
            $item = $arrayValue->value[$i];
            if (is_int($item) === false) {
                return null;
            }

            if (($nextItem = $arrayValue->value[$i + 1] ?? null) instanceof ArrayValue) {
                foreach ($nextItem->value as $itemValue) {
                    if (is_string($itemValue) === false && is_int($itemValue) === false) {
                        return null;
                    }
                }

                $widths[] = new ConsecutiveCIDWidth($item, array_map(static fn(string|int $value) => is_string($value) ? (float) $value : $value, $nextItem->value));
                $i++;
            } elseif (is_int($nextItem) && (is_string($secondNextItem = $arrayValue->value[$i + 2] ?? null) || is_int($secondNextItem))) {
                $widths[] = new RangeCIDWidth($item, $nextItem, (float) $secondNextItem);
                $i += 2;
            } else {
                return null;
            }
        }

        return new self(... $widths);
    }
}
