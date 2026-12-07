<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Metadata\Content;

use DateTimeImmutable;

readonly class DocumentXMPMetadata extends XMPMetadata {
    public function getAnyAuthor(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getPDFAuthor($language)
            ?? $this->getXAPAuthor($language);
    }

    public function getAnyCreator(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getPDFCreator($language)
            ?? $this->getDCCreator($language);
    }

    public function getAnyCreatorTool(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getPDFCreatorTool($language)
            ?? $this->getXMPCreatorTool($language)
            ?? $this->getXAPCreatorTool($language);
    }

    public function getAnyTitle(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getPDFTitle($language)
            ?? $this->getDCTitle($language)
            ?? $this->getXMPTitle($language)
            ?? $this->getXAPTitle($language);
    }

    public function getAnySubject(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getPDFSubject($language)
            ?? $this->getDCSubject($language)
            ?? $this->getXMPMMSubject($language);
    }

    public function getAnyDescription(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getDCDescription($language)
            ?? $this->getXAPDescription($language);
    }

    public function getAnyCreationDate(): ?DateTimeImmutable {
        return $this->getPDFCreationDate()
            ?? $this->getPDFCreateDate()
            ?? $this->getXMPCreateDate()
            ?? $this->getXAPCreateDate();
    }

    public function getAnyModifyDate(): ?DateTimeImmutable {
        return $this->getPDFModifyDate()
            ?? $this->getPDFModDate()
            ?? $this->getXMPModifyDate()
            ?? $this->getXAPModifyDate();
    }

    public function getAnyMetadataDate(): ?DateTimeImmutable {
        return $this->getPDFMetadataDate()
            ?? $this->getXMPMetadataDate()
            ?? $this->getXAPMetadataDate();
    }

    public function getPDFProducer(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Producer', $language);
    }

    public function getPDFAuthor(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Author', $language);
    }

    public function getPDFCreator(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Creator', $language);
    }

    public function getPDFTitle(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Title', $language);
    }

    public function getPDFSubject(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Subject', $language);
    }

    public function getPDFCreatorTool(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:CreatorTool', $language);
    }

    public function getPDFKeywords(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Keywords', $language);
    }

    public function getPDFTrapped(): ?bool {
        return $this->getBooleanValue('pdf:Trapped');
    }

    public function getPDFCreationDate(): ?DateTimeImmutable {
        return $this->getDateValue('pdf:CreationDate');
    }

    public function getPDFCreateDate(): ?DateTimeImmutable {
        return $this->getDateValue('pdf:CreateDate');
    }

    public function getPDFModDate(): ?DateTimeImmutable {
        return $this->getDateValue('pdf:ModDate');
    }

    public function getPDFModifyDate(): ?DateTimeImmutable {
        return $this->getDateValue('pdf:ModifyDate');
    }

    public function getPDFMetadataDate(): ?DateTimeImmutable {
        return $this->getDateValue('pdf:MetadataDate');
    }

    public function getDCLanguage(): ?string {
        return $this->getStringValue('dc:language');
    }

    public function getDCCreator(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:creator', $language);
    }

    public function getDCTitle(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:title', $language);
    }

    public function getDCDescription(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:description', $language);
    }

    public function getDCFormat(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:format', $language);
    }

    public function getDCSubject(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:subject', $language);
    }

    public function getDCIdentifier(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:identifier', $language);
    }

    public function getDCPublisher(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('dc:publisher', $language);
    }

    public function getDCDate(): ?DateTimeImmutable {
        return $this->getDateValue('dc:date');
    }

    public function getXMPTitle(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xmp:Title', $language);
    }

    public function getXMPCreateDate(): ?DateTimeImmutable {
        return $this->getDateValue('xmp:CreateDate');
    }

    public function getXMPModifyDate(): ?DateTimeImmutable {
        return $this->getDateValue('xmp:ModifyDate');
    }

    public function getXMPMetadataDate(): ?DateTimeImmutable {
        return $this->getDateValue('xmp:MetadataDate');
    }

    public function getXMPCreatorTool(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xmp:CreatorTool', $language);
    }

    public function getXMPMMVersionId(): ?int {
        return $this->getIntegerValue('xmpMM:VersionID');
    }

    public function getXMPMMDocumentId(): ?string {
        return $this->getStringValue('xmpMM:DocumentID');
    }

    public function getXMPMMOriginalDocumentId(): ?string {
        return $this->getStringValue('xmpMM:OriginalDocumentID');
    }

    public function getXMPMMInstanceId(): ?string {
        return $this->getStringValue('xmpMM:InstanceID');
    }

    public function getXMPMMRenditionClass(): ?string {
        return $this->getStringValue('xmpMM:RenditionClass');
    }

    public function getXMPMMSubject(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xmpMM:Subject', $language);
    }

    public function getXAPCreateDate(): ?DateTimeImmutable {
        return $this->getDateValue('xap:CreateDate');
    }

    public function getXAPModifyDate(): ?DateTimeImmutable {
        return $this->getDateValue('xap:ModifyDate');
    }

    public function getXAPMetadataDate(): ?DateTimeImmutable {
        return $this->getDateValue('xap:MetadataDate');
    }

    public function getXAPAuthor(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xap:Author', $language);
    }

    public function getXAPTitle(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xap:Title', $language);
    }

    public function getXAPDescription(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xap:Description', $language);
    }

    public function getXAPCreatorTool(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xap:CreatorTool', $language);
    }
}
