<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\CrossReference\Table;

use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\CrossReferenceSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\CrossReferenceSubSection;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryFreeObject;
use PrinsFrank\PdfParser\Document\CrossReference\Source\Section\SubSection\Entry\CrossReferenceEntryInUseObject;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Stream\Stream;

use function count;

/** @internal */
class CrossReferenceTableParser {
    /** @throws PdfParserException */
    public static function parse(Stream $stream, int $startPos, int $nrOfBytes): CrossReferenceSection {
        if ($stream->read($startPos, Marker::XREF->length()) !== Marker::XREF->value) {
            throw new ParseFailureException('Expected the byte offset of a cross reference table to point to the xref marker');
        } elseif ($stream->read($startPos + $nrOfBytes - Marker::START_XREF->length(), Marker::START_XREF->length()) !== Marker::START_XREF->value) {
            throw new ParseFailureException('Expected the byte offset of a cross reference table plus the nrOfBytes to point at the startxref marker');
        }

        $startNewLineAfterXrefMarker = $stream->getStartOfNextLine($startPos + Marker::XREF->length(), $startPos + 10)
            ?? throw new ParseFailureException('Unable to locate newline after xref');
        $startTrailerPos = $stream->firstPos(Marker::TRAILER, $startPos, $startPos + $nrOfBytes)
            ?? throw new ParseFailureException('Unable to locate trailer for crossReferenceTable');

        if (($tokens = preg_split('/\s+/', trim($stream->read($startNewLineAfterXrefMarker, $startTrailerPos - $startNewLineAfterXrefMarker)))) === false) {
            throw new ParseFailureException('Unable to split CrossReferenceTable records');
        }

        $firstObjectNumber = $nrOfEntries = null;
        $crossReferenceSubSections = $crossReferenceEntries = [];
        for ($nrOfTokens = count($tokens), $tokenOffset = 0; $tokenOffset < $nrOfTokens;) {
            $firstToken = $tokens[$tokenOffset];
            if (!isset($tokens[$tokenOffset + 1])) {
                throw new ParseFailureException('Invalid crossReference subsection');
            }

            $secondToken = $tokens[$tokenOffset + 1];
            if (isset($tokens[$tokenOffset + 2]) && (($thirdToken = $tokens[$tokenOffset + 2]) === 'f' || $thirdToken === 'n')) {
                $crossReferenceEntries[] = match (CrossReferenceTableInUseOrFree::tryFrom($thirdToken)) {
                    CrossReferenceTableInUseOrFree::IN_USE => new CrossReferenceEntryInUseObject((int) $firstToken, (int) $secondToken),
                    /** @phpstan-ignore match.alwaysTrue */
                    CrossReferenceTableInUseOrFree::FREE => new CrossReferenceEntryFreeObject((int) $firstToken, (int) $secondToken),
                    default => throw new ParseFailureException('Unrecognized crossReference table record type'),
                };
                $tokenOffset += 3;
                continue;
            }

            if ($firstObjectNumber !== null && $nrOfEntries !== null) {
                $crossReferenceSubSections[] = new CrossReferenceSubSection($firstObjectNumber, $nrOfEntries, ... $crossReferenceEntries); // Use previous objectNr and nrOfEntries
            }

            $crossReferenceEntries = [];
            $firstObjectNumber = (int) $firstToken;
            $nrOfEntries = (int) $secondToken;
            $tokenOffset += 2;
        }

        if ($firstObjectNumber !== null && $nrOfEntries !== null) {
            $crossReferenceSubSections[] = new CrossReferenceSubSection($firstObjectNumber, $nrOfEntries, ... $crossReferenceEntries);
        }

        return new CrossReferenceSection(
            DictionaryParser::parse(null, null, $stream, $startTrailerPos + Marker::TRAILER->length(), $nrOfBytes - ($startTrailerPos + Marker::TRAILER->length() - $startPos)),
            ... $crossReferenceSubSections,
        );
    }
}
