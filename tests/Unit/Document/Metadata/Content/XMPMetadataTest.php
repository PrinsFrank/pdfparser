<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Metadata\Content;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Metadata\Content\DocumentXMPMetadata;
use PrinsFrank\PdfParser\Document\Metadata\Content\XMPMetadata;
use DateTimeInterface;

#[CoversClass(XMPMetadata::class)]
class XMPMetadataTest extends TestCase {
    public function testHasValue(): void {
        $XMPMetadata = new DocumentXMPMetadata(['foo' => 'bar']);
        static::assertTrue($XMPMetadata->hasValue('foo'));
        static::assertFalse($XMPMetadata->hasValue('bar'));
    }

    public function testGetValue(): void {
        $XMPMetadata = new DocumentXMPMetadata(['foo' => 'bar']);
        static::assertSame('bar', $XMPMetadata->getValue('foo'));
        static::assertNull($XMPMetadata->getValue('bar'));
    }

    public function testGetStringValue(): void {
        static::assertSame('bar', (new DocumentXMPMetadata(['foo' => 'bar']))->getStringValue('foo'));
        static::assertSame('bar', (new DocumentXMPMetadata(['foo' => ['bar']]))->getStringValue('foo'));
        static::assertSame('bar', (new DocumentXMPMetadata(['foo' => ['x-default' => 'bar']]))->getStringValue('foo'));
        static::assertSame('bar', (new DocumentXMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getStringValue('foo'));
        static::assertSame('boop', (new DocumentXMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getStringValue('foo', 'nl'));
        static::assertSame('bar', (new DocumentXMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getStringValue('foo', 'en'));

        static::assertSame('bar, boop', (new DocumentXMPMetadata(['foo' => ['bar', 'boop']]))->getStringValue('foo'));
        static::assertNull((new DocumentXMPMetadata(['foo' => ['en' => 'bar', 'nl' => 'boop']]))->getStringValue('foo'));
    }

    public function testGetIntegerValue(): void {
        static::assertSame(1, (new DocumentXMPMetadata(['foo' => '1']))->getIntegerValue('foo'));
        static::assertSame(1, (new DocumentXMPMetadata(['foo' => ['1']]))->getIntegerValue('foo'));
        static::assertNull((new DocumentXMPMetadata([]))->getIntegerValue('foo'));
        static::assertNull((new DocumentXMPMetadata(['foo' => 'true']))->getIntegerValue('foo'));
    }

    public function testGetBooleanValue(): void {
        static::assertNull((new DocumentXMPMetadata([]))->getBooleanValue('foo'));
        static::assertTrue((new DocumentXMPMetadata(['foo' => 'true']))->getBooleanValue('foo'));
        static::assertFalse((new DocumentXMPMetadata(['foo' => 'false']))->getBooleanValue('foo'));
        static::assertTrue((new DocumentXMPMetadata(['foo' => '1']))->getBooleanValue('foo'));
        static::assertFalse((new DocumentXMPMetadata(['foo' => '0']))->getBooleanValue('foo'));
        static::assertTrue((new DocumentXMPMetadata(['foo' => ['1']]))->getBooleanValue('foo'));
        static::assertFalse((new DocumentXMPMetadata(['foo' => ['0']]))->getBooleanValue('foo'));
        static::assertNull((new DocumentXMPMetadata(['foo' => 'bar']))->getBooleanValue('foo'));
    }

    public function testGetListValue(): void {
        static::assertSame([], (new DocumentXMPMetadata([]))->getListValue('foo'));
        static::assertSame(['bar'], (new DocumentXMPMetadata(['foo' => 'bar']))->getListValue('foo'));
        static::assertSame(['bar'], (new DocumentXMPMetadata(['foo' => ['bar']]))->getListValue('foo'));
        static::assertSame(['bar'], (new DocumentXMPMetadata(['foo' => ['x-default' => 'bar']]))->getListValue('foo'));
        static::assertSame(['bar', 'boop'], (new DocumentXMPMetadata(['foo' => ['x-default' => 'bar', 'nl' => 'boop']]))->getListValue('foo'));
    }

    public function testGetValueAsDate(): void {
        static::assertNotFalse($expectedDateTime = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString = '2026-01-01T00:00:00+00:00'));

        static::assertNull((new DocumentXMPMetadata([]))->getDateValue('foo'));
        static::assertNull((new DocumentXMPMetadata(['foo' => 'bar']))->getDateValue('foo'));
        static::assertEquals($expectedDateTime, (new DocumentXMPMetadata(['foo' => $dateTimeString]))->getDateValue('foo'));
    }
}
