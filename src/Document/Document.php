<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document;

use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryCompressed;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Catalog;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\EncryptDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\InformationDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Page;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\XObject;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValueArray;
use PrinsFrank\PdfParser\Document\Generic\Character\WhitespaceCharacter;
use PrinsFrank\PdfParser\Document\Metadata\Content\DocumentXMPMetadata;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObjectParser;
use PrinsFrank\PdfParser\Document\Security\FileEncryptionKey;
use PrinsFrank\PdfParser\Document\Security\StandardSecurity;
use PrinsFrank\PdfParser\Document\Version\Version;
use PrinsFrank\PdfParser\Exception\AuthenticationFailedException;
use PrinsFrank\PdfParser\Exception\NotImplementedException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Exception\RuntimeException;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;
use PrinsFrank\PdfParser\Stream\Stream;

use function array_key_exists;
use function count;
use function sprintf;

/** @api */
class Document {
    /** @var list<Page> */
    private readonly array $pages;

    /** @var array<int, CompressedObject|UncompressedObject|null> */
    private array $objectCache = [];
    public readonly ?FileEncryptionKey $fileEncryptionKey;

    public function __construct(
        public readonly Stream $stream,
        public readonly Version $version,
        public readonly CrossReferenceSource $crossReferenceSource,
        public readonly ?StandardSecurity $security,
    ) {
        $this->fileEncryptionKey = $this->getFileEncryptionKeyFromSecurity($security);
    }

    private function getFileEncryptionKeyFromSecurity(?StandardSecurity $security): ?FileEncryptionKey {
        if (($encryptDictionary = $this->getEncryptDictionary()) === null) {
            return null;
        }

        if ($encryptDictionary->getSecurityHandler() === null) {
            throw new NotImplementedException('Empty security handler is not supported');
        }

        return ($security ?? new StandardSecurity())
            ->getFileEncryptionKey($encryptDictionary, $this->crossReferenceSource->getFirstId())
            ?? throw new AuthenticationFailedException(
                $security === null
                    ? 'Document could not be decrypted using default credentials, please supply an owner or user password'
                    : 'User and owner password are invalid, please supply valid credentials',
            );
    }

    /** @throws PdfParserException */
    public function getInformationDictionary(): ?InformationDictionary {
        $infoReference = $this->crossReferenceSource->getReferenceForKey(DictionaryKey::INFO);
        if ($infoReference === null) {
            return null;
        }

        return $this->getObject($infoReference->objectNumber)
            ?->getDictionary(InformationDictionary::class);
    }

    public function getEncryptDictionary(): ?EncryptDictionary {
        $infoReference = $this->crossReferenceSource->getReferenceForKey(DictionaryKey::ENCRYPT);
        if ($infoReference === null) {
            return null;
        }

        return $this->getObject($infoReference->objectNumber)
            ?->getDictionary(EncryptDictionary::class);
    }

    /** @throws PdfParserException */
    public function getCatalog(): Catalog {
        $rootReference = $this->crossReferenceSource->getReferenceForKey(DictionaryKey::ROOT)
            ?? throw new ParseFailureException('Unable to locate root for document.');

        return ($this->getObject($rootReference->objectNumber) ?? throw new ParseFailureException(sprintf('Document references object %d as root, but object couln\'t be located', $rootReference->objectNumber)))
            ->getDictionary(Catalog::class);
    }

    public function getXMPMetadata(): ?DocumentXMPMetadata {
        return $this->getCatalog()
            ->getXMPMetadata();
    }

    /**
     * @throws PdfParserException
     * @return list<CompressedObject|UncompressedObject>
     */
    public function getObjectsByDictionaryKey(Dictionary $dictionary, DictionaryKey $dictionaryKey): array {
        $dictionaryValueType = $dictionary->getTypeForKey($dictionaryKey);
        if ($dictionaryValueType === ArrayValue::class && ($arrayValue = $dictionary->getValueForKey($dictionaryKey, ArrayValue::class)) !== null && $arrayValue->value === []) {
            return [];
        } if ($dictionaryValueType === ReferenceValue::class) {
            return [$this->getObject($dictionary->getValueForKey($dictionaryKey, ReferenceValue::class)->objectNumber ?? throw new ShouldNotHappenException('')) ?? throw new ParseFailureException('Unable to retrieve object')];
        } elseif ($dictionaryValueType === ReferenceValueArray::class) {
            return array_map(
                fn(ReferenceValue $referenceValue) => $this->getObject($referenceValue->objectNumber) ?? throw new ParseFailureException('Unable to retrieve object'),
                $dictionary->getValueForKey($dictionaryKey, ReferenceValueArray::class)->referenceValues ?? throw new ParseFailureException('Unable to resolve reference'),
            );
        }

        throw new ParseFailureException(sprintf('Dictionary value with key "%s" is of type "%s", expected referencevalue(array)', $dictionaryKey->name, $dictionaryValueType ?? 'null'));
    }

