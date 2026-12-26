<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Object\UncompressedObject;

use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Generic\Character\WhitespaceCharacter;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Stream\Stream;

use function count;
use function sprintf;

/** @internal */
class UncompressedObjectParser {
    public static function parseObject(CrossReferenceEntryInUseObject $crossReferenceEntry, int $objectNumber, Document $document): UncompressedObject {
        $startObj = $document->stream->firstPos(Marker::OBJ, $crossReferenceEntry->byteOffsetInDecodedStream, $document->stream->getSizeInBytes())
            ?? throw new ParseFailureException('Unable to locate start of object');
        $endObj = $document->stream->firstPos(Marker::END_OBJ, $startObj, $document->stream->getSizeInBytes())
            ?? throw new ParseFailureException('Unable to locate end of object');
        $endStream = $startStream = null;
        if (($startStreamMarkerPos = $document->stream->firstPos(Marker::STREAM, $startObj, $endObj)) !== null
            && self::getStartOfStreamContent($document->stream, $startStreamMarkerPos) !== null) {
            $startStream = $startStreamMarkerPos;
            $streamDictionary = DictionaryParser::parse(null, null, $document->stream, $startObj + Marker::OBJ->length(), $startStream - $startObj - Marker::OBJ->length());
            if ($streamDictionary->getTypeForKey(DictionaryKey::LENGTH) === IntegerValue::class) {
                $lengthValue = $streamDictionary->getValueForKey(DictionaryKey::LENGTH, IntegerValue::class)
                    ?? throw new ParseFailureException('Retrieving of length failed');
                $endStream = $document->stream->firstPos(Marker::END_STREAM, $startStream + $lengthValue->value, $document->stream->getSizeInBytes());
            }
            $endStream ??= $document->stream->firstPos(Marker::END_STREAM, $startStream, $document->stream->getSizeInBytes())
                ?? throw new ParseFailureException('Unable to locate end of stream');
            $endObj = $document->stream->firstPos(Marker::END_OBJ, $endStream, $document->stream->getSizeInBytes())
                ?? throw new ParseFailureException('Unable to locate end of object');
        }

        $objHeader = $document->stream->read($crossReferenceEntry->byteOffsetInDecodedStream, $startObj + Marker::OBJ->length() - $crossReferenceEntry->byteOffsetInDecodedStream);
        $objHeaderParts = explode(WhitespaceCharacter::SPACE->value, str_replace([WhitespaceCharacter::LINE_FEED->value], ' ', trim($objHeader)));
        if (count($objHeaderParts) !== 3 || (int) $objHeaderParts[0] !== $objectNumber || (int) $objHeaderParts[1] !== $crossReferenceEntry->generationNumber || $objHeaderParts[2] !== Marker::OBJ->value) {
            throw new ParseFailureException(sprintf('Expected "%d %d %s" on first line', $objectNumber, $crossReferenceEntry->generationNumber, Marker::OBJ->value));
        }

        return new UncompressedObject(
            $document,
            $objectNumber,
            $crossReferenceEntry->generationNumber,
            $crossReferenceEntry->byteOffsetInDecodedStream,
            $startObj,
            $startStream,
            $endStream,
            $endObj,
        );
    }

    public static function getStartOfStreamContent(Stream $stream, int $startStreamMarkerPos): ?int {
        $startStreamPos = $startStreamMarkerPos + Marker::STREAM->length();
        while (($whitespaceCharacter = WhitespaceCharacter::tryFrom($stream->read($startStreamPos, 1))) !== null) {
            $startStreamPos++;
            if ($whitespaceCharacter === WhitespaceCharacter::LINE_FEED) {
                return $startStreamPos;
            }

            if ($whitespaceCharacter === WhitespaceCharacter::CARRIAGE_RETURN) {
                return $stream->read($startStreamPos, 1) === WhitespaceCharacter::LINE_FEED->value ? $startStreamPos + 1 : $startStreamPos;
            }
        }

        return null;
    }
}
