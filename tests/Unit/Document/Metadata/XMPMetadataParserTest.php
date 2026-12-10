<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Metadata;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Metadata\Content\DocumentXMPMetadata;
use PrinsFrank\PdfParser\Document\Metadata\XMPMetadataParser;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

#[CoversClass(XMPMetadataParser::class)]
class XMPMetadataParserTest extends TestCase {
    public function testParseEmptyXMP(): void {
        static::assertEquals(
            new DocumentXMPMetadata([]),
            XMPMetadataParser::parse(
                new InMemoryStream(''),
                DocumentXMPMetadata::class,
            ),
        );
        static::assertEquals(
            new DocumentXMPMetadata([]),
            XMPMetadataParser::parse(
                new InMemoryStream("    \n\t\r  "),
                DocumentXMPMetadata::class,
            ),
        );
    }

    public function testParseXMPWithOnlyXPackets(): void {
        static::assertEquals(
            new DocumentXMPMetadata([]),
            XMPMetadataParser::parse(
                new InMemoryStream('<?xpacket foo="bar?><?xpacket foo?>'),
                DocumentXMPMetadata::class,
            ),
        );
    }

    public function testParseXMPWithUnescapedData(): void {
        static::assertEquals(
            new DocumentXMPMetadata([
                'dc:title' => 'foo&bar',
            ]),
            XMPMetadataParser::parse(
                new InMemoryStream('<dc:title>foo&bar</dc:title>'),
                DocumentXMPMetadata::class,
            ),
        );
    }

    public function testParseXMPWithInvalidControlCharacter(): void {
        static::assertEquals(
            new DocumentXMPMetadata([
                'dc:title' => 'foobar',
            ]),
            XMPMetadataParser::parse(
                new InMemoryStream("<dc:title>foo\x00bar</dc:title>"),
                DocumentXMPMetadata::class,
            ),
        );
    }

    public function testParseXMPWithInvalidNumericCharacterReference(): void {
        static::assertEquals(
            new DocumentXMPMetadata([
                'dc:title' => 'foobar',
            ]),
            XMPMetadataParser::parse(
                new InMemoryStream('<dc:title>foo&#16;bar</dc:title>'),
                DocumentXMPMetadata::class,
            ),
        );
    }
}
