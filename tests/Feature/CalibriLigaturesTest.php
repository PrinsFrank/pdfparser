<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Feature;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\PdfParser;

use function count;
use function sprintf;
use function strlen;

#[CoversNothing]
class CalibriLigaturesTest extends TestCase {
    public function testLigatureMappedToUnknownCharacterIsReplacedInCalibri(): void {
        static::assertSame('nation', $this->getTextWithBaseFont('LCBSBC+Calibri'));
    }

    public function testLigatureMappedToUnknownCharacterIsKeptInOtherFonts(): void {
        static::assertSame("na\u{FFFD}on", $this->getTextWithBaseFont('LCBSBC+Cambria'));
    }

    private function getTextWithBaseFont(string $baseFont): string {
        $content = 'BT /F1 12 Tf 72 700 Td <01760102019F017D0176> Tj ET';
        $toUnicodeCMap = implode("\n", [
            'begincmap',
            '1 begincodespacerange',
            '<0000> <FFFF>',
            'endcodespacerange',
            '4 beginbfchar',
            '<0102> <0061>',
            '<0176> <006E>',
            '<017D> <006F>',
            '<019F> <FFFD>',
            'endbfchar',
            'endcmap',
        ]);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [ 3 0 R ] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [ 0 0 612 792 ] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($content), $content),
            sprintf('<< /Type /Font /Subtype /Type0 /BaseFont /%s /Encoding /Identity-H /DescendantFonts [ 6 0 R ] /ToUnicode 7 0 R >>', $baseFont),
            sprintf('<< /Type /Font /Subtype /CIDFontType2 /BaseFont /%s /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /DW 500 >>', $baseFont),
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($toUnicodeCMap), $toUnicodeCMap),
        ];

        $pdf = "%PDF-1.4\n";
        $crossReferenceEntries = "0000000000 65535 f \n";
        foreach ($objects as $index => $object) {
            $crossReferenceEntries .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $index + 1, $object);
        }

        $size = count($objects) + 1;
        $pdf .= sprintf("xref\n0 %d\n%strailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF", $size, $crossReferenceEntries, $size, strlen($pdf));

        return (new PdfParser())
            ->parseString($pdf)
            ->getText();
    }
}
