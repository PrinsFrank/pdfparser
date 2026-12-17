<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Metadata\Content;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Metadata\Content\DocumentXMPMetadata;
use DateTimeInterface;

#[CoversClass(DocumentXMPMetadata::class)]
class DocumentXMPMetadataTest extends TestCase {
    public function testGetAnyAuthor(): void {
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Author' => 'foo']))->getAnyAuthor());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:Author' => 'foo']))->getAnyAuthor());
    }

    public function testGetAnyCreator(): void {
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Creator' => 'foo']))->getAnyCreator());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:creator' => 'foo']))->getAnyCreator());
    }

    public function testGetAnyCreatorTool(): void {
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:CreatorTool' => 'foo']))->getAnyCreatorTool());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmp:CreatorTool' => 'foo']))->getAnyCreatorTool());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:CreatorTool' => 'foo']))->getAnyCreatorTool());
    }

    public function testGetAnyTitle(): void {
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Title' => 'foo']))->getAnyTitle());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:title' => 'foo']))->getAnyTitle());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmp:Title' => 'foo']))->getAnyTitle());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:Title' => 'foo']))->getAnyTitle());
    }

    public function testGetAnySubject(): void {
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Subject' => 'foo']))->getAnySubject());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:subject' => 'foo']))->getAnySubject());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmpMM:Subject' => 'foo']))->getAnySubject());
    }

    public function testGetAnyDescription(): void {
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:description' => 'foo']))->getAnyDescription());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:Description' => 'foo']))->getAnyDescription());
    }

    public function testGetAnyCreationDate(): void {
        static::assertNotFalse($expectedDateTime = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString = '2026-01-01T00:00:00+00:00'));
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:CreationDate' => $dateTimeString]))->getAnyCreationDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:CreateDate' => $dateTimeString]))->getAnyCreationDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xmp:CreateDate' => $dateTimeString]))->getAnyCreationDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xap:CreateDate' => $dateTimeString]))->getAnyCreationDate());
    }

    public function testGetAnyModifyDate(): void {
        static::assertNotFalse($expectedDateTime = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString = '2026-01-01T00:00:00+00:00'));
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:ModifyDate' => $dateTimeString]))->getAnyModifyDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:ModDate' => $dateTimeString]))->getAnyModifyDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xmp:ModifyDate' => $dateTimeString]))->getAnyModifyDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xap:ModifyDate' => $dateTimeString]))->getAnyModifyDate());
    }

    public function testGetAnyMetadataDate(): void {
        static::assertNotFalse($expectedDateTime = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString = '2026-01-01T00:00:00+00:00'));
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:MetadataDate' => $dateTimeString]))->getAnyMetadataDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xmp:MetadataDate' => $dateTimeString]))->getAnyMetadataDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xap:MetadataDate' => $dateTimeString]))->getAnyMetadataDate());
    }

    public function testGetOtherData(): void {
        static::assertNotFalse($expectedDateTime = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString = '2026-01-01T00:00:00+00:00'));

        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Producer' => 'foo']))->getPDFProducer());
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Author' => 'foo']))->getPDFAuthor());
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Creator' => 'foo']))->getPDFCreator());
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Title' => 'foo']))->getPDFTitle());
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Subject' => 'foo']))->getPDFSubject());
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:CreatorTool' => 'foo']))->getPDFCreatorTool());
        static::assertSame('foo', (new DocumentXMPMetadata(['pdf:Keywords' => 'foo']))->getPDFKeywords());
        static::assertTrue((new DocumentXMPMetadata(['pdf:Trapped' => 'true']))->getPDFTrapped());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:CreationDate' => $dateTimeString]))->getPDFCreationDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:CreateDate' => $dateTimeString]))->getPDFCreateDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:ModDate' => $dateTimeString]))->getPDFModDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:ModifyDate' => $dateTimeString]))->getPDFModifyDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['pdf:MetadataDate' => $dateTimeString]))->getPDFMetadataDate());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:language' => 'foo']))->getDCLanguage());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:creator' => 'foo']))->getDCCreator());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:title' => 'foo']))->getDCTitle());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:description' => 'foo']))->getDCDescription());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:format' => 'foo']))->getDCFormat());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:subject' => 'foo']))->getDCSubject());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:identifier' => 'foo']))->getDCIdentifier());
        static::assertSame('foo', (new DocumentXMPMetadata(['dc:publisher' => 'foo']))->getDCPublisher());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['dc:date' => $dateTimeString]))->getDCDate());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmp:Title' => 'foo']))->getXMPTitle());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xmp:CreateDate' => $dateTimeString]))->getXMPCreateDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xmp:ModifyDate' => $dateTimeString]))->getXMPModifyDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xmp:MetadataDate' => $dateTimeString]))->getXMPMetadataDate());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmp:CreatorTool' => 'foo']))->getXMPCreatorTool());
        static::assertSame(42, (new DocumentXMPMetadata(['xmpMM:VersionID' => '42']))->getXMPMMVersionId());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmpMM:DocumentID' => 'foo']))->getXMPMMDocumentId());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmpMM:OriginalDocumentID' => 'foo']))->getXMPMMOriginalDocumentId());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmpMM:InstanceID' => 'foo']))->getXMPMMInstanceId());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmpMM:RenditionClass' => 'foo']))->getXMPMMRenditionClass());
        static::assertSame('foo', (new DocumentXMPMetadata(['xmpMM:Subject' => 'foo']))->getXMPMMSubject());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xap:CreateDate' => $dateTimeString]))->getXAPCreateDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xap:ModifyDate' => $dateTimeString]))->getXAPModifyDate());
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['xap:MetadataDate' => $dateTimeString]))->getXAPMetadataDate());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:Author' => 'foo']))->getXAPAuthor());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:Title' => 'foo']))->getXAPTitle());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:Description' => 'foo']))->getXAPDescription());
        static::assertSame('foo', (new DocumentXMPMetadata(['xap:CreatorTool' => 'foo']))->getXAPCreatorTool());
    }
}
