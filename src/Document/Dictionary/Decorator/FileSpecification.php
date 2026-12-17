<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Dictionary\Decorator;

use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;

use function in_array;

/** @see 7.11.3 File specification dictionaries */
readonly class FileSpecification extends DecoratedDictionary {
    public function getFileSpecificationString(): ?string {
        $ufType = $this->getTypeForKey(DictionaryKey::UF);
        if (in_array($ufType, [HexadecimalStringValue::class, LiteralStringValue::class, NameObjectStringValue::class], true)) {
            return $this->getStringValue(DictionaryKey::UF)
                ?->getText() ?? throw new ShouldNotHappenException();
        }

        $fType = $this->getTypeForKey(DictionaryKey::F);
        if (in_array($fType, [HexadecimalStringValue::class, LiteralStringValue::class, NameObjectStringValue::class], true)) {
            return $this->getStringValue(DictionaryKey::F)
                ?->getText() ?? throw new ShouldNotHappenException();
        }

        return null;
    }

    public function getEmbeddedFileStreamDictionary(): ?Dictionary {
        return $this->getSubDictionary(DictionaryKey::EF);
    }

    public function getEmbeddedFile(): ?EmbeddedFile {
        return $this->getEmbeddedFileStreamDictionary()
            ?->getObjectForReference(DictionaryKey::F)
            ?->getDictionary(EmbeddedFile::class);
    }
}
