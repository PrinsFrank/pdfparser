<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Security;

use PrinsFrank\PdfParser\Document\Dictionary\Decorator\EncryptDictionary;

readonly class EncryptionContext {
    private string $objectEncryptionKey;

    public function __construct(
        private EncryptDictionary $encryptDictionary,
        private int $objectNumber,
        private int $generationNumber,
    ) {}

    public function getObjectEncryptionKey(): string {
        if (isset($this->objectEncryptionKey)) {
            return $this->objectEncryptionKey;
        }

        $fileEncryptionKey = $this->encryptDictionary->getFileEncryptionKey();
        return $this->objectEncryptionKey = substr(
            md5(
                $fileEncryptionKey->value
                . chr($this->objectNumber & 0xFF)
                . chr(($this->objectNumber >> 8) & 0xFF)
                . chr(($this->objectNumber >> 16) & 0xFF)
                . chr($this->generationNumber & 0xFF)
                . chr(($this->generationNumber >> 8) & 0xFF),
                true,
            ),
            0,
            min(strlen($fileEncryptionKey->value) + 5, 16),
        );
    }
}
