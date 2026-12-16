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
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\PdfParser;

#[CoversNothing]
class H4SimpleGraphicsTest extends TestCase {
    public function testStructure(): void {
        $document = (new PdfParser())
            ->parseFile(__DIR__ . '/samples/h4-simple-graphics.pdf');

        static::assertSame(Version::V1_4, $document->version);
        static::assertEquals(
            new CrossReferenceSource(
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
                        new CrossReferenceEntryInUseObject(952, 0),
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
                293,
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
                            [DictionaryKey::PROC_SET->value => new ReferenceValue(6, 0)],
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
                300,
                304,
                326,
                935,
                945,
            ),
            $obj5,
        );
        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $obj5,
                    [DictionaryKey::LENGTH->value => new IntegerValue(602)],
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
                952,
                956,
                null,
                null,
                969,
            ),
            $obj6,
        );
        static::assertEquals(
            new GenericDictionary(new Dictionary($obj6, [])),
            $obj6?->getDictionary(),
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
