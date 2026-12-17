<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State;

use Override;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTextState;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTransformationMatrix;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\ProducesPositionedTextElements;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\ColorState;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\PositionedTextElement;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TextSegment\TextSegment;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TransformationMatrix;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TextState;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Page;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\XObject;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\HexadecimalStringValue;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\LiteralStringValue;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

use function count;
use function sprintf;
use function strlen;

use const PREG_UNMATCHED_AS_NULL;

/**
 * @internal
 *
 * @specification Table 107 - Text-showing operators
 */
enum TextShowingOperator: string implements InteractsWithTextState, ProducesPositionedTextElements, InteractsWithTransformationMatrix {
    case SHOW = 'Tj';
    case MOVE_SHOW = '\'';
    case MOVE_SHOW_SPACING = '"';
    case SHOW_ARRAY = 'TJ';

    #[Override]
    public function applyToTransformationMatrix(string $operands, TransformationMatrix $transformationMatrix, TextState $textState): TransformationMatrix {
        if ($this === self::MOVE_SHOW || $this === self::MOVE_SHOW_SPACING) {
            return (new TransformationMatrix(1, 0, 0, 1, 0.0, -$textState->leading))
                ->multiplyWith($transformationMatrix);
        }

        return $transformationMatrix;
    }

    /** @throws ParseFailureException */
    #[Override]
    public function applyToTextState(string $operands, TextState $textState, Page|XObject $context, Page|XObject|null $parent): TextState {
        if ($this === self::MOVE_SHOW_SPACING) {
            $spacing = explode(' ', trim($operands));
            if (count($spacing) !== 2) {
                throw new ParseFailureException(sprintf('Expected 2 parts for move_show_spacing, got %d', count($spacing)));
            }

            return new TextState(
                $textState->font,
                $textState->fontSize,
                (float) $spacing[1],
                (float) $spacing[0],
                $textState->scale,
                $textState->leading,
                $textState->render,
                $textState->rise,
            );
        }

        return $textState;
    }

    #[Override]
    public function getPositionedTextElement(
        string $operands,
        TransformationMatrix $textMatrix,
        TransformationMatrix $globalTransformationMatrix,
        TextState $textState,
        ColorState $colorState,
    ): PositionedTextElement {
        if ($this === self::SHOW || $this === self::MOVE_SHOW || $this === self::MOVE_SHOW_SPACING) {
            return new PositionedTextElement(
                [
                    new TextSegment(
                        null,
                        str_starts_with($operands, '(')
                            ? LiteralStringValue::fromValue($operands) ?? throw new ParseFailureException('Unable to parse operands as literal string value')
                            : HexadecimalStringValue::fromValue($operands) ?? throw new ParseFailureException('Unable to parse operands as hexadecimal string'),
                    )],
                $textMatrix->multiplyWith($globalTransformationMatrix),
                $textState,
            );
        }

        if (str_starts_with($operands, '[') === false || str_ends_with($operands, ']') === false) {
            throw new ParseFailureException('Operands is not an array');
        }

        $operandLength = strlen($operands = substr($operands, 1, -1));
        $textSegments = [];
        $offset = 0;
        while ($offset < $operandLength) {
            $remainingOperand = substr($operands, $offset);
            if (trim($remainingOperand) === '') {
                break;
            }

            if (preg_match('/^\s*(?:(?<offset>[+-]?[0-9]+(\.[0-9]+)?|[+-]?\.[0-9])?\s*(?<chars>(<(\\\\>|[^>])*>)|(\((?:\\\\(?:\r\n|\r|\n|.)|[^\\\\)])*\)))|(?<offsetOnly>[+-]?[0-9]+(\.[0-9]+)?|[+-]?\.[0-9]+))/', $remainingOperand, $match, PREG_UNMATCHED_AS_NULL) !== 1) {
                throw new ParseFailureException('Invalid operand');
            }

            $textSegments[] = new TextSegment(
                $match['offset'] !== null ? (float) $match['offset'] : ($match['offsetOnly'] !== null ? (float) $match['offsetOnly'] : null),
                $match['chars'] === null
                    ? null
                    : (
                        str_starts_with($match['chars'], '<') && str_ends_with($match['chars'], '>')
                        ? HexadecimalStringValue::fromValue($match['chars']) ?? throw new ParseFailureException('Unable to parse text segment as hexadecimal string')
                        : LiteralStringValue::fromValue($match['chars']) ?? throw new ParseFailureException('Unable to parse text segment as literal string')
                    ),
            );
            $offset += strlen($match[0]);
        }

        return new PositionedTextElement($textSegments, $textMatrix->multiplyWith($globalTransformationMatrix), $textState);
    }
}
