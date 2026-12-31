<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Font;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Font\CalibriLigatures;

#[CoversClass(CalibriLigatures::class)]
class CalibriLigaturesTest extends TestCase {
    #[DataProvider('calibriBaseFonts')]
    public function testFromBaseFont(string $baseFont): void {
        $ligatures = CalibriLigatures::fromBaseFont($baseFont);

        static::assertSame('ff', $ligatures[299] ?? null);
        static::assertSame('ft', $ligatures[332] ?? null);
        static::assertSame('ti', $ligatures[415] ?? null);
        static::assertSame('tt', $ligatures[425] ?? null);
        static::assertSame('tti', $ligatures[427] ?? null);
    }

    /** @return iterable<string, array{0: string}> */
    public static function calibriBaseFonts(): iterable {
        yield 'regular' => ['Calibri'];
        yield 'subset' => ['LCBSBC+Calibri'];
        yield 'bold italic' => ['LCBSBC+Calibri-BoldItalic'];
        yield 'light' => ['Calibri-Light'];
        yield 'comma separated style' => ['Calibri,Bold'];
    }

    public function testFromBaseFontReturnsNothingForOtherFonts(): void {
        static::assertSame([], CalibriLigatures::fromBaseFont(null));
        static::assertSame([], CalibriLigatures::fromBaseFont('LCBSBC+Cambria'));
        static::assertSame([], CalibriLigatures::fromBaseFont('NotCalibri'));
    }
}
