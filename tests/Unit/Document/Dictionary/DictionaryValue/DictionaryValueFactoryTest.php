<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Dictionary\DictionaryValue;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValueFactory;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TabsNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Version\Version;

#[CoversClass(DictionaryValueFactory::class)]
class DictionaryValueFactoryTest extends TestCase {
    public function testFromKeyValuePair(): void {
        static::assertEquals(
            TabsNameValue::StructureOrder,
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, 'S'),
        );
        static::assertEquals(
            new LiteralStringValue('S'),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::TABS, '(S)'),
            'Bug in LibreOffice: https://bugs.documentfoundation.org/show_bug.cgi?id=155228',
        );
        static::assertEquals(
            Version::V1_5,
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::VERSION, '/1#2E5'),
            'Support for hex values in name objects, see #7.3.5',
        );
        static::assertEquals(
            new ReferenceValue(3, 0),
            DictionaryValueFactory::fromKeyValuePair(null, null, DictionaryKey::ROOT, '3' . PHP_EOL . '0' . PHP_EOL . 'R'),
        );
    }
}
