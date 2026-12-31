<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Image\ColorSpace;

use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\CIEColorSpaceNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\DeviceColorSpaceNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SpecialColorSpaceNameValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\RuntimeException;

readonly class ColorSpace {
    private Components $components;

    public function __construct(
        public bool $isIndexed,
        public DeviceColorSpaceNameValue|CIEColorSpaceNameValue|SpecialColorSpaceNameValue $nameValue,
        public CompressedObject|UncompressedObject|null $LUTObj,
        public ?string $fallbackLUT,
        public ?int $maxIndexLUT,
        public CompressedObject|UncompressedObject|null $ICCBasedObj,
    ) {}

    public function getComponents(): Components {
        if (isset($this->components)) {
            return $this->components;
        }

        if ($this->nameValue instanceof DeviceColorSpaceNameValue) {
            return $this->components = $this->nameValue->getComponents();
        }

        $componentCountObject = $this->ICCBasedObj ?? $this->LUTObj;
        if ($componentCountObject?->getDictionary()->getTypeForKey(DictionaryKey::N) !== null) {
            return $this->components = Components::tryFrom(
                $componentCountObject
                    ->getDictionary()
                    ->getValueForKey(DictionaryKey::N, IntegerValue::class)
                    ->value ?? throw new RuntimeException('Unable to determine number of components for color space'),
            ) ?? throw new ParseFailureException('Unable to determine number of components for color space');
        }

        return $this->components = Components::Gray;
    }
}
