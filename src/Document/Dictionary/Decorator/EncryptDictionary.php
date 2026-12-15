<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\Decorator;

use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Boolean\BooleanValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\SecurityHandlerNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Security\SecurityAlgorithm;
use PrinsFrank\PdfParser\Document\Security\StandardSecurityHandlerRevision;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\RuntimeException;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;

/** @see 7.6.2 Application of encryption */
readonly class EncryptDictionary extends DecoratedDictionary {
    public function getSecurityHandler(): ?SecurityHandlerNameValue {
        $filterType = $this->getTypeForKey(DictionaryKey::FILTER);
        if ($filterType === null) {
            return null;
        }

        if ($filterType !== SecurityHandlerNameValue::class) {
            throw new RuntimeException('Unable to retrieve security handler for non-security handler dictionaries');
        }

        return $this->getValueForKey(DictionaryKey::FILTER, SecurityHandlerNameValue::class);
    }

    public function getLengthFileEncryptionKeyInBits(): ?int {
        $length = $this->getValueForKey(DictionaryKey::LENGTH, IntegerValue::class)?->value;
        if ($length !== null) {
            return $length;
        }

        if ($this->getSecurityAlgorithm() === SecurityAlgorithm::RC4_Or_AES_Key_length_40) {
            return 40;
        }

        return null;
    }

    public function getOwnerPasswordEntry(): string {
        $userPasswordEntryType = $this->getTypeForKey(DictionaryKey::O);
        if ($userPasswordEntryType !== LiteralStringValue::class
            && $userPasswordEntryType !== HexadecimalStringValue::class) {
            throw new ParseFailureException('Unrecognized O type');
        }

        $binaryString = $this->getValueForKey(DictionaryKey::O, $userPasswordEntryType)
            ?->getBinaryString()
            ?? throw new ShouldNotHappenException();

        $revision = $this->getStandardSecurityHandlerRevision();
        if ($revision->value <= 4) {
            return substr(str_pad($binaryString, 32, "\x00"), 0, 32);
        }

        if ($revision === StandardSecurityHandlerRevision::v6) {
            if (strlen($binaryString) === 48) {
                return $binaryString;
            }

            if (strlen($binaryString) > 48 && trim(substr($binaryString, 48), "\x00") === '') {
                return substr($binaryString, 0, 48);
            }

            throw new ParseFailureException(sprintf('Invalid owner password entry for revision 6, expected 48 bytes, got %d', strlen($binaryString)));
        }

        throw new ParseFailureException(sprintf('Unsupported standard security handler revision %d', $revision->value));
    }

    public function getUserPasswordEntry(): string {
        $userPasswordEntryType = $this->getTypeForKey(DictionaryKey::U);
        if ($userPasswordEntryType !== LiteralStringValue::class
            && $userPasswordEntryType !== HexadecimalStringValue::class) {
            throw new ParseFailureException('Unrecognized U type');
        }

        $binaryString = $this->getValueForKey(DictionaryKey::U, $userPasswordEntryType)
            ?->getBinaryString()
            ?? throw new ShouldNotHappenException();

        $revision = $this->getStandardSecurityHandlerRevision();
        if ($revision->value <= 4) {
            return substr(str_pad($binaryString, 32, "\x00"), 0, 32);
        }

        if ($revision === StandardSecurityHandlerRevision::v6) {
            if (strlen($binaryString) === 48) {
                return $binaryString;
            }

            if (strlen($binaryString) > 48 && trim(substr($binaryString, 48), "\x00") === '') {
                return substr($binaryString, 0, 48);
            }

            throw new ParseFailureException(sprintf('Invalid user password entry for revision 6, expected 48 bytes, got %d', strlen($binaryString)));
        }

        throw new ParseFailureException(sprintf('Unsupported standard security handler revision %d', $revision->value));
    }

    public function getPValue(): int {
        return $this->getValueForKey(DictionaryKey::P, IntegerValue::class)
            ->value
            ?? throw new ParseFailureException('Unable to retrieve p value');
    }

    public function getSecurityAlgorithm(): ?SecurityAlgorithm {
        return $this->getValueForKey(DictionaryKey::V, SecurityAlgorithm::class);
    }

    public function getStandardSecurityHandlerRevision(): StandardSecurityHandlerRevision {
        return $this->getValueForKey(DictionaryKey::R, StandardSecurityHandlerRevision::class)
            ?? throw new ParseFailureException('Unable to retrieve standard security handler revision');
    }

    public function isMetadataEncrypted(): bool {
        $encryptMetadata = $this->getValueForKey(DictionaryKey::ENCRYPT_METADATA, BooleanValue::class);

        return $encryptMetadata === null || $encryptMetadata->value; // If key is not present, assume encrypted metadata
    }

    public function getCryptFilterDictionary(): ?Dictionary {
        return $this->getSubDictionary(DictionaryKey::CF);
    }

    public function getFilterDictionary(NameObjectStringValue $filter): ?Dictionary {
        if (($cryptFilterDictionary = $this->getCryptFilterDictionary()) === null
            || $cryptFilterDictionary->getTypeForKey($filter) !== Dictionary::class) {
            return null;
        }

        return $cryptFilterDictionary->getValueForKey($filter, Dictionary::class);
    }

    public function getUserEncryptionKeyEntry(): string {
        $keyType = $this->getTypeForKey(DictionaryKey::UE);
        if ($keyType !== LiteralStringValue::class
            && $keyType !== HexadecimalStringValue::class) {
            throw new ParseFailureException('Unrecognized UE type');
        }

        $binaryString = $this->getValueForKey(DictionaryKey::UE, $keyType)
            ?->getBinaryString()
            ?? throw new ShouldNotHappenException();
        if (strlen($binaryString) !== 32) {
            throw new ParseFailureException('User encryption key is of invalid length');
        }

        return $binaryString;
    }

    public function getOwnerEncryptionKeyEntry(): string {
        $keyType = $this->getTypeForKey(DictionaryKey::OE);
        if ($keyType !== LiteralStringValue::class
            && $keyType !== HexadecimalStringValue::class) {
            throw new ParseFailureException('Enrecognized OE type');
        }

        $binaryString = $this->getValueForKey(DictionaryKey::OE, $keyType)
            ?->getBinaryString()
            ?? throw new ShouldNotHappenException();
        if (strlen($binaryString) !== 32) {
            throw new ParseFailureException('Owner encryption key is of invalid length');
        }

        return $binaryString;
    }

    public function getPermsEntry(): string {
        $keyType = $this->getTypeForKey(DictionaryKey::PERMS);
        if ($keyType !== LiteralStringValue::class
            && $keyType !== HexadecimalStringValue::class) {
            throw new ParseFailureException('Unrecognized Perms type');
        }

        $binaryString = $this->getValueForKey(DictionaryKey::PERMS, $keyType)
            ?->getBinaryString()
            ?? throw new ShouldNotHappenException();
        if (strlen($binaryString) !== 16) {
            throw new ParseFailureException('Perms key is of invalid length');
        }

        return $binaryString;
    }
}
