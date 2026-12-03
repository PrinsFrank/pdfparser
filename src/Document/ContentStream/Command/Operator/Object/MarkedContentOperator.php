<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object;

use Override;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithMarkedContentStack;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\MarkedContent;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryParser;
use PrinsFrank\PdfParser\Document\Generic\Character\DelimiterCharacter;
use PrinsFrank\PdfParser\Stream\InMemoryStream;

/**
 * @internal
 *
 * @specification Table 352 - Marked-content operators
 */
enum MarkedContentOperator: string implements InteractsWithMarkedContentStack {
    case Tag = 'MD';
    case TagProperties = 'DP';
    case BeginMarkedContent = 'BMC';
    case BeginMarkedContentWithProperties = 'BDC';
    case EndMarkedContent = 'EMC';

    #[Override]
    public function applyToMarkedContentStack(string $operands, array $markedContentStack): array {
        if ($this === MarkedContentOperator::BeginMarkedContentWithProperties) {
            $actualText = null;
            if ($operands !== ''
                && ($startDictionary = ($operandStream = new InMemoryStream($operands))->firstPos(DelimiterCharacter::LESS_THAN_SIGN, 0, $operandStream->getSizeInBytes())) !== null
                && ($dictionary = DictionaryParser::parse(null, null, $operandStream, $startDictionary, $operandStream->getSizeInBytes()))->dictionaryEntries !== []) {
                $actualText = $dictionary->getStringValue(DictionaryKey::ACTUAL_TEXT);
            }
            $markedContentStack[] = new MarkedContent($actualText?->getText(), false);
        } elseif ($this === MarkedContentOperator::BeginMarkedContent) {
            $markedContentStack[] = new MarkedContent(null, false);
        } elseif ($this === MarkedContentOperator::EndMarkedContent) {
            array_pop($markedContentStack);
        }

        return $markedContentStack;
    }
}
