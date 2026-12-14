<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Object\CompressedObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\GenericDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryEntry\DictionaryEntry;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Stream\InMemoryStream;
use RuntimeException;

#[CoversClass(CompressedObject::class)]
class CompressedObjectTest extends TestCase {
    public function testGetDictionary(): void {
        $nestedObjectContent = '12 0 << /Pages 3 0 R >>';

        $totalStream = new InMemoryStream(
            "11 0 obj\n"
            . "<< /First 4 >>\n"
            . "stream\n"
            . $nestedObjectContent . "\n"
            . "endstream\n"
            . "endobj",
        );

        $document = new Document($totalStream, Version::V1_0, new CrossReferenceSource(), null);
        $compressedObject = new CompressedObject(
            $document,
            12,
            new UncompressedObject(
                $document,
                11,
                0,
                0,
                5,
                null,
                null,
                52,
                $totalStream->getSizeInBytes(),
            ),
            0,
            strlen($nestedObjectContent),
        );

        static::assertEquals(
            new GenericDictionary(
                new Dictionary(
                    $compressedObject,
                    new DictionaryEntry(DictionaryKey::PAGES, new ReferenceValue(3, 0)),
                ),
            ),
            $compressedObject->getDictionary(),
        );
    }

    public function testGetEmptyContent(): void {
        $totalStream = new InMemoryStream(
            "11 0 obj\n"
            . "<< /First 4 >>\n"
            . "stream\n"
            . "\n"
            . "endstream\n"
            . "endobj",
        );

        $document = new Document($totalStream, Version::V1_0, new CrossReferenceSource(), null);
        $compressedObject = new CompressedObject(
            $document,
            12,
            new UncompressedObject(
                $document,
                11,
                0,
                0,
                5,
                null,
                null,
                32,
                $totalStream->getSizeInBytes(),
            ),
            0,
            0,
        );

        static::assertSame('', $compressedObject->getContent()->toString());
    }

    public function testGetContentWhereContentRefersToSelf(): void {
        $nestedObjectContent = '[12 0 R]';

        $totalStream = new InMemoryStream(
            "11 0 obj\n"
            . "<< /First 0 >>\n"
            . "stream\n"
            . $nestedObjectContent . "\n"
            . "endstream\n"
            . "endobj",
        );

        $document = $this->createMock(Document::class);

        /** @phpstan-ignore constructor.call */
        $document->__construct($totalStream, Version::V1_0, new CrossReferenceSource(), null);
        $compressedObject = new CompressedObject(
            $document,
            12,
            new UncompressedObject(
                $document,
                11,
                0,
                0,
                5,
                null,
                null,
                40,
                $totalStream->getSizeInBytes(),
            ),
            0,
            strlen($nestedObjectContent),
        );

        $document->expects(self::atLeastOnce())
            ->method('getObject')
            ->with(12)
            ->willReturn($compressedObject);

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('The content of this object resolves to itself');
        $compressedObject->getContent();
    }

    public function testGetContentWhereContentRefersToSelfIndirectly(): void {
        $nestedObject12Content = '[13 0 R]';
        $nestedObject13Content = '[12 0 R]';

        $totalStream12 = new InMemoryStream(
            "11 0 obj\n"
            . "<< /First 0 >>\n"
            . "stream\n"
            . $nestedObject12Content . "\n"
            . "endstream\n"
            . "endobj",
        );

        $totalStream13 = new InMemoryStream(
            "11 0 obj\n"
            . "<< /First 0 >>\n"
            . "stream\n"
            . $nestedObject13Content . "\n"
            . "endstream\n"
            . "endobj",
        );

        $document = $this->createMock(Document::class);

        /** @phpstan-ignore constructor.call */
        $document->__construct($totalStream12, Version::V1_0, new CrossReferenceSource(), null);
        $compressedObject12 = new CompressedObject(
            $document,
            12,
            new UncompressedObject(
                $document,
                11,
                0,
                0,
                5,
                null,
                null,
                40,
                $totalStream12->getSizeInBytes(),
            ),
            0,
            strlen($nestedObject12Content),
        );
        $compressedObject13 = new CompressedObject(
            $document,
            13,
            new UncompressedObject(
                $document,
                11,
                0,
                0,
                5,
                null,
                null,
                40,
                $totalStream13->getSizeInBytes(),
            ),
            0,
            strlen($nestedObject13Content),
        );

        $document->expects(self::atLeast(2))
            ->method('getObject')
            ->willReturnCallback(static function (int $objectNr) use ($compressedObject12, $compressedObject13) {
                return match ($objectNr) {
                    12 => $compressedObject12,
                    13 => $compressedObject13,
                    default => throw new RuntimeException(),
                };
            });

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('The content of this object resolves to itself');
        $compressedObject12->getContent();
    }

    public function testDebugInfo(): void {
        $document = new Document(new InMemoryStream(''), Version::V1_0, new CrossReferenceSource(), null);
        static::assertSame(
            [
                'objectNumber' => 42,
                'startByteOffsetInDecodedStream' => 43,
                'endByteOffsetInDecodedStream' => 44,
            ],
            (new CompressedObject(
                $document,
                42,
                new UncompressedObject(
                    $document,
                    51,
                    52,
                    53,
                    5,
                    null,
                    null,
                    2,
                    54,
                ),
                43,
                44,
            ))->__debugInfo(),
        );
    }
}
