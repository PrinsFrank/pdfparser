<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Metadata;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * @phpstan-type XMPString string
 * @phpstan-type XMPSeq list<XMPString>
 * @phpstan-type XMPBag list<XMPString>
 * @phpstan-type XMPAlt array<XMPString, XMPString>
 * @phpstan-type XMPValue XMPString|XMPSeq|XMPBag|XMPAlt
 */
readonly class XMPMetadata {
    public const DEFAULT_LANGUAGE = 'x-default';

    /** @param array<string, XMPValue> $values */
    public function __construct(
        public array $values,
    ) {}

    public function hasValue(string $key): bool {
        return array_key_exists($key, $this->values);
    }

    /** @return XMPValue|null */
    public function getValue(string $key): string|array|null {
        return $this->values[$key] ?? null;
    }

    public function getStringValue(string $key, string $language = self::DEFAULT_LANGUAGE): ?string {
        if (($value = $this->getValue($key)) === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            if (count($value) !== 1) {
                return null;
            }

            return $value[0];
        }

        return $value[$language]
            ?? $value[self::DEFAULT_LANGUAGE]
            ?? null;
    }

    /** @return list<string> */
    public function getListValue(string $key): array {
        if (($value = $this->getValue($key)) === null) {
            return [];
        }

        if (is_string($value)) {
            return [$value];
        }

        return array_values($value);
    }

    public function getValueAsDate(string $key): ?DateTimeImmutable {
        if (($value = $this->getStringValue($key)) === null) {
            return null;
        }

        return ($dateTimeImmutable = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value)) !== false
            ? $dateTimeImmutable
            : null;
    }

    public function getPDFProducer(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:Producer', $language);
    }

    public function getPDFCreatorTool(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('pdf:CreatorTool', $language);
    }

    public function getPDFCreationDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('pdf:CreationDate');
    }

    public function getPDFModDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('pdf:ModDate');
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

    public function getXMPTitle(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xmp:title', $language);
    }

    public function getXMPCreateDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('xmp:CreateDate');
    }

    public function getXMPModifyDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('xmp:ModifyDate');
    }

    public function getXMPMetadataDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('xmp:MetadataDate');
    }

    public function getXMPCreatorTool(string $language = self::DEFAULT_LANGUAGE): ?string {
        return $this->getStringValue('xmp:CreatorTool', $language);
    }

    public function getXMPMMDocumentId(): ?string {
        return $this->getStringValue('xmpMM::DocumentID');
    }

    public function getXMPMMInstanceId(): ?string {
        return $this->getStringValue('xmpMM::InstanceID');
    }

    public function getXAPCreateDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('xap:CreateDate');
    }

    public function getXAPModifyDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('xap:ModifyDate');
    }

    public function getXAPMetadataDate(): ?DateTimeImmutable {
        return $this->getValueAsDate('xap:MetadataDate');
    }
}
