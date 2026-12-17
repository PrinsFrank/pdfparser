<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Dictionary\DictionaryValue;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\GlyphLists\AGlyphList;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\CIDFontWidths;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\CrossReferenceStreamByteSizes;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DictionaryArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DifferencesArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\Item\ConsecutiveCIDWidth;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\Item\DifferenceRange;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\Item\RangeCIDWidth;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\NumberTreeArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Boolean\BooleanValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Date\DateValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValueFactory;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Float\FloatValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\NumberingStyleNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TabsNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Version\Version;

use const PHP_EOL;

#[CoversClass(DictionaryValueFactory::class)]
class DictionaryValueFactoryTest extends TestCase {
    public function testFromKeyValuePairWithDictionary(): void {
        static::assertEquals(
            new Dictionary(null, []),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, []),
        );
    }

    public function testFromKeyValuePairWithHexString(): void {
        static::assertEquals(
            new HexadecimalStringValue('0000'),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '<0000>'),
        );
    }

    public function testFromKeyValuePairHexDate(): void {
        static::assertNotFalse($dateValue = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2020-09-30 15:43:07', new DateTimeZone('UTC')));
        static::assertEquals(
            new DateValue($dateValue),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '<FEFF0044003A00320030003200300030003900330030003100350034003300300037005A>'),
        );
    }

    public function testFromKeyValuePairWithLiteralString(): void {
        static::assertEquals(
            new LiteralStringValue('foo'),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '(foo)'),
        );
    }

    public function testFromKeyValuePairWithStringLiteralDate(): void {
        static::assertNotFalse($dateValue = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2024-11-22 22:23:57', new DateTimeZone('+01:00')));
        static::assertEquals(
            new DateValue($dateValue),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '(D:20241122222357+01\'00)'),
        );
    }

    public function testFromKeyValuePairWithNumberTreeArray(): void {
        static::assertEquals(
            new NumberTreeArrayValue([
                42 => new ReferenceValue(42, 0),
                43 => new Dictionary(null, [DictionaryKey::S->value => NumberingStyleNameValue::LowerCaseRomanNumerals]),
            ]),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::NUMS, '[42 42 0 R 43 <</S/r>>]'),
        );
    }

    public function testFromKeyValuePairWithDifferencesArray(): void {
        static::assertEquals(
            new DifferencesArrayValue(
                [
                    new DifferenceRange(0, [AGlyphList::quotesingle, AGlyphList::grave]),
                ],
            ),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::DIFFERENCES, '[0 /quotesingle /grave]'),
        );
    }

    public function testFromKeyValuePairWithCrossReferenceStreamByteSizes(): void {
        static::assertEquals(
            new CrossReferenceStreamByteSizes(0, 1, 2),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::W, '[0 1 2]'),
        );
    }

    public function testFromKeyValuePairWithCIDFontWidths(): void {
        static::assertEquals(
            new CIDFontWidths(
                new ConsecutiveCIDWidth(3, [278]),
                new ConsecutiveCIDWidth(18, [278]),
                new ConsecutiveCIDWidth(46, [722]),
                new ConsecutiveCIDWidth(72, [556]),
                new ConsecutiveCIDWidth(80, [889]),
                new RangeCIDWidth(81, 82, 611),
                new ConsecutiveCIDWidth(88, [611]),
            ),
            DictionaryValueFactory::fromKeyValuePair(
                null,
                null,
                DictionaryKey::W,
                '[3[278] 18[278] 46[722] 72[556] 80[889] 81 82 611 88[611]]',
            ),
        );
    }

    public function testFromKeyValuePairWithDictionaryArray(): void {
        static::assertEquals(
            new DictionaryArrayValue(),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '[null]'),
        );
        static::assertEquals(
            new DictionaryArrayValue(new Dictionary(null, [])),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '[<<>>]'),
        );
    }

    public function testFromKeyValuePairWithRectangle(): void {
        static::assertEquals(
            new Rectangle(42.0, 43.0, 44.0, 45.0),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '[42 43 44 45]'),
        );
    }

    public function testFromKeyValuePairWithArrayValue(): void {
        static::assertEquals(
            new ArrayValue([42, 43]),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '[42 43]'),
        );
    }

    public function testFromKeyValuePairWithReferenceValueArray(): void {
        static::assertEquals(
            new ReferenceValueArray(
                new ReferenceValue(42, 0),
            ),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '[42 0 R]'),
        );
    }

    public function testFromKeyValuePairWithDate(): void {
        static::assertNotFalse($dateValue = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2024-11-22 22:23:57', new DateTimeZone('+01:00')));
        static::assertEquals(
            new DateValue($dateValue),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, 'D:20241122222357+01\'00'),
        );
    }

    public function testFromKeyValuePairWithNullValue(): void {
        static::assertNull(DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, 'null'));
        static::assertNull(DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, 'NULL'));
        static::assertNull(DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, 'NuLl'));
    }

    public function testFromKeyValuePairLiteralString(): void {
        static::assertEquals(
            new LiteralStringValue('S'),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '(S)'),
            'Bug in LibreOffice: https://bugs.documentfoundation.org/show_bug.cgi?id=155228',
        );
    }

    public function testFromKeyValuePairEncodedCustomNameValue(): void {
        static::assertEquals(
            Version::V1_5,
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::VERSION, '/1#2E5'),
            'Support for hex values in name objects, see #7.3.5',
        );
    }

    public function testFromKeyValuePairPartialCustomNameValue(): void {
        static::assertEquals(
            TabsNameValue::StructureOrder,
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, 'S'),
        );
    }

    public function testFromKeyValuePairReferenceValue(): void {
        static::assertEquals(
            new ReferenceValue(3, 0),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::ROOT, '3' . PHP_EOL . '0' . PHP_EOL . 'R'),
        );
    }

    public function testFromKeyValuePairBoolean(): void {
        static::assertEquals(
            new BooleanValue(true),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::ROOT, 'true'),
        );
        static::assertEquals(
            new BooleanValue(false),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::ROOT, 'false'),
        );
    }

    public function testFromKeyValuePairInteger(): void {
        static::assertEquals(
            new IntegerValue(42),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::ROOT, '42'),
        );
    }

    public function testFromKeyValuePairFloat(): void {
        static::assertEquals(
            new FloatValue(42.0),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::ROOT, '42.0'),
        );
    }
}
