<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Image\ColorSpace;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\GenericDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\CIEColorSpaceNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\DeviceColorSpaceNameValue;
use PrinsFrank\PdfParser\Document\Image\ColorSpace\ColorSpace;
use PrinsFrank\PdfParser\Document\Image\ColorSpace\Components;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;

#[CoversClass(ColorSpace::class)]
class ColorSpaceTest extends TestCase {
    public function testGetComponentsWithNameValue(): void {
        static::assertSame(
            Components::RGB,
            (new ColorSpace(true, DeviceColorSpaceNameValue::DeviceRGB, null, null, null, null))
                ->getComponents(),
        );
        static::assertSame(
            Components::CMYK,
            (new ColorSpace(true, DeviceColorSpaceNameValue::DeviceCMYK, null, null, null, null))
                ->getComponents(),
        );
        static::assertSame(
            Components::Gray,
            (new ColorSpace(true, DeviceColorSpaceNameValue::DeviceGray, null, null, null, null))
                ->getComponents(),
        );
    }

    public function testGetComponentsWithIndexedICCBased(): void {
        $lutObject = $this->createMock(UncompressedObject::class);
        $lutObject->method('getDictionary')
            ->willReturn(new GenericDictionary(new Dictionary(null, [])));

        $iccBasedObject = $this->createMock(UncompressedObject::class);
        $iccBasedObject->method('getDictionary')
            ->willReturn(new GenericDictionary(new Dictionary(null, [DictionaryKey::N->value => new IntegerValue(3)])));

        static::assertSame(
            Components::RGB,
            (new ColorSpace(true, CIEColorSpaceNameValue::ICCBased, $lutObject, null, 254, $iccBasedObject))
                ->getComponents(),
        );
    }
}
