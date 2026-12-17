<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Security;

use PrinsFrank\PdfParser\Document\Dictionary\Decorator\EncryptDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\CFMNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Encryption\AESV2;
use PrinsFrank\PdfParser\Document\Encryption\AESV3;
use PrinsFrank\PdfParser\Document\Encryption\RC4;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

use function chr;
use function sprintf;
use function strlen;

readonly class EncryptionContext {
    private string $cachedRC4ObjectEncryptionKey;
    private string $cachedAESObjectEncryptionKey;

    public function __construct(
        private FileEncryptionKey $fileEncryptionKey,
        private EncryptDictionary $encryptDictionary,
        private int $objectNumber,
        private int $generationNumber,
    ) {}

    public function decryptStream(string $content): string {
        return $this->decrypt($content, DictionaryKey::STM_F);
    }

    public function decryptString(string $content): string {
        return $this->decrypt($content, DictionaryKey::STR_F);
    }

    public function decryptEmbeddedFile(string $content): string {
        return $this->decrypt($content, DictionaryKey::EFF);
    }

    /** @param DictionaryKey::STM_F|DictionaryKey::STR_F|DictionaryKey::EFF $filterKey */
    protected function decrypt(string $content, DictionaryKey $filterKey): string {
        if (($streamFilterType = $this->encryptDictionary->getTypeForKey($filterKey)) === null) {
            return RC4::crypt($this->getRC4ObjectEncryptionKey(), $content);
        }

        if ($streamFilterType !== NameObjectStringValue::class) {
            throw new ParseFailureException(sprintf('Unsupported value type %s for filter', $streamFilterType));
        }

        $filter = $this->encryptDictionary->getValueForKey($filterKey, NameObjectStringValue::class)
            ?? throw new ParseFailureException(sprintf('Unable to retrieve crypt filter for %s', $filterKey->value));
        if ($filter->value === 'Identity') {
            return $content;
        }

        $filterDictionary = $this->encryptDictionary->getFilterDictionary($filter)
            ?? throw new ParseFailureException(sprintf('Unable to resolve crypt filter %s', $filter->value));

        $cfmType = $filterDictionary->getTypeForKey(DictionaryKey::CFM);
        if ($cfmType !== null && $cfmType !== CFMNameValue::class) {
            throw new ParseFailureException(sprintf('Invalid CFM type %s', $cfmType));
        }

        return match ($filterDictionary->getValueForKey(DictionaryKey::CFM, CFMNameValue::class)) {
            CFMNameValue::None => $content,
            CFMNameValue::V2 => RC4::crypt($this->getRC4ObjectEncryptionKey(), $content),
            CFMNameValue::AESV2 => AESV2::decrypt($content, $this->getAESV2ObjectEncryptionKey()),
            CFMNameValue::AESV3 => AESV3::decrypt($content, $this->fileEncryptionKey),
            null => throw new ParseFailureException('CFMNameValue was empty, this should never happen'),
        };
    }

    protected function getRC4ObjectEncryptionKey(): string {
        if (isset($this->cachedRC4ObjectEncryptionKey)) {
            return $this->cachedRC4ObjectEncryptionKey;
        }

        return $this->cachedRC4ObjectEncryptionKey = substr(
            md5(
                $this->fileEncryptionKey->value
                . chr($this->objectNumber & 0xFF)
                . chr(($this->objectNumber >> 8) & 0xFF)
                . chr(($this->objectNumber >> 16) & 0xFF)
                . chr($this->generationNumber & 0xFF)
                . chr(($this->generationNumber >> 8) & 0xFF),
                true,
            ),
            0,
            min(strlen($this->fileEncryptionKey->value) + 5, 16),
        );
    }

    protected function getAESV2ObjectEncryptionKey(): string {
        if (isset($this->cachedAESObjectEncryptionKey)) {
            return $this->cachedAESObjectEncryptionKey;
        }

        return $this->cachedAESObjectEncryptionKey = substr(
            md5(
                $this->fileEncryptionKey->value
                . chr($this->objectNumber & 0xFF)
                . chr(($this->objectNumber >> 8) & 0xFF)
                . chr(($this->objectNumber >> 16) & 0xFF)
                . chr($this->generationNumber & 0xFF)
                . chr(($this->generationNumber >> 8) & 0xFF)
                . 'sAlT',
                true,
            ),
            0,
            16,
        );
    }
}
