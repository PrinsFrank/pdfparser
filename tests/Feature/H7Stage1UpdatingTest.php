<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Feature;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CrossReference\Source\RecoveredCrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\CrossReferenceSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\CrossReferenceSubSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryFreeObject;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Catalog;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\GenericDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Boolean\BooleanValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SubtypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\PdfParser;

#[CoversNothing]
class H7Stage1UpdatingTest extends TestCase {
    public function testStructure(): void {
        $document = (new PdfParser())
            ->parseFile(__DIR__ . '/samples/h7-updating-stage-1.pdf');

        static::assertSame(Version::V1_4, $document->version);
        static::assertEquals(
            new RecoveredCrossReferenceSource(
                [
                    1 => 9,
                    2 => 74,
                    3 => 120,
                    4 => 604,
                    5 => 704,
                    6 => 788,
                    7 => 812,
                    8 => 856,
                    9 => 958,
                    10 => 1062,
                    11 => 1166,
                ],
                new CrossReferenceSection(
                    new Dictionary(
                        null,
                        [
                            DictionaryKey::SIZE->value => new IntegerValue(12),
                            DictionaryKey::ROOT->value => new ReferenceValue(1, 0),
                            DictionaryKey::PREV->value => new IntegerValue(408),
                        ],
                    ),
                    new CrossReferenceSubSection(
                        0,
                        1,
                        new CrossReferenceEntryFreeObject(0, 65535),
                    ),
                    new CrossReferenceSubSection(
                        4,
                        1,
                        new CrossReferenceEntryInUseObject(604, 0),
                    ),
                    new CrossReferenceSubSection(
                        7,
                        5,
                        new CrossReferenceEntryInUseObject(811, 0),
                        new CrossReferenceEntryInUseObject(856, 0),
                        new CrossReferenceEntryInUseObject(958, 0),
                        new CrossReferenceEntryInUseObject(1062, 0),
                        new CrossReferenceEntryInUseObject(1165, 0),
                    ),
                ),
                new CrossReferenceSection(
                    new Dictionary(
                        null,
                        [
                            DictionaryKey::SIZE->value => new IntegerValue(7),
                            DictionaryKey::ROOT->value => new ReferenceValue(1, 0),
                        ],
                    ),
                    new CrossReferenceSubSection(
                        0,
                        7,
                        new CrossReferenceEntryFreeObject(0, 65535),
                        new CrossReferenceEntryInUseObject(9, 0),
                        new CrossReferenceEntryInUseObject(74, 0),
                        new CrossReferenceEntryInUseObject(120, 0),
                        new CrossReferenceEntryInUseObject(179, 0),
                        new CrossReferenceEntryInUseObject(300, 0),
                        new CrossReferenceEntryInUseObject(384, 0),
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
                604,
                608,
                null,
                null,
                697,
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
                        DictionaryKey::ANNOTS->value => new ReferenceValue(7, 0),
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
                300,
                304,
                325,
                367,
                377,
            ),
            $obj5,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj5,
                    [DictionaryKey::LENGTH->value => new IntegerValue(35)],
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
                384,
                388,
                null,
                null,
                401,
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
                812,
                816,
                null,
                null,
                849,
            ),
            $obj7,
        );
        static::assertEquals(
            new GenericDictionary(new Dictionary($obj7, [])),
            $obj7?->getDictionary(),
        );
        $obj8 = $document->getObject(8);
        static::assertEquals(
            new UncompressedObject(
                $document,
                8,
                0,
                856,
                860,
                null,
                null,
                951,
            ),
            $obj8,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj8,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::ANNOT,
                        DictionaryKey::SUBTYPE->value => SubtypeNameValue::TEXT,
                        DictionaryKey::RECT->value => new Rectangle(44, 616, 162, 735),
                        DictionaryKey::CONTENTS->value => new LiteralStringValue('Text #1'),
                        DictionaryKey::OPEN->value => new BooleanValue(true),
                    ],
                ),
            ),
            $obj8?->getDictionary(),
        );
        $obj9 = $document->getObject(9);
        static::assertEquals(
            new UncompressedObject(
                $document,
                9,
                0,
                958,
                962,
                null,
                null,
                1055,
            ),
            $obj9,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj9,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::ANNOT,
                        DictionaryKey::SUBTYPE->value => SubtypeNameValue::TEXT,
                        DictionaryKey::RECT->value => new Rectangle(224, 668, 457, 735),
                        DictionaryKey::CONTENTS->value => new LiteralStringValue('Text #2'),
                        DictionaryKey::OPEN->value => new BooleanValue(false),
                    ],
                ),
            ),
            $obj9?->getDictionary(),
        );
        $obj10 = $document->getObject(10);
        static::assertEquals(
            new UncompressedObject(
                $document,
                10,
                0,
                1062,
                1067,
                null,
                null,
                1159,
            ),
            $obj10,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj10,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::ANNOT,
                        DictionaryKey::SUBTYPE->value => SubtypeNameValue::TEXT,
                        DictionaryKey::RECT->value => new Rectangle(239, 393, 328, 622),
                        DictionaryKey::CONTENTS->value => new LiteralStringValue('Text #3'),
                        DictionaryKey::OPEN->value => new BooleanValue(true),
                    ],
                ),
            ),
            $obj10?->getDictionary(),
        );
        $obj11 = $document->getObject(11);
        static::assertEquals(
            new UncompressedObject(
                $document,
                11,
                0,
                1166,
                1171,
                null,
                null,
                1263,
            ),
            $obj11,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj11,
                    [
                        DictionaryKey::TYPE->value => TypeNameValue::ANNOT,
                        DictionaryKey::SUBTYPE->value => SubtypeNameValue::TEXT,
                        DictionaryKey::RECT->value => new Rectangle(34, 398, 225, 575),
                        DictionaryKey::CONTENTS->value => new LiteralStringValue('Text #4'),
                        DictionaryKey::OPEN->value => new BooleanValue(false),
                    ],
                ),
            ),
            $obj11?->getDictionary(),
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
