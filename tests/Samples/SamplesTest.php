<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Samples;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Security\StandardSecurity;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\PdfParser;
use PrinsFrank\PdfParser\Tests\Samples\Info\FileInfo;
use PrinsFrank\PdfParser\Tests\Samples\Info\SampleProvider;
use RuntimeException;
use TypeError;
use ValueError;

#[CoversNothing]
class SamplesTest extends TestCase {
    /** @throws TypeError|ValueError|RuntimeException */
    #[DataProviderExternal(SampleProvider::class, 'samples')]
    public function testSamples(FileInfo $fileInfo): void {
        $document = (new PdfParser())
            ->parseFile($fileInfo->pdfPath, security: new StandardSecurity($fileInfo->userPassword, $fileInfo->ownerPassword));

        static::assertSame(Version::from(number_format($fileInfo->version / 10, 1)), $document->version);
        if (($fileEncryptionKey = $document->getEncryptDictionary()?->getFileEncryptionKey()) !== null) {
            static::assertSame($fileInfo->fileEncryptionKey, $fileEncryptionKey->toHex());
        } else {
            static::assertNull($fileInfo->fileEncryptionKey);
        }

        static::assertSame($fileInfo->title, $document->getInformationDictionary()?->getTitle());
        static::assertSame($fileInfo->producer, $document->getInformationDictionary()?->getProducer());
        static::assertSame($fileInfo->author, $document->getInformationDictionary()?->getAuthor());
        static::assertSame($fileInfo->creator, $document->getInformationDictionary()?->getCreator());
        static::assertSame($fileInfo->subject, $document->getInformationDictionary()?->getSubject());
        static::assertSame($fileInfo->keywords, $document->getInformationDictionary()?->getKeywords());
        static::assertEquals($fileInfo->creationDate, $document->getInformationDictionary()?->getCreationDate());
        static::assertEquals($fileInfo->modificationDate, $document->getInformationDictionary()?->getModificationDate());
        static::assertSame(count($fileInfo->pages ?? []), $document->getNumberOfPages());
        foreach ($fileInfo->associatedFiles ?? [] as $index => $expectedAssociatedFile) {
            static::assertNotNull($associatedFile = $document->getCatalog()->getFileSpecifications()[$index]);
            static::assertSame($expectedAssociatedFile->fileSpecificationString, $associatedFile->getFileSpecificationString());
            $embeddedFile = $associatedFile->getEmbeddedFile();
            static::assertSame($expectedAssociatedFile->length, $embeddedFile?->getLength());
            static::assertSame($expectedAssociatedFile->size, $embeddedFile?->getSize());
            static::assertEquals($expectedAssociatedFile->creationDate, $embeddedFile?->getCreationDate());
            static::assertEquals($expectedAssociatedFile->modificationDate, $embeddedFile?->getModificationDate());
            self::assertSame(
                $expectedAssociatedFile->path !== null ? file_get_contents($expectedAssociatedFile->path) : '',
                $embeddedFile?->getContent()?->toString(),
            );
        }

        foreach ($fileInfo->pages ?? [] as $index => $expectedPage) {
            static::assertNotNull($page = $document->getPage($index + 1));
            static::assertSame(trim($expectedPage->text), trim($page->getText()));
            static::assertSame(trim($expectedPage->markdown), trim($page->getMarkdown()));
            foreach ($expectedPage->imagePaths as $imageIndex => $imagePath) {
                self::assertImage(
                    $imagePath,
                    $page->getImages()[$imageIndex]->getContent()->toString(),
                    sprintf('Page %d, image %d', $index, $imageIndex),
                );
            }
            foreach ($expectedPage->annotations as $annotationIndex => $annotation) {
                self::assertSame($annotation->subType, $page->getAnnotations()[$annotationIndex]->getSubType()?->value);
                self::assertSame($annotation->linkLocation, $page->getAnnotations()[$annotationIndex]->getLinkLocation()?->getText());
                self::assertSame($annotation->namedDestination, $page->getAnnotations()[$annotationIndex]->getNamedDestination()?->getText());
                self::assertSame($annotation->partialFieldName, $page->getAnnotations()[$annotationIndex]->getPartialFieldName());
                self::assertSame($annotation->alternativeFieldName, $page->getAnnotations()[$annotationIndex]->getAlternativeFieldName());
                self::assertSame($annotation->mappingName, $page->getAnnotations()[$annotationIndex]->getMappingName());
                self::assertSame($annotation->value, $page->getAnnotations()[$annotationIndex]->getValue());
            }
        }
    }

    /** @throws RuntimeException */
    private static function assertImage(string $expectedImagePath, string $actualImageContent, string $imageName): void {
        $expectedImageContent = file_get_contents($expectedImagePath);
        if ($expectedImageContent === false) {
            throw new RuntimeException(sprintf('Unable to load expected image "%s"', $expectedImagePath));
        }

        if (str_ends_with($expectedImagePath, '.tiff')) { // gd doesn't have support for tiff so we have to compare the raw content
            static::assertSame(
                $expectedImageContent,
                $actualImageContent,
                $imageName,
            );

            return;
        }

        if (($expectedImage = imagecreatefromstring($expectedImageContent)) === false) {
            throw new RuntimeException(sprintf('Unable to load expected image "%s"', $imageName));
        }

        if (($actualImage = imagecreatefromstring($actualImageContent)) === false) {
            throw new RuntimeException(sprintf('Unable to load actual image "%s"', $imageName));
        }

        ob_start();
        imagepng($expectedImage, null, 9);
        $normalizedExpected = ob_get_clean();

        ob_start();
        imagepng($actualImage, null, 9);
        $normalizedActual = ob_get_clean();

        static::assertSame(
            $normalizedExpected,
            $normalizedActual,
            $imageName,
        );
    }
}
