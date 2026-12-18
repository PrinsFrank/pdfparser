<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Dictionary;

use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SubtypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

use function sprintf;

#[CoversClass(Dictionary::class)]
class DictionaryTest extends TestCase {
    public function testGetType(): void {
        static::assertSame(
            TypeNameValue::FILE_SPEC,
            (new Dictionary(null, [DictionaryKey::TYPE->value => TypeNameValue::FILE_SPEC]))
                ->getType(),
        );
    }

    public function testGetTypeReturnsTypeFromSubDictionary(): void {
        static::assertSame(
            TypeNameValue::FILE_SPEC,
            (new Dictionary(null, [DictionaryKey::TYPE->value => new Dictionary(null, [DictionaryKey::TYPE->value => TypeNameValue::FILE_SPEC])]))
                ->getType(),
        );
    }

    public function testGetSubType(): void {
        static::assertSame(
            SubtypeNameValue::FORM,
            (new Dictionary(null, [DictionaryKey::SUBTYPE->value => SubtypeNameValue::FORM]))
                ->getSubType(),
        );
    }

    public function testGetSubTypeWithNameObjectStringValue(): void {
        static::assertEquals(
            new NameObjectStringValue('/text/xml'),
            (new Dictionary(null, [DictionaryKey::SUBTYPE->value => new NameObjectStringValue('/text/xml')]))
                ->getSubType(),
        );
    }

    public function testGetSubTypeReturnsSubTypeFromSubDictionary(): void {
        static::assertSame(
            SubtypeNameValue::FORM,
            (new Dictionary(null, [DictionaryKey::SUBTYPE->value => new Dictionary(null, [DictionaryKey::SUBTYPE->value => SubtypeNameValue::FORM])]))
                ->getSubType(),
        );
    }

    public function testGetTypeForKey(): void {
        static::assertSame(
            IntegerValue::class,
            (new Dictionary(
                null,
                [DictionaryKey::A->value => new IntegerValue(42)],
            ))->getTypeForKey(DictionaryKey::A),
        );
        static::assertSame(
            IntegerValue::class,
            (new Dictionary(
                null,
                [(new NameObjectStringValue('Foo'))->value => new IntegerValue(42)],
            ))->getTypeForKey(new NameObjectStringValue('Foo')),
        );
        static::assertSame(
            IntegerValue::class,
            (new Dictionary(
                null,
                [DictionaryKey::A->value => new IntegerValue(42)],
            ))->getTypeForKey(new NameObjectStringValue('A')),
        );
        static::assertSame(
            IntegerValue::class,
            (new Dictionary(
                null,
                [(new NameObjectStringValue('A'))->value => new IntegerValue(42)],
            ))->getTypeForKey(DictionaryKey::A),
        );
    }

    public function testGetValueForKeyThrowsWhenMaximumResolutionCountExceeded(): void {
        $document = $this->createMock(Document::class);
        $obj1 = new UncompressedObject($document, 1, 0, 42, 43, null, null, 44);

        $obj2 = $this->createMock(UncompressedObject::class);
        $obj2->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('3 0 R'));

        $obj3 = $this->createMock(UncompressedObject::class);
        $obj3->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('4 0 R'));

        $obj4 = $this->createMock(UncompressedObject::class);
        $obj4->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('5 0 R'));

        $obj5 = $this->createMock(UncompressedObject::class);
        $obj5->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('6 0 R'));

        $obj6 = $this->createMock(UncompressedObject::class);
        $obj6->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('7 0 R'));

        $obj7 = $this->createMock(UncompressedObject::class);
        $obj7->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('8 0 R'));

        $obj8 = $this->createMock(UncompressedObject::class);
        $obj8->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('9 0 R'));

        $obj9 = $this->createMock(UncompressedObject::class);
        $obj9->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('10 0 R'));

        $obj10 = $this->createMock(UncompressedObject::class);
        $obj10->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('11 0 R'));

        $document->expects(self::exactly(9))
            ->method('getObject')
            ->willReturnCallback(static fn(int $objectId) => match ($objectId) {
                2 => $obj2,
                3 => $obj3,
                4 => $obj4,
                5 => $obj5,
                6 => $obj6,
                7 => $obj7,
                8 => $obj8,
                9 => $obj9,
                10 => $obj10,
                default => throw new Exception(sprintf('Unexpected id %d', $objectId)),
            });

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Maximum object resolution count 10 for value exceeded');
        (new Dictionary($obj1, ['A' => new ReferenceValue(2, 0)]))
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }

    public function testGetValueForKeyThrowsWhenDictionaryEntryReferencesItself(): void {
        $document = $this->createMock(Document::class);
        $obj1 = new UncompressedObject($document, 1, 0, 42, 43, null, null, 44);

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Circular reference detected in dictionary value resolution, exiting to prevent OOM');
        (new Dictionary($obj1, ['A' => new ReferenceValue(1, 0)]))
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }

    public function testGetValueForKeyThrowsWhenDictionaryEntryReferencesItselfIndirectly(): void {
        $document = $this->createMock(Document::class);
        $obj1 = new UncompressedObject($document, 1, 0, 42, 43, null, null, 44);

        $obj2 = $this->createMock(UncompressedObject::class);
        $obj2->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('3 0 R'));

        $obj3 = $this->createMock(UncompressedObject::class);
        $obj3->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('4 0 R'));

        $obj4 = $this->createMock(UncompressedObject::class);
        $obj4->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('1 0 R'));

        $document->expects(self::exactly(3))
            ->method('getObject')
            ->willReturnCallback(static fn(int $objectId) => match ($objectId) {
                2 => $obj2,
                3 => $obj3,
                4 => $obj4,
                default => throw new Exception(sprintf('Unexpected id %d', $objectId)),
            });

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Circular reference detected in dictionary value resolution, exiting to prevent OOM');
        (new Dictionary($obj1, ['A' => new ReferenceValue(2, 0)]))
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }

    public function testGetValueForKeyThrowsWhenDictionaryEntryReferencesOwnChild(): void {
        $document = $this->createMock(Document::class);
        $obj1 = new UncompressedObject($document, 1, 0, 42, 43, null, null, 44);

        $obj2 = $this->createMock(UncompressedObject::class);
        $obj2->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('3 0 R'));

        $obj3 = $this->createMock(UncompressedObject::class);
        $obj3->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('4 0 R'));

        $obj4 = $this->createMock(UncompressedObject::class);
        $obj4->expects(self::once())->method('getContent')->willReturn(new InMemoryStream('3 0 R'));

        $document->expects(self::exactly(3))
            ->method('getObject')
            ->willReturnCallback(static fn(int $objectId) => match ($objectId) {
                2 => $obj2,
                3 => $obj3,
                4 => $obj4,
                default => throw new Exception(sprintf('Unexpected id %d', $objectId)),
            });

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Circular reference detected in dictionary value resolution, exiting to prevent OOM');
        (new Dictionary($obj1, ['A' => new ReferenceValue(2, 0)]))
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }
}
