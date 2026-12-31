<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Object\UncompressedObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObjectParser;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\Stream\FileStream;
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
                null,
                null,
                39,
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
                null,
                null,
                58,
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }

    #[DataProvider('provideWhitespaceAndEndOfLineAfterStreamKeyword')]
    public function testParseObjectWithWhitespaceAfterStreamKeyword(string $whitespaceAndEndOfLine): void {
        $compressedContent = gzcompress('foo');
        static::assertIsString($compressedContent);
        $content = "42 0 obj\n<< /Length 11 /Filter /FlateDecode >>\nstream" . $whitespaceAndEndOfLine . $compressedContent . "\r\nendstream\nendobj";
        foreach ([new InMemoryStream($content), FileStream::fromString($content)] as $stream) {
            $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
            static::assertSame(
                'foo',
                UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document)->getContent()->toString(),
            );
        }
    }

    /** @return iterable<string, array{string}> */
    public static function provideWhitespaceAndEndOfLineAfterStreamKeyword(): iterable {
        yield 'line feed' => ["\n"];
        yield 'carriage return and line feed' => ["\r\n"];
        yield 'one space' => [" \r\n"];
        yield 'two spaces' => ["  \r\n"];
        yield 'many spaces before line feed' => [str_repeat(' ', 50) . "\n"];
        yield 'many spaces before carriage return' => [str_repeat(' ', 50) . "\r"];
        yield 'tab' => ["\t\r\n"];
        yield 'mixed whitespace' => [" \t \f\x00 \r\n"];
    }

    public function testParseObjectPreservesWhitespaceAtStartOfStreamContent(): void {
        $content = "42 0 obj\n<< /Length 6 >>\nstream  \n \n foo\nendstream\nendobj";
        foreach ([new InMemoryStream($content), FileStream::fromString($content)] as $stream) {
            $document = new Document($stream, Version::V1_0, new CrossReferenceSource(), null);
            static::assertSame(
                " \n foo",
                UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document)->getContent()->toString(),
            );
        }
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
            ),
            UncompressedObjectParser::parseObject(new CrossReferenceEntryInUseObject(0, 0), 42, $document),
        );
    }
}
