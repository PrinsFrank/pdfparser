<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Encryption;

use PrinsFrank\PdfParser\Document\Security\FileEncryptionKey;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

class AESV3 {
    public static function decrypt(string $content, FileEncryptionKey $fileEncryptionKey): string {
        if (extension_loaded('openssl') === false) {
            throw new ParseFailureException('For AES encrypted content the openssl php extension is required');
        }

        if (($contentLength = strlen($content)) < 16) {
            throw new ParseFailureException('AES encrypted content should be longer than 16 bytes');
        }

        if ($contentLength % 16 !== 0) {
            throw new ParseFailureException('AES encrypted content length should be divisible by 16 to be valid value');
        }

        $decryptedValue = openssl_decrypt(
            substr($content, 16),
            'AES-256-CBC',
            $fileEncryptionKey->value,
            OPENSSL_RAW_DATA,
            substr($content, 0, 16),
        );
        if ($decryptedValue === false) {
            throw new ParseFailureException('Unable to decrypt AES content');
        }

        return $decryptedValue;
    }
}
