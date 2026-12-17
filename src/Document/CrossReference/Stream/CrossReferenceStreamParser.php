<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\CrossReference\Stream;

use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\CrossReferenceSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\CrossReferenceSubSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryCompressed;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryFreeObject;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\ArrayValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Array\CrossReferenceStreamByteSizes;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObjectContent\CompressedObjectContentParser;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Stream\Stream;

use function array_slice;
use function count;
use function gettype;
use function is_int;
use function sprintf;

/** @internal */
class CrossReferenceStreamParser {
    private const HEX_CHARS_IN_BYTE = 2;

    /**
     * @phpstan-assert int<0, max> $startPos
     * @phpstan-assert int<1, max> $nrOfBytes
     *
     * @throws PdfParserException
     */
    public static function parse(Stream $stream, int $startPos, int $nrOfBytes): CrossReferenceSection {
        $streamMarkerPos = $stream->firstPos(Marker::STREAM, $startPos, $startPos + $nrOfBytes)
            ?? throw new ParseFailureException('Unable to locate operator "stream"');

        $dictionary = DictionaryParser::parse(null, null, $stream, $startPos, $streamMarkerPos - $startPos);
        if ($dictionary->getType() !== TypeNameValue::X_REF) {
            throw new ParseFailureException('Expected stream of type xref');
        }

        $wValue = $dictionary->getValueForKey(DictionaryKey::W, CrossReferenceStreamByteSizes::class)
            ?? throw new ParseFailureException('Cross reference streams should have a dictionary entry for "W"');
        $startStream = $stream->getStartNextLineAfter(Marker::STREAM, $startPos, $startPos + $nrOfBytes)
            ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::STREAM->value));

        if (($length = $dictionary->getValueForKey(DictionaryKey::LENGTH, IntegerValue::class)?->value) === null) {
            $endStream = $stream->lastPos(Marker::END_STREAM, $stream->getSizeInBytes() - $startPos + $nrOfBytes);
            if ($endStream === null || $endStream > ($startPos + $nrOfBytes)) {
                throw new ParseFailureException(sprintf('Expected end of stream content marked by %s, none found', Marker::END_STREAM->value));
            }

            $length = $endStream - $startStream - 1;
        }

        /** @var list<int> $startObjNrOfItemsArray where all even items are the start object number and all odd items are the number of objects */
        $startObjNrOfItemsArray = $dictionary->getValueForKey(DictionaryKey::INDEX, ArrayValue::class)->value
            ?? [0, $dictionary->getValueForKey(DictionaryKey::SIZE, IntegerValue::class)->value ?? throw new ParseFailureException('Cross reference streams should have either an index or a size, neither was found')];

        if (count($startObjNrOfItemsArray) % 2 !== 0) {
            throw new ParseFailureException('Cross reference stream index should contain an even number of values');
        }

        $nrOfEntries = 0;
        foreach (array_chunk($startObjNrOfItemsArray, 2) as $startNrNrOfObjects) {
            $nrOfEntries += $startNrNrOfObjects[1];
        }

        $hexContent = bin2hex(CompressedObjectContentParser::parseBinary(null, $stream, $startStream, $length, $dictionary)->toString());
        $referenceRows = $wValue->getTotalLengthInBytes() === 0
            ? array_fill(0, $nrOfEntries, '')
            : str_split($hexContent, $wValue->getTotalLengthInBytes() * self::HEX_CHARS_IN_BYTE);

        if (count($referenceRows) !== $nrOfEntries) {
            throw new ParseFailureException('Nr of reference rows doesnt match the nr of expected entries');
        }

        $entries = [];
        foreach ($referenceRows as $referenceRow) {
            $field1 = $wValue->lengthRecord1InBytes === 0 ? 1 : hexdec(substr($referenceRow, 0, $wValue->lengthRecord1InBytes * self::HEX_CHARS_IN_BYTE));
            $field2 = $wValue->lengthRecord2InBytes === 0 ? 0 : hexdec(substr($referenceRow, $wValue->lengthRecord1InBytes * self::HEX_CHARS_IN_BYTE, $wValue->lengthRecord2InBytes * self::HEX_CHARS_IN_BYTE));
            $field3 = $wValue->lengthRecord3InBytes === 0 ? 0 : hexdec(substr($referenceRow, ($wValue->lengthRecord1InBytes + $wValue->lengthRecord2InBytes) * self::HEX_CHARS_IN_BYTE, $wValue->lengthRecord3InBytes * self::HEX_CHARS_IN_BYTE));
            if (!is_int($field1) || !is_int($field2) || !is_int($field3)) {
                throw new ParseFailureException(sprintf('Field 1, 2 and 3 in cross reference entries should be int, got %s, %s and %s', gettype($field1), gettype($field2), gettype($field3)));
            }

            $entries[] = match (CrossReferenceStreamType::tryFrom($field1)) {
                CrossReferenceStreamType::LINKED_LIST_FREE_OBJECT => new CrossReferenceEntryFreeObject($field2, $field3),
                CrossReferenceStreamType::UNCOMPRESSED_OBJECT => new CrossReferenceEntryInUseObject($field2, $field3),
                CrossReferenceStreamType::COMPRESSED_OBJECT => new CrossReferenceEntryCompressed($field2, $field3),
                default => throw new ParseFailureException(sprintf('Unrecognized CrossReferenceStream type %d', $field1)),
            };
        }

        $crossReferenceSubSections = [];
        foreach (array_chunk($startObjNrOfItemsArray, 2) as $startNrNrOfObjects) {
            /** @phpstan-ignore offsetAccess.notFound, offsetAccess.notFound */
            $crossReferenceSubSections[] = new CrossReferenceSubSection($startNrNrOfObjects[0], $startNrNrOfObjects[1], ... array_slice($entries, 0, $startNrNrOfObjects[1]));
            $entries = array_slice($entries, $startNrNrOfObjects[1]);
        }

        return new CrossReferenceSection($dictionary, ... $crossReferenceSubSections);
    }
}
