<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObjectContent;

use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\FilterNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Reference\ReferenceValue;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Security\EncryptionContext;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Exception\RuntimeException;
use PrinsFrank\PdfParser\Exception\ShouldNotHappenException;
use PrinsFrank\PdfParser\Stream\InMemoryStream;
use PrinsFrank\PdfParser\Stream\Stream;

use function is_string;
use function sprintf;

/** @internal */
class CompressedObjectContentParser {
    /**
     * @param Stream|Document $context the document (or stream during parsing) that is currently being parsed
     * @throws PdfParserException
     * @return Stream with content in binary format
     */
    public static function parseBinary(?EncryptionContext $encryptionContext, Stream|Document $context, int $startPos, int $nrOfBytes, Dictionary $dictionary): Stream {
        $binaryStreamContent = ($context instanceof Document ? $context->stream : $context)->read($startPos, $nrOfBytes);
        if ($encryptionContext !== null
            && ($dictionary->getType() === TypeNameValue::METADATA && $context instanceof Document && ($context->getEncryptDictionary()?->isMetadataEncrypted() ?? true) === false) === false) {
            $binaryStreamContent = $encryptionContext->decryptStream($binaryStreamContent);
        }

        if (($filterType = $dictionary->getTypeForKey(DictionaryKey::FILTER)) === FilterNameValue::class) {
            $binaryStreamContent = ($dictionary->getValueForKey(DictionaryKey::FILTER, FilterNameValue::class) ?? throw new ShouldNotHappenException())
                ->decodeBinary($binaryStreamContent, $dictionary);
        } elseif ($filterType === ArrayValue::class) {
            foreach ($dictionary->getValueForKey(DictionaryKey::FILTER, ArrayValue::class)->value ?? throw new ShouldNotHappenException() as $filterValue) {
                if (is_string($filterValue) === false || ($filter = FilterNameValue::tryFrom(ltrim($filterValue, '/'))) === null) {
                    throw new ParseFailureException('An item in the filter array could not be parsed as a filter');
                }

                $binaryStreamContent = $filter
                    ->decodeBinary($binaryStreamContent, $dictionary);
            }
        } elseif ($filterType === ReferenceValue::class) {
            if (!$context instanceof Document) {
                throw new ParseFailureException('Filter reference is only supported in a Document');
            }

            $filter = $dictionary->getObjectForReference(DictionaryKey::FILTER) ?? throw new ParseFailureException('Unable to retrieve filter object');
            if (($filterArray = ArrayValue::fromValue($filter->getContent()->toString())) instanceof ArrayValue === false) {
                throw new ParseFailureException('Filter object is not an array');
            }

            foreach ($filterArray->value as $filterValue) {
                if (is_string($filterValue) === false || ($filter = FilterNameValue::tryFrom(ltrim($filterValue, '/'))) === null) {
                    throw new ParseFailureException('An item in the filter array could not be parsed as a filter');
                }

                $binaryStreamContent = $filter
                    ->decodeBinary($binaryStreamContent, $dictionary);
            }
        } elseif ($filterType !== null) {
            throw new RuntimeException(sprintf('Expected filter to be a FilterNameValue or ArrayValue, got %s', $filterType));
        }

        return new InMemoryStream($binaryStreamContent);
    }
}
