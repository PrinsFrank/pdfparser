<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString;

use Override;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\DictionaryValue;
use PrinsFrank\PdfParser\Document\Encoding\PDFDocEncoding;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;

use function chr;
use function ord;
use function strlen;

readonly class LiteralStringValue implements DictionaryValue {
    public function __construct(
        public string $value,
    ) {}

    /** @throws ParseFailureException */
    public function getText(): string {
        $binaryValue = $this->getBinaryString();
        if (str_starts_with($binaryValue, "\xFE\xFF")) {
            return mb_convert_encoding(substr($binaryValue, 2), 'UTF-8', 'UTF-16BE');
        }

        if (str_starts_with($binaryValue, "\xFF\xFE")) {
            return mb_convert_encoding(substr($binaryValue, 2), 'UTF-8', 'UTF-16LE');
        }

        if (str_starts_with($binaryValue, "\xEF\xBB\xBF")) {
            return substr($binaryValue, 3);
        }

        return PDFDocEncoding::textToUnicode($binaryValue);
    }

    /** @throws ParseFailureException */
    public function getBinaryString(): string {
        $value = preg_replace(
            '/(?<!\\\\)((?:\\\\\\\\)*)\\\\(?:\r\n|\r|\n)/',
            '$1',
            $this->value,
        ) ?? throw new ShouldNotHappenException();

        $value = preg_replace_callback(
            '/(?<!\\\\)((?:\\\\\\\\)*)\\\\([0-7]{1,3})/',
            static fn(array $matches) => $matches[1] . chr((int) octdec($matches[2])),
            $value,
        ) ?? throw new ShouldNotHappenException();

        return preg_replace_callback(
            '/(\\\\+)([()\\\\nrtbf])/',
            static function (array $matches): string {
                $nrOfBackslashes = strlen($matches[1]);
                $decodedSlashes = str_repeat('\\', intdiv($nrOfBackslashes, 2));
                if ($nrOfBackslashes % 2 === 0) {
                    return $decodedSlashes . $matches[2];
                }

                return $decodedSlashes . match ($matches[2]) {
                    '(', ')', '\\' => $matches[2],
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    'b' => "\x08",
                    'f' => "\f",
                };
            },
            $value,
        ) ?? throw new ShouldNotHappenException();
    }

    /** @return list<int> */
    public function getBytes(): array {
        $codePoints = [];
        foreach (str_split($this->getBinaryString()) as $char) {
            $codePoints[] = ord($char);
        }

        return $codePoints;
    }

    #[Override]
    public static function fromValue(string $valueString): ?self {
        $valueString = trim($valueString);
        if (str_starts_with($valueString, '(') === false
            || str_ends_with($valueString, ')') === false) {
            return null;
        }

        return new self(substr($valueString, 1, -1));
    }
}
