<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Dictionary;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SubtypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;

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
}
