<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Object\UncompressedObject;

use Override;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\DecoratedDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\GenericDictionary;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\Name\TypeNameValue;
use PrinsFrank\PdfParser\Document\Document;
use PrinsFrank\PdfParser\Document\Generic\Character\DelimiterCharacter;
use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObjectByteOffsetParser;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObjectByteOffsets;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObjectContent\CompressedObjectContentParser;
use PrinsFrank\PdfParser\Document\Object\ObjectItem;
use PrinsFrank\PdfParser\Document\Security\EncryptionContext;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\PdfParserException;
use PrinsFrank\PdfParser\Stream\FileStream;
use PrinsFrank\PdfParser\Stream\InMemoryStream;
use PrinsFrank\PdfParser\Stream\Stream;

use function in_array;

/** @api */
class UncompressedObject implements ObjectItem {
    /** @var array<class-string<DecoratedDictionary>, DecoratedDictionary> */
    private array $decoratorCache = [];
    private readonly Dictionary $dictionary;
    private readonly CompressedObjectByteOffsets $byteOffsets;

    public function __construct(
        public readonly Document $document,
        public readonly int $objectNumber,
        public readonly int $generationNumber,
        public readonly int $startOffset,
        public readonly int $startObjMarkerPos,
        public readonly ?int $startStreamMarkerPos,
        public readonly ?int $endStreamMarkerPos,
        public readonly int $endObjMarkerPos,
    ) {}

    /**
     * @template T of DecoratedDictionary
     * @param class-string<T> $decoratorFQN
     * @throws PdfParserException
     * @return T
     */
    #[Override]
    public function getDictionary(string $decoratorFQN = GenericDictionary::class): DecoratedDictionary {
        if (isset($this->decoratorCache[$decoratorFQN])) {
            /** @var T $decoratedDictionary */
            $decoratedDictionary = $this->decoratorCache[$decoratorFQN];

            return $decoratedDictionary;
        }

        if (isset($this->dictionary)) {
            return $this->decoratorCache[$decoratorFQN] = new $decoratorFQN($this->dictionary);
        }

        if (($startDictionaryPos = $this->document->stream->firstPos(DelimiterCharacter::LESS_THAN_SIGN, $this->startObjMarkerPos + Marker::OBJ->length(), $this->startStreamMarkerPos ?? $this->endObjMarkerPos)) === null) {
            return $this->decoratorCache[$decoratorFQN] = new $decoratorFQN($this->dictionary = new Dictionary($this, []));
        }

        $this->dictionary = DictionaryParser::parse(
            $this,
            $this->getEncryptionContext(),
            $this->document->stream,
            $startDictionaryPos,
            ($this->startStreamMarkerPos ?? $this->endObjMarkerPos) - $startDictionaryPos,
        );

        return $this->decoratorCache[$decoratorFQN] = new $decoratorFQN($this->dictionary);
    }

    public function getCompressedObject(int $objectNumber): CompressedObject {
        $byteOffsets = $this->getByteOffsets();
        $startByteOffset = $byteOffsets->getRelativeByteOffsetForObject($objectNumber)
            ?? throw new InvalidArgumentException('Compressed object does not exist in this uncompressed object');

        return new CompressedObject(
            $this->document,
            $objectNumber,
            $this,
            $startByteOffset,
            $byteOffsets->getNextRelativeByteOffset($startByteOffset),
        );
    }

    public function getByteOffsets(): CompressedObjectByteOffsets {
        if (isset($this->byteOffsets)) {
            return $this->byteOffsets;
        }

        $dictionary = $this->getDictionary();
        if ($dictionary->getType() !== TypeNameValue::OBJ_STM) {
            throw new ParseFailureException('Unable to get stream data from item that is not a stream');
        }

        return $this->byteOffsets = CompressedObjectByteOffsetParser::parse(
            $this->document->stream,
            $this->startOffset,
            $this->endObjMarkerPos + Marker::OBJ->length(),
            $dictionary->dictionary,
            $this->getEncryptionContext(),
        );
    }

    public function getEncryptionContext(): ?EncryptionContext {
        if (isset($this->document->fileEncryptionKey) === false  // isset instead of null check because while retrieving fileEncryptionKey we might need to parse dictionaries already
            || ($encryptDictionary = $this->document->getEncryptDictionary()) === null) {
            return null;
        }

        return new EncryptionContext(
            $this->document->fileEncryptionKey,
            $encryptDictionary,
            $this->objectNumber,
            $this->generationNumber,
        );
    }

    #[Override]
    public function getContent(array $recursionObjectNrsStack = []): Stream {
        if ($this->endStreamMarkerPos !== null && $this->startStreamMarkerPos !== null) {
            $startStreamPos = $this->startStreamMarkerPos + Marker::STREAM->length();
            if (in_array($nextChar = $this->document->stream->read($startStreamPos, 1), ["\r", "\n"], true)) {
                $startStreamPos++;
                if ($nextChar === "\r" && $this->document->stream->read($startStreamPos, 1) === "\n") {
                    $startStreamPos++;
                }
            }

            $endStreamPos = $this->endStreamMarkerPos;
            if ($startStreamPos !== $endStreamPos
                && in_array($previousChar = $this->document->stream->read($endStreamPos - 1, 1), ["\r", "\n"], true)) {
                $endStreamPos--;
                if ($previousChar === "\n" && $this->document->stream->read($endStreamPos - 1, 1) === "\r") {
                    $endStreamPos--;
                }
            }

            if ($startStreamPos === $endStreamPos) {
                return new InMemoryStream('');
            }

            return CompressedObjectContentParser::parseBinary(
                $this->getEncryptionContext(),
                $this->document,
                $startStreamPos,
                $endStreamPos - $startStreamPos,
                $this->getDictionary()->dictionary,
            );
        }

        $startContentPos = $this->startObjMarkerPos + Marker::OBJ->length();
        if (in_array($nextChar = $this->document->stream->read($startContentPos, 1), ["\r", "\n"], true)) {
            $startContentPos++;
            if ($nextChar === "\r" && $this->document->stream->read($startContentPos, 1) === "\n") {
                $startContentPos++;
            }
        }

        $endContentPos = $this->endObjMarkerPos;
        if ($startContentPos !== $endContentPos
            && in_array($previousChar = $this->document->stream->read($endContentPos - 1, 1), ["\r", "\n"], true)) {
            $endContentPos--;
            if ($previousChar === "\n" && $startContentPos !== $endContentPos && $this->document->stream->read($endContentPos - 1, 1) === "\r") {
                $endContentPos--;
            }
        }

        $streamLength = $endContentPos - $startContentPos;
        if ($streamLength === 0) {
            return new InMemoryStream('');
        }

        return FileStream::fromString($this->document->stream->read($startContentPos, $streamLength));
    }

    /**
     * @internal
     *
     * @return array<string, int|null>
     */
    public function __debugInfo(): array {
        return [
            'objectNumber' => $this->objectNumber,
            'generationNumber' => $this->generationNumber,
            'startOffset' => $this->startOffset,
            'startObjMarkerPos' => $this->startObjMarkerPos,
            'startStreamMarkerPos' => $this->startStreamMarkerPos,
            'endStreamMarkerPos' => $this->endStreamMarkerPos,
            'endObjMarkerPos' => $this->endObjMarkerPos,
        ];
    }
}
