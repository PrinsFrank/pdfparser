<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Object\UncompressedObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObjectParser;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

#[CoversClass(UncompressedObjectParser::class)]
class UncompressedObjectParserTest extends TestCase {
    public function testParseEmptyObject(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                null,
                null,
                9,
                15,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseObjectWithOnlyDictionary(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << /Foo /Bar >>
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                null,
                null,
                25,
                31,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseObjectWithStream(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            stream
            \x0
            endstream
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                9,
                18,
                28,
                34,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseObjectWithStreamAndEmptyDictionary(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << >>
            stream
            \x0
            endstream
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                15,
                24,
                34,
                40,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseObjectWithStreamAndDictionaryWithLength(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << /Length 1 >>
            stream
            \x0
            endstream
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                25,
                34,
                44,
                50,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseObjectWithStreamAndDictionaryWithInvalidLength(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << /Length 1000 >>
            stream
            \x0
            endstream
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                28,
                37,
                47,
                53,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseWithStreamKeywordInDictionaryWithoutStream(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << /Keywords (foo, stream) >>
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                28,
                null,
                39,
                45,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseWithStreamKeywordInDictionaryWithStream(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << /Keywords (foo, stream) >>
            stream
            \x0
            endstream
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                28,
                null,
                58,
                64,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    public function testParseWithEmbeddedPDF(): void {
        $stream = new InMemoryStream(
            <<<STREAM
            42 0 obj
            << /Length 75 >>
            stream
            %PDF-1.0
            1 0 obj
            stream
            endstream
            endobj
            xref
            <<>>
            startxref
            424242
            %%EOF
            endstream
            endobj
            STREAM,
        );
        $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
        static::assertEquals(
            new UncompressedObject(
                $document,
                42,
                0,
                0,
                5,
                26,
                107,
                117,
                123,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }
}
