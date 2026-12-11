<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\CMap\ToUnicode;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\BFChar;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\BFRange;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\CodeSpaceRange;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\ToUnicodeCMap;
use PrinsFrank\PdfParser\Document\CMap\ToUnicode\ToUnicodeCMapParser;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

#[CoversClass(ToUnicodeCMapParser::class)]
class ToUnicodeCMapParserTest extends TestCase {
    /** Example 2 from 9.10.3 */
    public function testParseExample2(): void {
        $stream = new InMemoryStream(
            <<<EOD
            /CIDInit /ProcSet findresource begin
            12 dict begin
            begincmap
            /CIDSystemInfo
            << /Registry ( Adobe )
            /Ordering ( UCS )
            /Supplement 0
            >> def
            /CMapName /Adobe−Identity−UCS def
            /CMapType 2 def
            1 begincodespacerange
            < 0000 > < FFFF >
            endcodespacerange
            2 beginbfrange
            < 0000 > < 005E > < 0020 >
            < 005F > < 0061 > [ < 00660066 > < 00660069 > < 00660066006C > ]
            endbfrange
            1 beginbfchar
            <3A51> <D840DC3E>
            endbfchar
            endcmap
            CMapName currentdict /CMap defineresource pop
            end
            end
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [new CodeSpaceRange(0x0000, 0xFFFF)],
                2,
                new BFRange(0x0000, 0x005E, ['0020']),
                new BFRange(0x005F, 0x0061, ['00660066', '00660069', '00660066006C']),
                new BFChar(0x3A51, 'D840DC3E'),
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseToUnicodeCMapWithMultipleCodeSpaceRanges(): void {
        $stream = new InMemoryStream(
            <<<EOD
            begincmap
            1 begincodespacerange
            < 0000 > < BBBB >
            < DDDD > < FFFF >
            endcodespacerange
            endcmap
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [new CodeSpaceRange(0x0000, 0xBBBB), new CodeSpaceRange(0xDDDD, 0xFFFF)],
                2,
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseMultilineBFRange(): void {
        $stream = new InMemoryStream(
            <<<EOD
            begincmap
            1 begincodespacerange
            < 0000 > < FFFF >
            endcodespacerange
            1 beginbfrange
            <20><FB>[
            <0020><0021><0022><0023><0024><0025><0026><2019>]
            endbfrange
            endcmap
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [
                    new CodeSpaceRange(0x0000, 0xFFFF),
                ],
                2,
                new BFRange(32, 251, ['0020', '0021', '0022', '0023', '0024', '0025', '0026', '2019']),
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseBFCharWithWhitespaceInHexStrings(): void {
        $stream = new InMemoryStream(
            <<<EOD
            begincmap
            1 begincodespacerange
            <00 00> < FF FF >
            endcodespacerange
            1 beginbfchar
            <00 03> <0009 000d 0020 00a0>
            endbfchar
            endcmap
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [new CodeSpaceRange(0x0000, 0xFFFF)],
                2,
                new BFChar(0x0003, '0009000d002000a0'),
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseBFRangeWithWhitespaceInHexStrings(): void {
        $stream = new InMemoryStream(
            <<<EOD
            begincmap
            1 begincodespacerange
            < 0000 > < FFFF >
            endcodespacerange
            2 beginbfrange
            <00 20> <00 22> <00 41 00 42>
            <00 30> <00 31> [ <00 66 00 66> <00 66 00 69> ]
            endbfrange
            endcmap
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [new CodeSpaceRange(0x0000, 0xFFFF)],
                2,
                new BFRange(0x20, 0x22, ['00410042']),
                new BFRange(0x30, 0x31, ['00660066', '00660069']),
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseEmptyBFChar(): void {
        $stream = new InMemoryStream(
            <<<EOD
            begincmap
            1 begincodespacerange
            < 0000 > < FFFF >
            endcodespacerange
            0 beginbfchar
            endbfchar
            endcmap
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [
                    new CodeSpaceRange(0x0000, 0xFFFF),
                ],
                2,
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }

    public function testParseEmptyBFRange(): void {
        $stream = new InMemoryStream(
            <<<EOD
            begincmap
            1 begincodespacerange
            < 0000 > < FFFF >
            endcodespacerange
            0 beginbfrange
            endbfrange
            endcmap
            EOD,
        );
        static::assertEquals(
            new ToUnicodeCMap(
                [
                    new CodeSpaceRange(0x0000, 0xFFFF),
                ],
                2,
            ),
            ToUnicodeCMapParser::parse($stream, 0, $stream->getSizeInBytes()),
        );
    }
}