    public function getObject(int $objectNumber): CompressedObject|UncompressedObject|null {
        if (array_key_exists($objectNumber, $this->objectCache)) {
            return $this->objectCache[$objectNumber];
        }

        $crossReferenceEntry = $this->crossReferenceSource->getCrossReferenceEntry($objectNumber, $this);
        if ($crossReferenceEntry === null) {
            return null;
        }

        if ($crossReferenceEntry instanceof CrossReferenceEntryCompressed) {
            if ($crossReferenceEntry->storedInStreamWithObjectNumber === $objectNumber) {
                throw new ParseFailureException('Invalid crossReference entry, an object cannot contain itself');
            }

            $parentCrossReferenceEntry = $this->crossReferenceSource->getCrossReferenceEntry($crossReferenceEntry->storedInStreamWithObjectNumber, $this)
                ?? throw new RuntimeException(sprintf('Parent object for %d with number %d doesn\'t exist', $objectNumber, $crossReferenceEntry->storedInStreamWithObjectNumber));
            if ($parentCrossReferenceEntry instanceof CrossReferenceEntryCompressed) {
                throw new ParseFailureException(sprintf('Invalid cross reference entry for object %d, compressed object parent must be an uncompressed object stream', $objectNumber));
            }

            $parentObject = $this->objectCache[$crossReferenceEntry->storedInStreamWithObjectNumber]
                ??= UncompressedObjectParser::parseObject($parentCrossReferenceEntry, $crossReferenceEntry->storedInStreamWithObjectNumber, $this);
            if (!$parentObject instanceof UncompressedObject) {
                throw new ParseFailureException('Resolved parent object for compressed object stream must be an uncompressed object stream');
            }

            $objectItem = $parentObject->getCompressedObject($objectNumber);
        } else {
            $objectItem = UncompressedObjectParser::parseObject($crossReferenceEntry, $objectNumber, $this);
        }

        return $this->objectCache[$objectNumber] = $objectItem;
    }

    /** @throws PdfParserException */
    public function getPage(int $pageNumber): ?Page {
        return $this->getPages()[$pageNumber - 1] ?? null;
    }

    /** @throws PdfParserException */
    public function getNumberOfPages(): int {
        return count($this->getPages());
    }

    /**
     * @throws PdfParserException
     * @return list<Page>
     */
    public function getPages(): array {
        return $this->pages ??= $this->getCatalog()
            ->getPagesRoot()
            ->getPageItems();
    }

    /**
     * @param ?string $pageSeparator an optional string to put between text of different pages
     * @throws PdfParserException
     */
    public function getText(?string $pageSeparator = null): string {
        $text = '';
        foreach ($this->getPages() as $i => $page) {
            if ($i !== 0) {
                $text .= $pageSeparator !== null ? $pageSeparator : WhitespaceCharacter::LINE_FEED->value;
            }

            $text .= $page->getText();
        }

        return $text;
    }

    /**
     * @param ?string $pageSeparator an optional string to put between text of different pages
     * @throws PdfParserException
     */
    public function getMarkdown(?string $pageSeparator = null): string {
        $text = '';
        foreach ($this->getPages() as $i => $page) {
            if ($i !== 0) {
                $text .= $pageSeparator !== null ? $pageSeparator : str_repeat(WhitespaceCharacter::LINE_FEED->value, 2);
            }

            $text .= $page->getMarkdown();
        }

        return $text;
    }

    /**
     * @throws PdfParserException
     * @return list<XObject>
     */
    public function getImages(): array {
        $images = [];
        foreach ($this->getPages() as $page) {
            $images = [... $images, ...$page->getImages()];
        }

        return $images;
    }
}
