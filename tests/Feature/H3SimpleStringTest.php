<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Feature;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\CrossReferenceSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\CrossReferenceSubSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryFreeObject;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Catalog;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\GenericDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\EncodingNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SubtypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\PdfParser;

#[CoversNothing]
class H3SimpleStringTest extends TestCase {
    public function testStructure(): void {
        $document = (new PdfParser())
            ->parseFile(__DIR__ . '/samples/h3-simple-string.pdf');

        static::assertSame(Version::V1_4, $document->version);
        static::assertEquals(
            new CrossReferenceSource(
                new CrossReferenceSection(
                    new Dictionary(
                        null,
                        [
                            DictionaryKey::SIZE->value => new IntegerValue(8),
                            DictionaryKey::ROOT->value => new ReferenceValue(1, 0),
                        ],
                    ),
                    new CrossReferenceSubSection(
                        0,
                        8,
                        new CrossReferenceEntryFreeObject(0, 65535),
                        new CrossReferenceEntryInUseObject(9, 0),
                        new CrossReferenceEntryInUseObject(74, 0),
                        new CrossReferenceEntryInUseObject(120, 0),
                        new CrossReferenceEntryInUseObject(179, 0),
                        new CrossReferenceEntryInUseObject(322, 0),
                        new CrossReferenceEntryInUseObject(417, 0),
                        new CrossReferenceEntryInUseObject(447, 0),
                    ),
                ),
            ),
            $document->crossReferenceSource,
        );
        $obj1 = $document->getObject(1);
        static::assertEquals(
            new UncompressedObject(
                $document,
                1,
                0,
                9,
                13,
                null,
                null,
                67,
            ),
            $obj1,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj1,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::CATALOG,
                        DictionaryKey::OUTLINES->value => new ReferenceValue(2, 0),
                        DictionaryKey::PAGES->value => new ReferenceValue(3, 0),
                    ],
                ),
            ),
            $obj1?->getDictionary(),
        );
        $obj2 = $document->getObject(2);
        static::assertEquals(
            new UncompressedObject(
                $document,
                2,
                0,
                74,
                78,
                null,
                null,
                113,
            ),
            $obj2,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj2,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::OUTLINES,
                        DictionaryKey::COUNT->value => new IntegerValue(0),
                    ],
                ),
            ),
            $obj2?->getDictionary(),
        );
        $obj3 = $document->getObject(3);
        static::assertEquals(
            new UncompressedObject(
                $document,
                3,
                0,
                120,
                124,
                null,
                null,
                172,
            ),
            $obj3,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj3,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::PAGES,
                        DictionaryKey::KIDS->value => new ReferenceValueArray(new ReferenceValue(4, 0)),
                        DictionaryKey::COUNT->value => new IntegerValue(1),
                    ],
                ),
            ),
            $obj3?->getDictionary(),
        );
        $obj4 = $document->getObject(4);
        static::assertEquals(
            new UncompressedObject(
                $document,
                4,
                0,
                179,
                183,
                null,
                null,
                315,
            ),
            $obj4,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj4,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::PAGE,
                        DictionaryKey::PARENT->value => new ReferenceValue(3, 0),
                        DictionaryKey::MEDIA_BOX->value => new Rectangle(0.0, 0.0, 612.0, 792.0),
                        DictionaryKey::CONTENTS->value => new ReferenceValue(5, 0),
                        DictionaryKey::RESOURCES->value => new Dictionary(
                            $obj4,
                            [
                                DictionaryKey::PROC_SET->value => new ReferenceValue(6, 0),
                                DictionaryKey::FONT->value => new Dictionary(
                                    $obj4,
                                    [(new NameObjectStringValue('F1'))->value => new ReferenceValue(7, 0)],
                                ),
                            ],
                        ),
                    ],
                ),
            ),
            $obj4?->getDictionary(),
        );
        $obj5 = $document->getObject(5);
        static::assertEquals(
            new UncompressedObject(
                $document,
                5,
                0,
                322,
                326,
                347,
                400,
                410,
            ),
            $obj5,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj5,
                    [DictionaryKey::LENGTH->value => new IntegerValue(46)],
                ),
            ),
            $obj5?->getDictionary(),
        );
        $obj6 = $document->getObject(6);
        static::assertEquals(
            new UncompressedObject(
                $document,
                6,
                0,
                417,
                421,
                null,
                null,
                440,
            ),
            $obj6,
        );
        static::assertEquals(
            new GenericDictionary(new Dictionary($obj6, [])),
            $obj6?->getDictionary(),
        );
        $obj7 = $document->getObject(7);
        static::assertEquals(
            new UncompressedObject(
                $document,
                7,
                0,
                447,
                451,
                null,
                null,
                548,
            ),
            $obj7,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj7,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::FONT,
                        DictionaryKey::SUBTYPE->value => SubtypeNameValue::TYPE_1,
                        DictionaryKey::NAME->value => new NameObjectStringValue('F1'),
                        DictionaryKey::BASE_FONT->value => new NameObjectStringValue('Helvetica'),
                        DictionaryKey::ENCODING->value => EncodingNameValue::MacRomanEncoding,
                    ],
                ),
            ),
            $obj7?->getDictionary(),
        );
        static::assertEquals(
            new Catalog(
                new Dictionary(
                    $obj1,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::CATALOG,
                        DictionaryKey::OUTLINES->value => new ReferenceValue(2, 0),
                        DictionaryKey::PAGES->value => new ReferenceValue(3, 0),
                    ],
                ),
            ),
            $document->getCatalog(),
        );
        static::assertEquals(null, $document->getInformationDictionary());
    }
}
