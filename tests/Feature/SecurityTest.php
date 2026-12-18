<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Feature;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\PdfParser;
use PrinsFrank\PdfParser\Stream\InMemoryStream;
use AssertionError;

#[CoversNothing]
class SecurityTest extends TestCase {
    public function testDictionaryGetValueForKeyThrowsWhenMaximumResolutionCountExceeded(): void {
        $document = (new PdfParser())->parse(
            new InMemoryStream(
                <<<PDF
                %PDF-1.5
                1 0 obj<< /A 2 0 R >>endobj
                2 0 obj3 0 Rendobj
                3 0 obj4 0 Rendobj
                4 0 obj5 0 Rendobj
                5 0 obj6 0 Rendobj
                6 0 obj7 0 Rendobj
                7 0 obj8 0 Rendobj
                8 0 obj9 0 Rendobj
                9 0 obj10 0 Rendobj
                10 0 obj11 0 Rendobj
                11 0 obj42endobj
                xref
                0 51
                0000000000 65535 f
                0000000001 00000 n
                trailer
                << >>
                startxref
                15
                %%EOF
                PDF,
            ),
        );

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Maximum object resolution count 10 for value exceeded');
        ($document->getObject(1) ?? throw new AssertionError())
            ->getDictionary()
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }

    public function testDictionaryGetValueForKeyThrowsWhenDictionaryReferencesItself(): void {
        $document = (new PdfParser())->parse(
            new InMemoryStream(
                <<<PDF
                %PDF-1.5
                1 0 obj<< /A 1 0 R >>endobj
                xref
                0 51
                0000000000 65535 f
                0000000001 00000 n
                trailer
                << >>
                startxref
                15
                %%EOF
                PDF,
            ),
        );

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Circular reference detected in dictionary value resolution, exiting to prevent OOM');
        ($document->getObject(1) ?? throw new AssertionError())
            ->getDictionary()
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }

    public function testDictionaryGetValueForKeyThrowsWhenDictionaryReferencesItselfIndirectly(): void {
        $document = (new PdfParser())->parse(
            new InMemoryStream(
                <<<PDF
                %PDF-1.5
                1 0 obj<< /A 2 0 R >>endobj
                2 0 obj3 0 Rendobj
                3 0 obj1 0 Rendobj
                xref
                0 51
                0000000000 65535 f
                0000000001 00000 n
                trailer
                << >>
                startxref
                15
                %%EOF
                PDF,
            ),
        );

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Circular reference detected in dictionary value resolution, exiting to prevent OOM');
        ($document->getObject(1) ?? throw new AssertionError())
            ->getDictionary()
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }

    public function testDictionaryGetValueForKeyThrowsWhenDictionaryChildReferencesItself(): void {
        $document = (new PdfParser())->parse(
            new InMemoryStream(
                <<<PDF
                %PDF-1.5
                1 0 obj<< /A 2 0 R >>endobj
                2 0 obj3 0 Rendobj
                3 0 obj2 0 Rendobj
                xref
                0 51
                0000000000 65535 f
                0000000001 00000 n
                trailer
                << >>
                startxref
                15
                %%EOF
                PDF,
            ),
        );

        $this->expectException(ParseFailureException::class);
        $this->expectExceptionMessage('Circular reference detected in dictionary value resolution, exiting to prevent OOM');
        ($document->getObject(1) ?? throw new AssertionError())
            ->getDictionary()
            ->getValueForKey(DictionaryKey::A, IntegerValue::class);
    }
}
