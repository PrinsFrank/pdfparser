<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\CMap\ToUnicode;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\BFChar;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\CodeSpaceRange;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\ToUnicodeCMap;

#[CoversClass(ToUnicodeCMap::class)]
class ToUnicodeCMapTest extends TestCase {
    public function testUnknownCharacterReplacements(): void {
        $toUnicodeCMap = (new ToUnicodeCMap(
            [new CodeSpaceRange(0x0000, 0xFFFF)],
            2,
            new BFChar(0x0102, '0061'),
            new BFChar(0x012B, 'FB00'),
            new BFChar(0x019F, 'FFFD'),
            new BFChar(0x01A9, 'FFFD'),
        ))->setUnknownCharacterReplacements([0x0102 => 'x', 0x012B => 'ff', 0x019F => 'ti']);

        static::assertSame('ati', $toUnicodeCMap->textToUnicode("\x01\x02\x01\x9F"));
        static::assertSame("\u{FB00}", $toUnicodeCMap->textToUnicode("\x01\x2B"));
        static::assertSame("\u{FFFD}", $toUnicodeCMap->textToUnicode("\x01\xA9"));
    }
}
