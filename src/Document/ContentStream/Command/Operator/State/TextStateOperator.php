<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State;

use Override;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTextState;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TextState;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Font;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Page;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\XObject;
use PrinsFrank\PdfParser\Document\Dictionary\Dictionary;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryKey\DictionaryKey;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Exception\InvalidArgumentException;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

use function sprintf;

/**
 * @internal
 *
 * @specification Table 103 - Text state operators
 */
enum TextStateOperator: string implements InteractsWithTextState {
    case CHAR_SPACE = 'Tc';
    case WORD_SPACE = 'Tw';
    case SCALE = 'Tz';
    case LEADING = 'TL';
    case FONT_SIZE = 'Tf';
    case RENDER = 'Tr';
    case RISE = 'Ts';

    /** @throws ParseFailureException|InvalidArgumentException */
    #[Override]
    public function applyToTextState(string $operands, TextState $textState, Page|XObject $context, Page|XObject|null $parent): TextState {
        if ($this === self::CHAR_SPACE) {
            return $textState->withCharSpace((float) $operands);
        }

        if ($this === self::WORD_SPACE) {
            return $textState->withWordSpace((float) $operands);
        }

        if ($this === self::SCALE) {
            $trimmedOperands = trim($operands);
            if (preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/', $trimmedOperands) !== 1) {
                throw new ParseFailureException(sprintf('Invalid scale operand "%s" for scale operator', $operands));
            }

            return $textState->withScale((float) $trimmedOperands);
        }

        if ($this === self::LEADING) {
            return $textState->withLeading((float) $operands);
        }

        if ($this === self::FONT_SIZE) {
            if (preg_match('/^\/(?<fontReference>\S+)\s+(?<FontSize>[+-]?(?:\d+(\.\d+)?|\.\d+))$/', $operands, $matches) !== 1) {
                throw new InvalidArgumentException(sprintf('Invalid font operand "%s" for Tf operator', substr($operands, 0, 200)));
            }

            $fontReference = DictionaryKey::tryFrom($matches['fontReference']) ?? new NameObjectStringValue($matches['fontReference']);
            return $textState->withFont(
                $context->getFont($fontReference) ?? $parent?->getFont($fontReference) ?? new Font(new Dictionary(null, [])),
                (float) $matches['FontSize'],
            );
        }

        if ($this === self::RENDER) {
            return $textState->withRender((int) $operands);
        }

        return $textState->withRise((float) $operands);
    }
}
