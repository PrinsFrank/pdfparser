<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Metadata;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Metadata\XMPMetadata;

#[CoversClass(XMPMetadata::class)]
class XMPMetadataTest extends TestCase {
    public function testHasValue(): void {
        $XMPMetadata = new XMPMetadata(['foo' => 'bar']);
        static::assertTrue($XMPMetadata->hasValue('foo'));
        static::assertFalse($XMPMetadata->hasValue('bar'));
    }

    public function testGetValue(): void {
        $XMPMetadata = new XMPMetadata(['foo' => 'bar']);
        static::assertSame('bar', $XMPMetadata->getValue('foo'));
        static::assertNull($XMPMetadata->getValue('bar'));
    }

    public function testGetStringValue(): void {
        static::assertSame('bar', (new XMPMetadata(['foo' => 'bar']))->getStringValue('foo'));
        static::assertSame('bar', (new XMPMetadata(['foo' => ['bar']]))->getStringValue('foo'));
        static::assertSame('bar', (new XMPMetadata(['foo' => ['x-default' => 'bar']]))->getStringValue('foo'));
        static::assertSame('bar', (new XMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getStringValue('foo'));
        static::assertSame('boop', (new XMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getStringValue('foo', 'nl'));
        static::assertSame('bar', (new XMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getStringValue('foo', 'en'));

        static::assertNull((new XMPMetadata(['foo' => ['bar', 'boop']]))->getStringValue('foo'));
        static::assertNull((new XMPMetadata(['foo' => ['en' => 'bar', 'nl' => 'boop']]))->getStringValue('foo'));
    }

    public function testGetListValue(): void {
        static::assertSame(['bar'], (new XMPMetadata(['foo' => 'bar']))->getListValue('foo'));
        static::assertSame(['bar'], (new XMPMetadata(['foo' => ['bar']]))->getListValue('foo'));
        static::assertSame(['bar'], (new XMPMetadata(['foo' => ['x-default' => 'bar']]))->getListValue('foo'));
        static::assertSame(['bar', 'boop'], (new XMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getListValue('foo'));
    }

    public function testGetOtherData(): void {
        static::assertNotFalse($expectedDateTime = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $dateTimeString = '2026-01-01T00:00:00+00:00'));

        static::assertSame('foo', (new XMPMetadata(['pdf:Producer' => 'foo']))->getPDFProducer());
        static::assertSame('foo', (new XMPMetadata(['pdf:CreatorTool' => 'foo']))->getPDFCreatorTool());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['pdf:CreationDate' => $dateTimeString]))->getPDFCreationDate());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['pdf:ModDate' => $dateTimeString]))->getPDFModDate());
        static::assertSame('foo', (new XMPMetadata(['dc:language' => 'foo']))->getDCLanguage());
        static::assertSame('foo', (new XMPMetadata(['dc:creator' => 'foo']))->getDCCreator());
        static::assertSame('foo', (new XMPMetadata(['dc:title' => 'foo']))->getDCTitle());
        static::assertSame('foo', (new XMPMetadata(['dc:description' => 'foo']))->getDCDescription());
        static::assertSame('foo', (new XMPMetadata(['xmp:title' => 'foo']))->getXMPTitle());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['xmp:CreateDate' => $dateTimeString]))->getXMPCreateDate());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['xmp:ModifyDate' => $dateTimeString]))->getXMPModifyDate());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['xmp:MetadataDate' => $dateTimeString]))->getXMPMetadataDate());
        static::assertSame('foo', (new XMPMetadata(['xmp:CreatorTool' => 'foo']))->getXMPCreatorTool());
        static::assertSame('foo', (new XMPMetadata(['xmpMM::DocumentID' => 'foo']))->getXMPMMDocumentId());
        static::assertSame('foo', (new XMPMetadata(['xmpMM::InstanceID' => 'foo']))->getXMPMMInstanceId());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['xap:CreateDate' => $dateTimeString]))->getXAPCreateDate());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['xap:ModifyDate' => $dateTimeString]))->getXAPModifyDate());
        static::assertEquals($expectedDateTime, (new XMPMetadata(['xap:MetadataDate' => $dateTimeString]))->getXAPMetadataDate());
    }
}
