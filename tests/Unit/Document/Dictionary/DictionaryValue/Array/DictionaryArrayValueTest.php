<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Dictionary\DictionaryValue\Array;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DictionaryArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\EventNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;

#[CoversClass(DictionaryArrayValue::class)]
class DictionaryArrayValueTest extends TestCase {
    public function testFromValue(): void {
        static::assertNull(DictionaryArrayValue::fromValue(''));
        static::assertNull(DictionaryArrayValue::fromValue('[]'));
        static::assertEquals(
            new DictionaryArrayValue(),
            DictionaryArrayValue::fromValue('[null]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, [])),
            DictionaryArrayValue::fromValue('[<<>>]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, [])),
            DictionaryArrayValue::fromValue('[ <<>> ]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, []), new Dictionary(null, [])),
            DictionaryArrayValue::fromValue('[<<>> <<>>]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, []), new Dictionary(null, [])),
            DictionaryArrayValue::fromValue('[null <<>> <<>>]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, []), new Dictionary(null, [])),
            DictionaryArrayValue::fromValue('[<<>> <<>> null]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, [DictionaryKey::LENGTH->value => new IntegerValue(106)]), new Dictionary(null, [DictionaryKey::TITLE->value => new LiteralStringValue('Foo')])),
            DictionaryArrayValue::fromValue('[<</Length 106>> <</Title(Foo)>>]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(
                new Dictionary(
                    null,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::OUTPUT_INTENT,
                        DictionaryKey::S->value => new NameObjectStringValue('GTS_PDFA1'),
                        (new NameObjectStringValue('OutputConditionIdentifier'))->value => new LiteralStringValue('sRGB'),
                        (new NameObjectStringValue('RegistryName'))->value => new LiteralStringValue('http://www.color.org'),
                        DictionaryKey::INFO->value => new LiteralStringValue('Creator: HP     Manufacturer:IEC    Model:sRGB'),
                        (new NameObjectStringValue('DestOutputProfile'))->value => new ReferenceValue(361, 0),
                    ],
                ),
            ),
            DictionaryArrayValue::fromValue('[<</Type/OutputIntent/S/GTS_PDFA1/OutputConditionIdentifier(sRGB) /RegistryName(http://www.color.org) /Info(Creator: HP     Manufacturer:IEC    Model:sRGB) /DestOutputProfile 361 0 R>>]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(
                new Dictionary(
                    null,
                    [
                        DictionaryKey::CATEGORY->value => new ArrayValue(['/Print']),
                        DictionaryKey::EVENT->value => EventNameValue::Print,
                        DictionaryKey::OCGS->value => new ReferenceValueArray(new ReferenceValue(939, 0), new ReferenceValue(419, 0)),
                    ],
                ),
                new Dictionary(
                    null,
                    [
                        DictionaryKey::CATEGORY->value => new ArrayValue(['/View']),
                        DictionaryKey::EVENT->value => EventNameValue::View,
                        DictionaryKey::OCGS->value => new ReferenceValueArray(new ReferenceValue(939, 0), new ReferenceValue(419, 0)),
                    ],
                ),
            ),
            DictionaryArrayValue::fromValue(
                <<<DICTIONARYARRAY
                [
                    <<
                        /Category [/Print]
                        /Event/Print
                        /OCGs [939 0 R 419 0 R]
                    >>
                    <<
                        /Category [/View]
                        /Event/View
                        /OCGs[939 0 R 419 0 R]
                    >>
                ]
                DICTIONARYARRAY,
            ),
        );
    }
}
