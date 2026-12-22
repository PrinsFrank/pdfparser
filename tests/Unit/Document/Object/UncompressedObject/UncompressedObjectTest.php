<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Object\UncompressedObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

#[CoversClass(UncompressedObject::class)]
class UncompressedObjectTest extends TestCase {
    public function testGetContentSimpleObject(): void {
        static::assertSame(
            <<<EOD
            foo
            EOD,
            (new UncompressedObject(
                new Document(
                    new InMemoryStream(
                        <<<EOD
                        42 0 obj
                        foo
                        endobj
                        EOD,
                    ),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                null,
                null,
                13,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testGetContentObjectOnSameLine(): void {
        static::assertSame(
            <<<EOD
             0
            EOD,
            (new UncompressedObject(
                new Document(
                    new InMemoryStream(
                        <<<EOD
                        42 0 obj 0
                        endobj
                        EOD,
                    ),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                null,
                null,
                11,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testGetContentEmptyObject(): void {
        static::assertSame(
            '',
            (new UncompressedObject(
                new Document(
                    new InMemoryStream(
                        <<<EOD
                        42 0 objendobj
                        EOD,
                    ),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                null,
                null,
                8,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testGetContentStreamWithSpaceBeforeCarriageReturnLineFeed(): void {
        static::assertSame(
            'foo',
            (new UncompressedObject(
                new Document(
                    new InMemoryStream("42 0 obj\n<< /Filter /FlateDecode >>\nstream \r\n" . gzcompress('foo') . "\r\nendstream\nendobj"),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                36,
                58,
                68,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testGetContentStreamWithSpaceBeforeLineFeed(): void {
        static::assertSame(
            'foo',
            (new UncompressedObject(
                new Document(
                    new InMemoryStream("42 0 obj\nstream \nfoo\nendstream\nendobj"),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                9,
                21,
                31,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testGetContentStreamStartingWithSpace(): void {
        static::assertSame(
            ' foo',
            (new UncompressedObject(
                new Document(
                    new InMemoryStream("42 0 obj\nstream\n foo\nendstream\nendobj"),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                9,
                21,
                31,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testGetContentStreamStartingWithSpacesOnSameLine(): void {
        static::assertSame(
            '  foo',
            (new UncompressedObject(
                new Document(
                    new InMemoryStream("42 0 obj\nstream  foo\nendstream\nendobj"),
                    Version::V1_0,
                    new CrossReferenceSource(),
                    null,
                ),
                42,
                0,
                0,
                5,
                9,
                21,
                31,
            ))
                ->getContent()
                ->toString(),
        );
    }

    public function testDebugInfo(): void {
        static::assertSame(
            [
                'objectNumber' => 42,
                'generationNumber' => 43,
                'startOffset' => 44,
                'startObjMarkerPos' => 45,
                'startStreamMarkerPos' => 46,
                'endStreamMarkerPos' => 47,
                'endObjMarkerPos' => 48,
            ],
            (new UncompressedObject(
                new Document(new InMemoryStream(''), Version::V1_0, new CrossReferenceSource(), null),
                42,
                43,
                44,
                45,
                46,
                47,
                48,
            ))->__debugInfo(),
        );
    }
}
