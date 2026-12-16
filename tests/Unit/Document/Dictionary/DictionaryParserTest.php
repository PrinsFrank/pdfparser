<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Dictionary;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\DictionaryArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\CrossReferenceStreamByteSizes;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\NumberTreeArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Boolean\BooleanValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Date\DateValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\EventNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\FilterNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\NumberingStyleNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\PageModeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TabsNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TrappedNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Rectangle\Rectangle;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\Stream\InMemoryStream;
use ValueError;

#[CoversClass(DictionaryParser::class)]
class DictionaryParserTest extends TestCase {
    public function testNullObjectAsValueForDictionaryKeyShallBeTreatedAsOmittingTheKey(): void {
        $stream = new InMemoryStream(
            <<<EOD
            1 0 obj
            <<
            /Metadata null
            /Length NULL
            /Root NuLl
            /DecodeParms <<
                /Columns NUll
            >>
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [DictionaryKey::DECODE_PARMS->value => new Dictionary(null, [])],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseCrossReference(): void {
        $stream = new InMemoryStream(
            <<<EOD
            15 0 obj
            <<
            /Type /XRef
            /Index [0 16]
            /Size 16
            /W [1 2 1]
            /Root 13 0 R
            /Info 14 0 R
            /ID [<F7F55EED423E47B1F3E311DE7CFCE2E5> <F7F55EED423E47B1F3E311DE7CFCE2E5>]
            /Length 57
            /Filter /FlateDecode
            >>
            stream
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::TYPE->value => TypeNameValue::X_REF,
                    DictionaryKey::INDEX->value => new ArrayValue([0, 16]),
                    DictionaryKey::SIZE->value => new IntegerValue(16),
                    DictionaryKey::W->value => new CrossReferenceStreamByteSizes(1, 2, 1),
                    DictionaryKey::ROOT->value => new ReferenceValue(13, 0),
                    DictionaryKey::INFO->value => new ReferenceValue(14, 0),
                    DictionaryKey::ID->value => new ArrayValue(['<F7F55EED423E47B1F3E311DE7CFCE2E5>', '<F7F55EED423E47B1F3E311DE7CFCE2E5>']),
                    DictionaryKey::LENGTH->value => new IntegerValue(57),
                    DictionaryKey::FILTER->value => FilterNameValue::FLATE_DECODE,
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseCrossReferencePaddedArrayValues(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <<
            /Index [ 0 16 ]
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [DictionaryKey::INDEX->value => new ArrayValue([0, 16])],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testObjectStream(): void {
        $stream = new InMemoryStream(
            '<<
                /DecodeParms
                        <<
                            /Columns 5
                            /Predictor 12
                        >>
                /Filter/FlateDecode
                /ID[<9A27A23F6A2546448EBB340FF38477BD><C5C4714E306446ABAE40FE784477D322>]
                /Index[2460 1 4311 1 4317 2 4414 1 4717 21]
                /Info 4318 0 R
                /Length 106
                /Prev 46153797
                /Root 4320 0 R
                /Size 4738
                /Type/XRef
                /W[1 4 0]
            >>stream',
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::DECODE_PARMS->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::COLUMNS->value => new IntegerValue(5),
                            DictionaryKey::PREDICTOR->value => new IntegerValue(12),
                        ],
                    ),
                    DictionaryKey::FILTER->value => FilterNameValue::FLATE_DECODE,
                    DictionaryKey::ID->value => new ArrayValue(['<9A27A23F6A2546448EBB340FF38477BD>', '<C5C4714E306446ABAE40FE784477D322>']),
                    DictionaryKey::INDEX->value => new ArrayValue([2460, 1, 4311, 1, 4317, 2, 4414, 1, 4717, 21]),
                    DictionaryKey::INFO->value => new ReferenceValue(4318, 0),
                    DictionaryKey::LENGTH->value => new IntegerValue(106),
                    DictionaryKey::PREV->value => new IntegerValue(46153797),
                    DictionaryKey::ROOT->value => new ReferenceValue(4320, 0),
                    DictionaryKey::SIZE->value => new IntegerValue(4738),
                    DictionaryKey::TYPE->value => TypeNameValue::X_REF,
                    DictionaryKey::W->value => new CrossReferenceStreamByteSizes(1, 4, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseSingleLine(): void {
        $stream = new InMemoryStream('<</DecodeParms<</Columns 5/Predictor 12>>/Filter/FlateDecode/ID[<9A27A23F6A2546448EBB340FF38477BD><C5C4714E306446ABAE40FE784477D322>]/Index[2460 1 4311 1 4317 2 4414 1 4717 21]/Info 4318 0 R/Length 106/Prev 46153797/Root 4320 0 R/Size 4738/Type/XRef/W[1 4 0]>>stream');
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::DECODE_PARMS->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::COLUMNS->value => new IntegerValue(5),
                            DictionaryKey::PREDICTOR->value => new IntegerValue(12),
                        ],
                    ),
                    DictionaryKey::FILTER->value => FilterNameValue::FLATE_DECODE,
                    DictionaryKey::ID->value => new ArrayValue(['<9A27A23F6A2546448EBB340FF38477BD>', '<C5C4714E306446ABAE40FE784477D322>']),
                    DictionaryKey::INDEX->value => new ArrayValue([2460, 1, 4311, 1, 4317, 2, 4414, 1, 4717, 21]),
                    DictionaryKey::INFO->value => new ReferenceValue(4318, 0),
                    DictionaryKey::LENGTH->value => new IntegerValue(106),
                    DictionaryKey::PREV->value => new IntegerValue(46153797),
                    DictionaryKey::ROOT->value => new ReferenceValue(4320, 0),
                    DictionaryKey::SIZE->value => new IntegerValue(4738),
                    DictionaryKey::TYPE->value => TypeNameValue::X_REF,
                    DictionaryKey::W->value => new CrossReferenceStreamByteSizes(1, 4, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseFontInfo(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <<
            /Type /FontDescriptor
            /FontName /TAIPAH+CMR10
            /Flags 4
            /FontBBox [-40 -250 1009 750]
            /Ascent 694
            /CapHeight 683
            /Descent -194
            /ItalicAngle 0
            /StemV 69
            /XHeight 431
            /CharSet (/S/a/c/d/e/fi/g/l/n/o/one/p/r/s/t/two)
            /FontFile 11 0 R
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::TYPE->value => TypeNameValue::FONT_DESCRIPTOR,
                    DictionaryKey::FONT_NAME->value => new NameObjectStringValue('TAIPAH+CMR10'),
                    DictionaryKey::FLAGS->value => new IntegerValue(4),
                    DictionaryKey::FONT_BBOX->value => new Rectangle(-40, -250, 1009, 750),
                    DictionaryKey::ASCENT->value => new IntegerValue(694),
                    DictionaryKey::CAP_HEIGHT->value => new IntegerValue(683),
                    DictionaryKey::DESCENT->value => new IntegerValue(-194),
                    DictionaryKey::ITALIC_ANGLE->value => new IntegerValue(0),
                    DictionaryKey::STEM_V->value => new IntegerValue(69),
                    DictionaryKey::XHEIGHT->value => new IntegerValue(431),
                    DictionaryKey::CHAR_SET->value => new LiteralStringValue('/S/a/c/d/e/fi/g/l/n/o/one/p/r/s/t/two'),
                    DictionaryKey::FONT_FILE->value => new ReferenceValue(11, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    /** @throws ValueError */
    public function testParseValuesEncapsulatedInParentheses(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <<
            /Producer (pdfTeX-1.40.18)
            /Creator (TeX)
            /CreationDate (D:20220506201153+02'00')
            /ModDate (D:20220506201153+02'00')
            /Trapped /False
            /PTEX.Fullbanner (This is pdfTeX, Version 3.14159265-2.6-1.40.18 (TeX Live 2017/Debian) kpathsea version 6.2.3)
            >>
            EOD,
        );
        static::assertNotFalse($creationModificationDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s P', '2022-05-06 20:11:53 +02:00'));
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::PRODUCER->value => new LiteralStringValue('pdfTeX-1.40.18'),
                    DictionaryKey::CREATOR->value => new LiteralStringValue('TeX'),
                    DictionaryKey::CREATION_DATE->value => new DateValue($creationModificationDate),
                    DictionaryKey::MOD_DATE->value => new DateValue($creationModificationDate),
                    DictionaryKey::TRAPPED->value => TrappedNameValue::FALSE,
                    DictionaryKey::PTEX_FULLBANNER->value => new LiteralStringValue('This is pdfTeX, Version 3.14159265-2.6-1.40.18 (TeX Live 2017/Debian) kpathsea version 6.2.3'),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testIgnoreCommentedLines(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <<
            /Producer (pdfTeX-1.40.18)
            %/Creator (TeX)
            %  /Creator (TeX)
            /Foo (Bar)
            /Bar (% this is not a comment but a string literal)
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::PRODUCER->value => new LiteralStringValue('pdfTeX-1.40.18'),
                    (new NameObjectStringValue('Foo'))->value => new LiteralStringValue('Bar'),
                    (new NameObjectStringValue('Bar'))->value => new LiteralStringValue('% this is not a comment but a string literal'),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesNumsNumberTree(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <<
            /OpenAction[3 0 R/Fit]
            /PageMode/UseOutlines
            /PageLabels<</Nums[0<</S/r>>12<</S/D>>]>>
            /Names 13164 0 R
            /Outlines 13165 0 R
            /Pages 13221 0 R
            /Type/Catalog
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::OPEN_ACTION->value => new ArrayValue([3, 0, 'R', '/Fit']),
                    DictionaryKey::PAGE_MODE->value => PageModeNameValue::USE_OUTLINES,
                    DictionaryKey::PAGE_LABELS->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::NUMS->value => new NumberTreeArrayValue(
                                [
                                    0 => new Dictionary(null, [DictionaryKey::S->value => NumberingStyleNameValue::LowerCaseRomanNumerals]),
                                    12 => new Dictionary(null, [DictionaryKey::S->value => NumberingStyleNameValue::DecimalArabic]),
                                ],
                            ),
                        ],
                    ),
                    DictionaryKey::NAMES->value => new ReferenceValue(13164, 0),
                    DictionaryKey::OUTLINES->value => new ReferenceValue(13165, 0),
                    DictionaryKey::PAGES->value => new ReferenceValue(13221, 0),
                    DictionaryKey::TYPE->value => TypeNameValue::CATALOG,
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesGraphicStateSubDictionaries(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <</Type /Page
            /Resources <<
                /ProcSet [/PDF /Text /ImageB /ImageC /ImageI]
                /ExtGState <</G3 3 0 R>>
                /Font <</F4 4 0 R>>
            >>
            /MediaBox [0 0 596 842]
            /Contents 5 0 R
            /StructParents 0
            /Tabs /S
            /Parent 6 0 R>>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::TYPE->value => TypeNameValue::PAGE,
                    DictionaryKey::RESOURCES->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::PROC_SET->value => new ArrayValue(['/PDF', '/Text', '/ImageB', '/ImageC', '/ImageI']),
                            DictionaryKey::EXT_GSTATE->value => new Dictionary(
                                null,
                                [(new NameObjectStringValue('G3'))->value => new ReferenceValue(3, 0)],
                            ),
                            DictionaryKey::FONT->value => new Dictionary(
                                null,
                                [(new NameObjectStringValue('F4'))->value => new ReferenceValue(4, 0)],
                            ),
                        ],
                    ),
                    DictionaryKey::MEDIA_BOX->value => new Rectangle(0.0, 0.0, 596.0, 842.0),
                    DictionaryKey::CONTENTS->value => new ReferenceValue(5, 0),
                    DictionaryKey::STRUCT_PARENTS->value => new IntegerValue(0),
                    DictionaryKey::TABS->value => TabsNameValue::StructureOrder,
                    DictionaryKey::PARENT->value => new ReferenceValue(6, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesNestedArrays(): void {
        $stream = new InMemoryStream(
            <<<EOD
                <<
                    /OCProperties <<
                        /D <<
                            /AS [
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
                            /BaseState/OFF
                            /ON[419 0 R]
                            /Order[]
                            /RBGroups[]
                        >>
                        /OCGs[939 0 R 419 0 R]
                    >>
                >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::OCPROPERTIES->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::D->value => new Dictionary(
                                null,
                                [
                                    DictionaryKey::AS->value => new DictionaryArrayValue(
                                        new Dictionary(
                                            null,
                                            [
                                                DictionaryKey::CATEGORY->value => new ArrayValue(['/Print']),
                                                DictionaryKey::EVENT->value => EventNameValue::Print,
                                                DictionaryKey::OCGS->value => new ReferenceValueArray(
                                                    new ReferenceValue(939, 0),
                                                    new ReferenceValue(419, 0),
                                                ),
                                            ],
                                        ),
                                        new Dictionary(
                                            null,
                                            [
                                                DictionaryKey::CATEGORY->value => new ArrayValue(['/View']),
                                                DictionaryKey::EVENT->value => EventNameValue::View,
                                                DictionaryKey::OCGS->value => new ReferenceValueArray(
                                                    new ReferenceValue(939, 0),
                                                    new ReferenceValue(419, 0),
                                                ),
                                            ],
                                        ),
                                    ),
                                    DictionaryKey::BASE_STATE->value => new NameObjectStringValue('OFF'),
                                    DictionaryKey::ON->value => new ReferenceValueArray(
                                        new ReferenceValue(419, 0),
                                    ),
                                    DictionaryKey::ORDER->value => new ArrayValue([]),
                                    DictionaryKey::RBGROUPS->value => new ArrayValue([]),
                                ],
                            ),
                            DictionaryKey::OCGS->value => new ReferenceValueArray(
                                new ReferenceValue(939, 0),
                                new ReferenceValue(419, 0),
                            ),
                        ],
                    ),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesValueOnNewLine(): void {
        $stream = new InMemoryStream(
            <<<EOD
            << /Filter
            /DCTDecode >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [DictionaryKey::FILTER->value => FilterNameValue::DCT_DECODE],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );

        // Note the extra space after the /Filter
        $stream = new InMemoryStream(
            <<<EOD
            << /Filter
            /DCTDecode >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [DictionaryKey::FILTER->value => FilterNameValue::DCT_DECODE],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesKeyValuePairWithTrailingComments(): void {
        $stream = new InMemoryStream(
            <<<EOD
                                 % some trailing comments?
            <<                   %
                /Type /Catalog   %
                /Pages 3 0 R     %
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::TYPE->value => TypeNameValue::CATALOG,
                    DictionaryKey::PAGES->value => new ReferenceValue(3, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesKeyValuePairWithCommentBetweenKeyAndValue(): void {
        $stream = new InMemoryStream(
            <<<EOD
            << /Type %
             /Catalog %
             /Pages %
             3 0 R %
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::TYPE->value => TypeNameValue::CATALOG,
                    DictionaryKey::PAGES->value => new ReferenceValue(3, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testHandlesComplexNestedObjectsOnSingleLine(): void {
        $stream = new InMemoryStream(
            <<<PDF
            <</AcroForm<</DA(/Helv 0 Tf 0 g )/DR<</Encoding<</PDFDocEncoding 50 0 R>>/Font<</Helv 48 0 R/ZaDb 49 0 R>>/ProcSet[/PDF/Text/ImageB/ImageC/ImageI]/XObject<</FRM 31 0 R>>>>/Fields[30 0 R]/SigFlags 3>>/DSS 40 0 R/Extensions<</ADBE<</BaseVersion/1.7/ExtensionLevel 5>>>>/Lang(de)/MarkInfo<</Marked true>>/Metadata 27 0 R/Pages 2 0 R/StructTreeRoot 15 0 R/Type/Catalog/Version/1.7/ViewerPreferences 28 0 R>>
            PDF,
        );

        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::ACRO_FORM->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::DA->value => new LiteralStringValue('/Helv 0 Tf 0 g '),
                            DictionaryKey::DR->value => new Dictionary(
                                null,
                                [
                                    DictionaryKey::ENCODING->value => new Dictionary(
                                        null,
                                        [DictionaryKey::PDFDOC_ENCODING->value => new ReferenceValue(50, 0)],
                                    ),
                                    DictionaryKey::FONT->value => new Dictionary(
                                        null,
                                        [
                                            DictionaryKey::HELV->value => new ReferenceValue(48, 0),
                                            DictionaryKey::ZA_DB->value => new ReferenceValue(49, 0),
                                        ],
                                    ),
                                    DictionaryKey::PROC_SET->value => new ArrayValue(['/PDF', '/Text', '/ImageB', '/ImageC', '/ImageI']),
                                    DictionaryKey::XOBJECT->value => new Dictionary(
                                        null,
                                        [(new NameObjectStringValue('FRM'))->value => new ReferenceValue(31, 0)],
                                    ),
                                ],
                            ),
                            DictionaryKey::FIELDS->value => new ReferenceValueArray(
                                new ReferenceValue(30, 0),
                            ),
                            DictionaryKey::SIG_FLAGS->value => new IntegerValue(3),
                        ],
                    ),
                    (new NameObjectStringValue('DSS'))->value => new ReferenceValue(40, 0),
                    DictionaryKey::EXTENSIONS->value => new Dictionary(
                        null,
                        [
                            (new NameObjectStringValue('ADBE'))->value => new Dictionary(
                                null,
                                [
                                    DictionaryKey::BASE_VERSION->value => Version::V1_7,
                                    DictionaryKey::EXTENSION_LEVEL->value => new IntegerValue(5),
                                ],
                            ),
                        ],
                    ),
                    DictionaryKey::LANG->value => new LiteralStringValue('de'),
                    DictionaryKey::MARK_INFO->value => new Dictionary(
                        null,
                        [
                            DictionaryKey::MARKED->value => new BooleanValue(true),
                        ],
                    ),
                    DictionaryKey::METADATA->value => new ReferenceValue(27, 0),
                    DictionaryKey::PAGES->value => new ReferenceValue(2, 0),
                    DictionaryKey::STRUCT_TREE_ROOT->value => new ReferenceValue(15, 0),
                    DictionaryKey::TYPE->value => TypeNameValue::CATALOG,
                    DictionaryKey::VERSION->value => Version::V1_7,
                    DictionaryKey::VIEWER_PREFERENCES->value => new ReferenceValue(28, 0),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParsesMultiLineReference(): void {
        $stream = new InMemoryStream(
            <<<EOD
            <<
            /Root
            3
            0
            R
            >>
            EOD,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [DictionaryKey::ROOT->value => new ReferenceValue(3, 0)],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParsesHexStringDirectlyPrecedingDictionaryEnd(): void {
        $stream = new InMemoryStream('<</ActualText<FF00FF>>>');
        static::assertEquals(
            new Dictionary(
                null,
                [DictionaryKey::ACTUAL_TEXT->value => new HexadecimalStringValue('FF00FF')],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseDictionaryWithStringLiteralsInArray(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            <</ID [(f�hHA���AƑ��) (w�ie\)Dԛk�E�^y^y) ]
            /Info 65 0 R
            /Root 2 0 R
            /Size 67
            >>
            STREAM,
        );
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::ID->value => new ArrayValue(['(f�hHA���AƑ��)', '(w�ie\)Dԛk�E�^y^y)']),
                    DictionaryKey::INFO->value => new ReferenceValue(65, 0),
                    DictionaryKey::ROOT->value => new ReferenceValue(2, 0),
                    DictionaryKey::SIZE->value => new IntegerValue(67),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testEscapedBackslashInStringLiteral(): void {
        $stream = new InMemoryStream('<< /O (abc\\\\) /P -1340 /U (def\\\\) >>');
        static::assertEquals(
            new Dictionary(
                null,
                [
                    DictionaryKey::O->value => new LiteralStringValue('abc\\\\'),
                    DictionaryKey::P->value => new IntegerValue(-1340),
                    DictionaryKey::U->value => new LiteralStringValue('def\\\\'),
                ],
            ),
            DictionaryParser::parse(null, null, $stream, 0, $stream->getSizeInBytes()),
        );
    }
}
