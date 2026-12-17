<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Object\CompressedObject;

use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Integer\IntegerValue;
use PrinsFrank\PdfParser\Document\Generic\Character\WhitespaceCharacter;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObjectContent\CompressedObjectContentParser;
use PrinsFrank\PdfParser\Document\Security\EncryptionContext;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Exception\RuntimeException;
use PrinsFrank\PdfParser\Stream\Stream;

use function sprintf;

/** @internal */
class CompressedObjectByteOffsetParser {
    /** @throws PdfParserException */
    public static function parse(Stream $stream, int $startOffsetObject, int $endOffsetObject, Dictionary $dictionary, ?EncryptionContext $encryptionContext): CompressedObjectByteOffsets {
        $startStreamPos = $stream->getStartNextLineAfter(Marker::STREAM, $startOffsetObject, $endOffsetObject)
            ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::STREAM->value));
        if ($dictionary->getTypeForKey(DictionaryKey::LENGTH) === IntegerValue::class && ($lengthInteger = $dictionary->getValueForKey(DictionaryKey::LENGTH, IntegerValue::class)) !== null) {
            $length = $lengthInteger->value;
        } else {
            $endStreamPos = $stream->lastPos(Marker::END_STREAM, $stream->getSizeInBytes() - $endOffsetObject)
                ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', Marker::END_STREAM->value));
            $eolPos = $stream->getEndOfCurrentLine($endStreamPos - 1, $endOffsetObject)
                ?? throw new ParseFailureException(sprintf('Unable to locate marker %s', WhitespaceCharacter::LINE_FEED->value));
            $length = $eolPos - $startStreamPos;
        }

        $content = bin2hex(CompressedObjectContentParser::parseBinary($encryptionContext, $stream, $startStreamPos, $length, $dictionary)->toString());
        $first = $dictionary->getValueForKey(DictionaryKey::FIRST, IntegerValue::class)
            ?? throw new RuntimeException('Expected a dictionary entry for "First", none found');
        $buffer = '';
        $previousObjectNumber = null;
        $byteOffsets = [];
        foreach (str_split(substr($content, 0, $first->value * 2), 2) as $char) {
            $decodedChar = mb_chr((int) hexdec($char));
            if (WhitespaceCharacter::tryFrom($decodedChar) !== null) {
                if (trim($buffer) === '') {
                    continue;
                }

                if ($buffer !== (string) $numberInBuffer = (int) $buffer) {
                    throw new ParseFailureException('Number in buffer is not valid');
                }

                if ($previousObjectNumber !== null) {
                    $byteOffsets[$previousObjectNumber] = $numberInBuffer;
                    $previousObjectNumber = null;
                } else {
                    $previousObjectNumber = $numberInBuffer;
                }

                $buffer = '';
                continue;
            }

            $buffer .= $decodedChar;
        }

        return new CompressedObjectByteOffsets($byteOffsets);
    }
}
