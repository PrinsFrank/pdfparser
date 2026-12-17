<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Metadata\Content;

use DateTimeImmutable;
use DateTimeInterface;

use function array_key_exists;
use function count;
use function is_string;

/**
 * @phpstan-type XMPString string
 * @phpstan-type XMPSeq list<XMPString>
 * @phpstan-type XMPBag list<XMPString>
 * @phpstan-type XMPAlt array<XMPString, XMPString>
 * @phpstan-type XMPValue XMPString|XMPSeq|XMPBag|XMPAlt
 */
abstract readonly class XMPMetadata {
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

    public function getStringValue(string $key, string $language = self::DEFAULT_LANGUAGE, string $separator = ', '): ?string {
        if (($value = $this->getValue($key)) === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            if (count($value) !== 1) {
                return implode($separator, $value);
            }

            return $value[0];
        }

        return $value[$language]
            ?? $value[self::DEFAULT_LANGUAGE]
            ?? null;
    }

    public function getIntegerValue(string $key): ?int {
        $value = $this->getStringValue($key);
        if ($value === null) {
            return null;
        }

        if ((string) ($intVal = (int) $value) === $value) {
            return $intVal;
        }

        return null;
    }

    public function getBooleanValue(string $key): ?bool {
        $value = $this->getStringValue($key);
        if ($value === 'true' || $value === '1') {
            return true;
        }
        if ($value === 'false' || $value === '0') {
            return false;
        }

        return null;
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

    public function getDateValue(string $key): ?DateTimeImmutable {
        if (($value = $this->getStringValue($key)) === null) {
            return null;
        }

        return ($dateTimeImmutable = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value)) !== false
            ? $dateTimeImmutable
            : null;
    }
}
