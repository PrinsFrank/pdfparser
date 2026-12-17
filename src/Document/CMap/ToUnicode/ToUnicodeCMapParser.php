<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\CMap\ToUnicode;

use PrinsFrank\PdfParser\Document\Generic\Character\WhitespaceCharacter;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Stream\Stream;

use function is_int;
use function sprintf;
use function strlen;

use const PREG_SET_ORDER;

/** @internal */
class ToUnicodeCMapParser {
    /** @throws PdfParserException */
    public static function parse(Stream $stream, int $startOffset, int $nrOfBytes): ToUnicodeCMap {
        $beginCodeSpaceRangePos = $stream->firstPos(ToUnicodeCMapOperator::BeginCodeSpaceRange, $startOffset, $startOffset + $nrOfBytes)
            ?? throw new ParseFailureException(sprintf('Missing %s', ToUnicodeCMapOperator::BeginCodeSpaceRange->value));
        $beginCodeSpaceRangePos += strlen(ToUnicodeCMapOperator::BeginCodeSpaceRange->value);
        $endCodeSpaceRangePos = $stream->firstPos(ToUnicodeCMapOperator::EndCodeSpaceRange, $beginCodeSpaceRangePos, $startOffset + $nrOfBytes)
            ?? throw new ParseFailureException('No endCodeSpaceRange marker found');
        $codeSpaceRangeSectionString = $stream->read($beginCodeSpaceRangePos, $endCodeSpaceRangePos - $beginCodeSpaceRangePos);
        $codeSpaceRanges = [];
        $byteSize = null;
        foreach (explode("\n", $codeSpaceRangeSectionString) as $codeSpaceRangeSectionStringLine) {
            if (trim($codeSpaceRangeSectionStringLine) === '') {
                continue;
            }

            if (preg_match('/^\s*<\s*(?P<start>[0-9a-f]+[0-9a-f\s]*)>\s*<\s*(?P<end>[0-9a-f]+[0-9a-f\s]*)>\s*$/i', $codeSpaceRangeSectionStringLine, $matchesSpaceRange) !== 1) {
                throw new ParseFailureException('Unrecognized codespacerange format');
            }

            if (strlen($start = str_replace(WhitespaceCharacter::values(), '', $matchesSpaceRange['start'])) !== strlen($end = str_replace(WhitespaceCharacter::values(), '', ($matchesSpaceRange['end'])))) {
                throw new ParseFailureException(sprintf('Start(%s) and end(%s) of codespacerange don\'t have the same number of bytes', $start, $end));
            }

            if (($strlen = strlen($start)) % 2 !== 0 || !is_int($byteSizeRange = $strlen / 2) || $byteSizeRange === 0) {
                throw new ParseFailureException(sprintf('Codespaceranges must be an even number of hex digits, got %d', $strlen));
            }

            if ($byteSize !== null && $byteSizeRange !== $byteSize) {
                throw new ParseFailureException(sprintf('Byte size of codespaceranges is inconsistent, expected %d, got %d', $byteSize, $byteSizeRange));
            }

            $byteSize = $byteSizeRange;
            $codeSpaceRanges[] = new CodeSpaceRange((int) hexdec($start), (int) hexdec($end));
        }

        /** @var array<int, list<BFRange|BFChar>> $bfCharRangeInfo where the first index is used to track the position of the element in the CMap */
        $bfCharRangeInfo = [];
        $lastPos = $startOffset;
        while (($beginBFCharPos = $stream->firstPos(ToUnicodeCMapOperator::BeginBFChar, $lastPos, $startOffset + $nrOfBytes)) !== null) {
            $beginBFCharPos += strlen(ToUnicodeCMapOperator::BeginBFChar->value);
            $endBFCharPos = $stream->firstPos(ToUnicodeCMapOperator::EndBFChar, $beginBFCharPos, $startOffset + $nrOfBytes)
                ?? throw new ParseFailureException('No endbfchar marker found');
            if (preg_match_all('/\s*<(?P<source>[^>]+)>\s*<(?P<destination>[^>]+)>\s*/', $stream->read($beginBFCharPos, $endBFCharPos - $beginBFCharPos), $matchesBFChar, PREG_SET_ORDER) === false) {
                throw new ParseFailureException('An error occurred during parsing of bfChar');
            }

            foreach ($matchesBFChar as $matchBFChar) {
                $bfCharRangeInfo[$beginBFCharPos][] = new BFChar((int) hexdec(str_replace(WhitespaceCharacter::values(), '', $matchBFChar['source'])), str_replace(WhitespaceCharacter::values(), '', $matchBFChar['destination']));
            }
            $lastPos = $endBFCharPos;
        }

        $lastPos = $startOffset;
        while (($beginBFRangePos = $stream->firstPos(ToUnicodeCMapOperator::BeginBFRange, $lastPos, $startOffset + $nrOfBytes)) !== null) {
            $endBFRangePos = $stream->firstPos(ToUnicodeCMapOperator::EndBFRange, $beginBFRangePos, $startOffset + $nrOfBytes)
                ?? throw new ParseFailureException('No endbfrange marker found');
            if (preg_match_all('/\s*<(?P<start>[^>]+)>\s*<(?P<end>[^>]+)>\s*(?P<targetString>(<[^>]+>)|(\[\s*(<[^>]+>\s*)+\]))/', $stream->read($beginBFRangePos, $endBFRangePos - $beginBFRangePos), $matchesBFRange, PREG_SET_ORDER) === false) {
                throw new ParseFailureException('An error occurred during parsing of bfRange');
            }

            foreach ($matchesBFRange as $matchBFRange) {
                $targetString = trim($matchBFRange['targetString']);
                if (str_starts_with($targetString, '[') && str_ends_with($targetString, ']')) {
                    preg_match_all('/<\s*([^>]+)>/', $targetString, $hexMatches);
                    $targetValues = array_map(static fn(string $string) => str_replace(WhitespaceCharacter::values(), '', $string), $hexMatches[1]);
                } else {
                    $targetValues = [str_replace(WhitespaceCharacter::values(), '', rtrim(ltrim($targetString, '<'), '>'))];
                }

                $bfCharRangeInfo[$beginBFRangePos][] = new BFRange(
                    (int) hexdec(str_replace(WhitespaceCharacter::values(), '', rtrim(ltrim($matchBFRange['start'], '<'), '>'))),
                    (int) hexdec(str_replace(WhitespaceCharacter::values(), '', rtrim(ltrim($matchBFRange['end'], '<'), '>'))),
                    $targetValues,
                );
            }
            $lastPos = $endBFRangePos;
        }

        ksort($bfCharRangeInfo); // Make sure that Char and Range are in order they occur in the CMap
        return new ToUnicodeCMap(
            $codeSpaceRanges,
            $byteSize !== null ? $byteSize : 2,
            ...array_merge(...$bfCharRangeInfo),
        );
    }
}
