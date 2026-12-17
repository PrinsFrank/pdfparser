<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Samples\Info;

use RuntimeException;
use Symfony\Component\Yaml\Yaml;
use DateTimeImmutable;

use function dirname;
use function sprintf;

use const DIRECTORY_SEPARATOR;

class SampleProvider {
    /**
     * @throws RuntimeException
     * @return iterable<string, array{0: FileInfo}>
     */
    public static function samples(): iterable {
        $files = scandir($filesDir = dirname(__DIR__) . '/files');
        if ($files === false) {
            throw new RuntimeException();
        }

        foreach (array_diff($files, ['..', '.']) as $sampleName) {
            $sampleFolder = $filesDir . DIRECTORY_SEPARATOR . $sampleName;
            if (!file_exists($pdfPath = $sampleFolder . DIRECTORY_SEPARATOR . 'file.pdf')
                || !file_exists($contentsPath = $sampleFolder . DIRECTORY_SEPARATOR . 'contents.yml')) {
                throw new RuntimeException();
            }

            /** @var object{version: float, userPassword: ?string, ownerPassword: ?string, fileEncryptionKey: ?string, title: ?string, producer: ?string, author: ?string, creator: ?string, subject: ?string, keywords: ?string, creationDate: ?DateTimeImmutable, modificationDate: ?DateTimeImmutable, associatedFiles?: list<object{fileSpecificationString: string, embeddedFile: object{length: int, size: int, creationDate: DateTimeImmutable, modificationDate: DateTimeImmutable, path: string}}>, pages: list<object{text: string, markdown: string, images?: string[], annotations?: list<object{subType?: string, linkLocation?: string, namedDestination?: string, partialFieldName?: string, alternativeFieldName?: string, mappingName?: string, value?: string}>}>} $content */
            $content = Yaml::parseFile($contentsPath, Yaml::PARSE_OBJECT_FOR_MAP | Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE | Yaml::PARSE_DATETIME);
            yield $sampleName => [
                new FileInfo(
                    $pdfPath,
                    (int) ($content->version * 10),
                    $content->userPassword,
                    $content->ownerPassword,
                    $content->fileEncryptionKey,
                    $content->title,
                    $content->producer,
                    $content->author,
                    $content->creator,
                    $content->subject,
                    $content->keywords,
                    $content->creationDate,
                    $content->modificationDate,
                    array_map(
                        /** @param object{fileSpecificationString: string, embeddedFile: object{length: int, size: int, creationDate: DateTimeImmutable, modificationDate: DateTimeImmutable, path: string}} $associatedFile */
                        static fn(object $associatedFile) => new AssociatedFile(
                            $associatedFile->fileSpecificationString ?? null,
                            $associatedFile->embeddedFile->length ?? null,
                            $associatedFile->embeddedFile->size ?? null,
                            $associatedFile->embeddedFile->creationDate ?? null,
                            $associatedFile->embeddedFile->modificationDate ?? null,
                            isset($associatedFile->embeddedFile->path) ? sprintf('%s/embeddedFiles/%s', $sampleFolder, $associatedFile->embeddedFile->path) : null,
                        ),
                        $content->associatedFiles ?? [],
                    ),
                    array_map(
                        /** @param object{text: string, markdown: string, images?: string[], annotations?: list<object{subType?: string, linkLocation?: string, namedDestination?: string, partialFieldName?: string, alternativeFieldName?: string, mappingName?: string, value?: string}>} $page */
                        static fn(object $page) => new Page(
                            $page->text,
                            $page->markdown,
                            array_values(array_map(static fn(string $relativePath) => sprintf('%s/images/%s', $sampleFolder, $relativePath), $page->images ?? [])),
                            array_map(
                                /** @param object{subType?: string, linkLocation?: string, namedDestination?: string, partialFieldName?: string, alternativeFieldName?: string, mappingName?: string, value?: string} $annotation */
                                static fn(object $annotation) => new Annotation(
                                    $annotation->subType ?? null,
                                    $annotation->linkLocation ?? null,
                                    $annotation->namedDestination ?? null,
                                    $annotation->partialFieldName ?? null,
                                    $annotation->alternativeFieldName ?? null,
                                    $annotation->mappingName ?? null,
                                    $annotation->value ?? null,
                                ),
                                $page->annotations ?? [],
                            ),
                        ),
                        $content->pages,
                    ),
                ),
            ];
        }
    }
}
