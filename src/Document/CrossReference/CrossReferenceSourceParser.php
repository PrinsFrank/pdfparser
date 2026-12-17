<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\CrossReference;

use PrinsFrank\PdfParser\Document\CrossReference\RawStream\ObjectPositionsFromRawStreamParser;
use PrinsFrank\PdfParser\Document\CrossReference\Source\CrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\RecoveredCrossReferenceSource;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\CrossReferenceSection;
use PrinsFrank\PdfParser\Document\CrossReference\Stream\CrossReferenceStreamParser;
use PrinsFrank\PdfParser\Document\CrossReference\Table\CrossReferenceTableParser;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Stream\Stream;

use function in_array;
use function sprintf;
use function strlen;

/** @internal */
class CrossReferenceSourceParser {
    /** @throws PdfParserException */
    public static function parse(Stream $stream): CrossReferenceSource {
        $eofMarkerPos = $stream->lastPos(Marker::EOF, 0)
            ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::EOF->value));
        $startXrefMarkerPos = $stream->lastPos(Marker::START_XREF, $stream->getSizeInBytes() - $eofMarkerPos)
            ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::START_XREF->value));
        $startByteOffset = $stream->getStartOfNextLine($startXrefMarkerPos, $stream->getSizeInBytes())
            ?? throw new ParseFailureException('Expected a carriage return or line feed after startxref marker, none found');
        $endByteOffset = $stream->getEndOfCurrentLine($startByteOffset, $stream->getSizeInBytes())
            ?? throw new ParseFailureException('Expected a carriage return or line feed after the byte offset, none found');

        $byteOffsetLastCrossReferenceSection = trim($stream->read($startByteOffset, $endByteOffset - $startByteOffset));
        if ($byteOffsetLastCrossReferenceSection !== (string) (int) $byteOffsetLastCrossReferenceSection) {
            throw new ParseFailureException('Invalid byte offset last crossReference section');
        }

        $byteOffsetLastCrossReferenceSection = (int) $byteOffsetLastCrossReferenceSection;
        if ($byteOffsetLastCrossReferenceSection > $stream->getSizeInBytes()) {
            throw new ParseFailureException(sprintf('Invalid byte offset: position of last crossReference section %d is greater than total size of stream %d. Should this be %d?', $byteOffsetLastCrossReferenceSection, $stream->getSizeInBytes(), $stream->lastPos(Marker::XREF, $stream->getSizeInBytes() - $startXrefMarkerPos) ?? $stream->lastPos(Marker::OBJ, $stream->getSizeInBytes() - $startXrefMarkerPos) ?? 0));
        }

        $crossReferenceSections = $byteOffsets = [];
        $hasMissingCrossReferenceSection = false;
        $currentCrossReferenceSection = self::parseSection($stream, $byteOffsetLastCrossReferenceSection);
        if ($currentCrossReferenceSection === null) {
            $hasMissingCrossReferenceSection = true;
        } else {
            $crossReferenceSections[] = $currentCrossReferenceSection;
            $byteOffsets[] = $byteOffsetLastCrossReferenceSection;
            while (($previous = $currentCrossReferenceSection->dictionary->getValueForKey(DictionaryKey::PREV, IntegerValue::class)) !== null && ($byteOffset = $previous->value) !== 0) {
                if (in_array($byteOffset, $byteOffsets, true)) {
                    break;
                }
                if (($currentCrossReferenceSection = self::parseSection($stream, $byteOffset)) === null) {
                    $hasMissingCrossReferenceSection = true;
                    break;
                }
                $byteOffsets[] = $byteOffset;
                $crossReferenceSections[] = $currentCrossReferenceSection;
            }
        }

        if ($hasMissingCrossReferenceSection) {
            $previousXrefMarkerPos = null;
            $offsetFromEnd = 0;
            while ($offsetFromEnd < $stream->getSizeInBytes()) {
                if (($startXrefMarkerPos = $stream->lastPos(Marker::START_XREF, $offsetFromEnd)) === null) {
                    break;
                }
                $offsetFromEnd = $stream->getSizeInBytes() - $startXrefMarkerPos;
                if (($xrefMarkerPos = $stream->lastPos(Marker::XREF, $offsetFromEnd)) === null) {
                    break;
                }
                if ($xrefMarkerPos === $previousXrefMarkerPos) {
                    break;
                }
                $previousXrefMarkerPos = $xrefMarkerPos;
                $offsetFromEnd = $stream->getSizeInBytes() - $xrefMarkerPos;
                if (in_array($xrefMarkerPos, $byteOffsets, true) === false) {
                    $crossReferenceSections[] = self::parseSection($stream, $xrefMarkerPos)
                        ?? throw new ParseFailureException('Recovered invalid xref section was still not readable');
                    $byteOffsets[] = $xrefMarkerPos;
                }
            }
        }

        if ($crossReferenceSections === []) {
            throw new ParseFailureException('Unable to recover any readable cross reference section');
        }

        $crossReferenceSource = new CrossReferenceSource(... $crossReferenceSections);
        if ($crossReferenceSource->hasInvalidByteOffset($stream)) {
            return new RecoveredCrossReferenceSource(
                ObjectPositionsFromRawStreamParser::parse($stream),
                ...$crossReferenceSections,
            );
        }

        return $crossReferenceSource;
    }

    /**
     * @param int $byteOffset is passed by reference to use the actual start byte offset, /Prev might be off by one which causes a circular reference
     * @throws PdfParserException
     */
    private static function parseSection(Stream $stream, int &$byteOffset): ?CrossReferenceSection {
        $eolPosByteOffset = $stream->getEndOfCurrentLine($byteOffset, $stream->getSizeInBytes()) ?? $byteOffset;
        $crossReferenceType = self::getCrossReferenceType($stream, $byteOffset, $eolPosByteOffset);
        if ($crossReferenceType === null) {
            $byteOffset = $stream->firstPos(Marker::XREF, $byteOffset, $byteOffset + 10) ?? $byteOffset;
            $eolPosByteOffset = $stream->getEndOfCurrentLine($byteOffset, $stream->getSizeInBytes()) ?? $byteOffset;
            $crossReferenceType = self::getCrossReferenceType($stream, $byteOffset, $eolPosByteOffset);
        }

        if ($crossReferenceType === null) {
            return null;
        }

        if ($crossReferenceType === CrossReferenceType::Table) {
            $endPosCrossReferenceSection = $stream->firstPos(Marker::START_XREF, $eolPosByteOffset, $stream->getSizeInBytes())
                ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::START_XREF->value));

            return CrossReferenceTableParser::parse($stream, $byteOffset, $endPosCrossReferenceSection - $byteOffset + Marker::START_XREF->length());
        }

        $objMarkerPos = $stream->firstPos(Marker::OBJ, $byteOffset, $stream->getSizeInBytes())
            ?? throw new ParseFailureException('"obj" marker was not found anymore, while this was verified to be a crossReferenceStream. This should never happen.');
        $startOfDictionary = $objMarkerPos + strlen(Marker::OBJ->value);
        $endPosCrossReferenceSection = $stream->firstPos(Marker::END_OBJ, $startOfDictionary, $stream->getSizeInBytes())
            ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::END_OBJ->value));

        return CrossReferenceStreamParser::parse($stream, $startOfDictionary, $endPosCrossReferenceSection - $startOfDictionary + Marker::END_OBJ->length());
    }

    private static function getCrossReferenceType(Stream $stream, int $byteOffsetLastCrossReferenceSection, int $byteOffsetEndOfCurrentLine): ?CrossReferenceType {
        if ($byteOffsetEndOfCurrentLine === $byteOffsetLastCrossReferenceSection) {
            return null;
        }

        $startCrossReferenceContent = trim($stream->read($byteOffsetLastCrossReferenceSection, $byteOffsetEndOfCurrentLine - $byteOffsetLastCrossReferenceSection));
        if ($startCrossReferenceContent === Marker::XREF->value) {
            return CrossReferenceType::Table;
        }

        if (preg_match('/^[0-9]*\s*[0-9]*\s*obj/', $startCrossReferenceContent) === 1) {
            return CrossReferenceType::Stream;
        }

        return null;
    }
}
