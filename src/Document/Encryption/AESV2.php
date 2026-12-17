<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Encryption;

use PrinsFrank\PdfParser\Exception\ParseFailureException;

use function extension_loaded;
use function strlen;

use const OPENSSL_RAW_DATA;

class AESV2 {
    public static function decrypt(string $content, string $aesObjectKey): string {
        if (extension_loaded('openssl') === false) {
            throw new ParseFailureException('For AES encrypted content the openssl php extension is required');
        }

        if (strlen($content) < 16) {
            throw new ParseFailureException('AES encrypted content should be longer than 16 bytes');
        }

        $iv = substr($content, 0, 16);
        $data = substr($content, 16);
        if ($data === '') {
            return '';
        }

        if (strlen($data) % 16 !== 0) {
            throw new ParseFailureException('AES encrypted content length should be divisible by 16 to be valid value');
        }

        $decryptedValue = openssl_decrypt(
            $data,
            'AES-128-CBC',
            $aesObjectKey,
            OPENSSL_RAW_DATA,
            $iv,
        );
        if ($decryptedValue === false) {
            throw new ParseFailureException('Unable to decrypt AES content');
        }

        return $decryptedValue;
    }
}
