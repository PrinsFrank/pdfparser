<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream;

use PrinsFrank\PdfParser\Document\ContentStream\Command\ContentStreamCommand;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\CompatibilityOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\InlineImageOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\MarkedContentOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\TextObjectOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\ClippingPathOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\ColorOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\GraphicsStateOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\PathConstructionOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\PathPaintingOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\TextPositioningOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\TextShowingOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\TextStateOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Type3FontOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\XObjectOperator;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

/** @internal */
class ContentStreamParser {
    public const OPERATOR_CHARS = ['X' => true, 'x' => true, 'I' => true, 'D' => true, 'C' => true, 'T' => true, '*' => true, 'S' => true, 's' => true, 'N' => true, 'n' => true, 'G' => true, 'g' => true, 'K' => true, 'k' => true, 'm' => true, 'i' => true, 'e' => true, 'W' => true, 'w' => true, 'J' => true, 'j' => true, 'M' => true, 'd' => true, 'l' => true, 'c' => true, 'v' => true, 'y' => true, 'h' => true, 'f' => true, 'F' => true, 'B' => true, 'Q' => true, 'q' => true, '\'' => true, '"' => true, 'E' => true, 'P' => true, 'R' => true, 'r' => true, 'b' => true, 'z' => true, 'L' => true, 'o' => true, '1' => true, '0' => true];
    private const OPERATOR_MAP = [
        'BMC' => MarkedContentOperator::BeginMarkedContent,
        'BDC' => MarkedContentOperator::BeginMarkedContentWithProperties,
        'EMC' => MarkedContentOperator::EndMarkedContent,
        'SCN' => ColorOperator::SetStrokingParams,
        'scn' => ColorOperator::SetColorParams,
        'BX' => CompatibilityOperator::BeginCompatibilitySection,
        'EX' => CompatibilityOperator::EndCompatibilitySection,
        'BI' => InlineImageOperator::Begin,
        'ID' => InlineImageOperator::BeginImageData,
        'EI' => InlineImageOperator::End,
        'MP' => MarkedContentOperator::Tag,
        'DP' => MarkedContentOperator::TagProperties,
        'BT' => TextObjectOperator::BEGIN,
        'ET' => TextObjectOperator::END,
        'W*' => ClippingPathOperator::INTERSECT_EVEN_ODD,
        'CS' => ColorOperator::SetName,
        'cs' => ColorOperator::SetNameNonStroking,
        'SC' => ColorOperator::SetStrokingColor,
        'sc' => ColorOperator::SetColor,
        'RG' => ColorOperator::SetStrokingColorDeviceRGB,
        'rg' => ColorOperator::SetColorDeviceRGB,
        'cm' => GraphicsStateOperator::ModifyCurrentTransformationMatrix,
        'ri' => GraphicsStateOperator::SetIntent,
        'gs' => GraphicsStateOperator::SetDictName,
        're' => PathConstructionOperator::RECTANGLE,
        'f*' => PathPaintingOperator::FILL_EVEN_ODD,
        'B*' => PathPaintingOperator::FILL_STROKE_EVEN_ODD,
        'b*' => PathPaintingOperator::CLOSE_FILL_STROKE,
        'Td' => TextPositioningOperator::MOVE_OFFSET,
        'TD' => TextPositioningOperator::MOVE_OFFSET_LEADING,
        'Tm' => TextPositioningOperator::SET_MATRIX,
        'T*' => TextPositioningOperator::NEXT_LINE,
        'Tj' => TextShowingOperator::SHOW,
        'TJ' => TextShowingOperator::SHOW_ARRAY,
        'Tc' => TextStateOperator::CHAR_SPACE,
        'Tw' => TextStateOperator::WORD_SPACE,
        'Tz' => TextStateOperator::SCALE,
        'TL' => TextStateOperator::LEADING,
        'Tf' => TextStateOperator::FONT_SIZE,
        'Tr' => TextStateOperator::RENDER,
        'Ts' => TextStateOperator::RISE,
        'd0' => Type3FontOperator::SetWidth,
        'd1' => Type3FontOperator::SetWidthAndBoundingBox,
        'Do' => XObjectOperator::Paint,
        'W' => ClippingPathOperator::INTERSECT,
        'G' => ColorOperator::SetStrokingColorSpace,
        'g' => ColorOperator::SetColorSpace,
        'K' => ColorOperator::SetStrokingColorDeviceCMYK,
        'k' => ColorOperator::SetColorDeviceCMYK,
        'q' => GraphicsStateOperator::SaveCurrentStateToStack,
        'Q' => GraphicsStateOperator::RestoreMostRecentStateFromStack,
        'w' => GraphicsStateOperator::SetLineWidth,
        'J' => GraphicsStateOperator::SetLineCap,
        'j' => GraphicsStateOperator::SetLineJoin,
        'M' => GraphicsStateOperator::SetMiterJoin,
        'd' => GraphicsStateOperator::SetLineDash,
        'i' => GraphicsStateOperator::SetFlatness,
        'm' => PathConstructionOperator::MOVE,
        'l' => PathConstructionOperator::LINE,
        'c' => PathConstructionOperator::CURVE_BEZIER_123,
        'v' => PathConstructionOperator::CURVE_BEZIER_23,
        'y' => PathConstructionOperator::CURVE_BEZIER_13,
        'h' => PathConstructionOperator::CLOSE,
        'S' => PathPaintingOperator::STROKE,
        's' => PathPaintingOperator::CLOSE_STROKE,
        'f' => PathPaintingOperator::FILL,
        'F' => PathPaintingOperator::FILL_DEPRECATED,
        'B' => PathPaintingOperator::FILL_STROKE,
        'n' => PathPaintingOperator::END,
        '\'' => TextShowingOperator::MOVE_SHOW,
        '"' => TextShowingOperator::MOVE_SHOW_SPACING,
    ];

    /**
     * @param list<UncompressedObject|CompressedObject> $contentsObjects
     * @throws ParseFailureException
     * @return iterable<ContentStreamCommand>
     */
    public static function parse(array $contentsObjects): iterable {
        $inComment = $inStringLiteral = $inResourceName = $inDictionary = $inInlineImage = false;
        $inArrayLevel = $inStringLevel = 0;
        $previousChar = $secondToLastChar = $thirdToLastChar = $fourthToLastChar = $previousContentStream = $previousContentStreamSize = $startPreviousOperandIndex = $startOfCommentOffset = $endCommentOffset = null;
        foreach ($contentsObjects as $contentsObject) {
            $startCurrentOperandIndex = 0;
            $contentStream = $contentsObject->getContent();
            $contentStreamSize = $contentStream->getSizeInBytes();
            $rawStream = $contentStream->toString();
            for ($index = 0; $index < $contentStreamSize; $index++) {
                $char = $rawStream[$index];
                if ($inComment === false
                    && $inInlineImage === false
                    && $inStringLiteral === false
                    && $inDictionary === false
                    && $inResourceName === false
                    && $inStringLevel === 0
                    && $inArrayLevel === 0
                    && ($previousChar === null || !isset(self::OPERATOR_CHARS[$previousChar]))
                    && ($fastForwardNrOfChars = strspn($rawStream, "0123456789.+- \t\r\n\f\0", $index)) !== 0) {
                    for ($skipIndex = max(0, $fastForwardNrOfChars - 4); $skipIndex < $fastForwardNrOfChars; $skipIndex++) {
                        $fourthToLastChar = $thirdToLastChar;
                        $thirdToLastChar = $secondToLastChar;
                        $secondToLastChar = $previousChar;
                        $previousChar = $rawStream[$index + $skipIndex];
                    }
                    $index += $fastForwardNrOfChars - 1;
                    continue;
                }

                if ($inComment) {
                    if ($char === "\r" || $char === "\n") {
                        $endCommentOffset = $index + 1;
                        $inComment = false;
                    }
                    continue;
                }

                if ($inInlineImage) {
                    if ($char === 'I' && $previousChar === 'E'
                        && in_array($secondToLastChar, ["\0", "\t", "\n", "\r", "\f", ' '], true)
                        && (($nextChar = $rawStream[$index + 1] ?? '') === '' || in_array($nextChar, ["\0", "\t", "\n", "\r", "\f", ' '], true))
                        && (($lookAheadChar = $rawStream[$index + 1 + strspn($rawStream, "\0\t\n\r\f ", $index + 1)] ?? '') === ''
                            || in_array($lookAheadChar, ['/', '[', '<', '(', '%', '+', '-', '.', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], true)
                            || isset(self::OPERATOR_CHARS[$lookAheadChar]))) {
                        $inInlineImage = false;
                        $startCurrentOperandIndex = $index + 1;
                        $previousChar = $secondToLastChar = $thirdToLastChar = $fourthToLastChar = null;
                        yield new ContentStreamCommand(InlineImageOperator::End, '');
                        continue;
                    }
                } elseif ($inStringLiteral) {
                    if ($char === ')' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\'))) {
                        $inStringLiteral = false;
                    }
                } elseif ($inResourceName) {
                    if ($previousChar !== '\\' && ($char === ' ' || $char === '<' || $char === '(' || $char === '/' || $char === "\r" || $char === "\n")) {
                        $inResourceName = false;
                    }
                } elseif ($inDictionary) {
                    if ($char === '>' && $previousChar === '>' && ($secondToLastChar !== '\\' || ($thirdToLastChar === '\\' && $fourthToLastChar !== '\\'))) {
                        $inDictionary = false;
                    }
                } elseif ($char === '%') {
                    $inComment = true;
                    $startOfCommentOffset = $index;
                    $previousChar = $secondToLastChar = $thirdToLastChar = null;
                    continue;
                } elseif ($char === '[' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\'))) {
                    $inArrayLevel++;
                } elseif ($char === '<' && $previousChar === '<' && ($secondToLastChar !== '\\' || $thirdToLastChar === '\\')) {
                    $inDictionary = true;
                } elseif ($char === '<' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\')) && $rawStream[$index + 1] !== '<') {
                    $inStringLevel++;
                } elseif ($char === '(' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\'))) {
                    $inStringLiteral = true;
                } elseif ($char === '/' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\'))) {
                    $inResourceName = true;
                } elseif ($inStringLevel > 0 || $inArrayLevel > 0) {
                    if ($inStringLevel > 0 && $char === '>' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\'))) {
                        $inStringLevel--;
                    } elseif ($inArrayLevel > 0 && $char === ']' && ($previousChar !== '\\' || ($secondToLastChar === '\\' && $thirdToLastChar !== '\\'))) {
                        $inArrayLevel--;
                    }
                } elseif (isset(self::OPERATOR_CHARS[$char])) {
                    if (($operator = self::getOperator($char, $previousChar, $secondToLastChar, $thirdToLastChar)) !== null
                        && ((($nextChar = $rawStream[$index + 1] ?? '') === '' || ($nextOperator = self::getOperator($nextChar, $char, $previousChar, $secondToLastChar)) === null || $nextOperator->value !== $char . $nextChar))
                        && ((($charAfterNextChar = $rawStream[$index + 2] ?? '') === '') || ($afterNextOperator = self::getOperator($charAfterNextChar, $nextChar, $char, $previousChar)) === null || $afterNextOperator->value !== $char . $nextChar . $charAfterNextChar)) { // Skip the current hit if the next iteration is also a valid operator
                        if ($operator === InlineImageOperator::BeginImageData) {
                            $inInlineImage = true;
                        }

                        $operands = '';
                        if ($previousContentStreamSize !== null && $startPreviousOperandIndex !== null && $startPreviousOperandIndex < $previousContentStreamSize) {
                            $operands .= $previousContentStream->read($startPreviousOperandIndex, $previousContentStreamSize - $startPreviousOperandIndex);
                            $startPreviousOperandIndex = null;
                        }

                        $operatorLength = strlen($operator->value);
                        $operandLength = $index + 1 - $startCurrentOperandIndex - $operatorLength;
                        if ($operandLength > 0) {
                            $operandEndOffset = $index + 1 - $operatorLength;
                            if ($endCommentOffset !== null
                                && $endCommentOffset <= $operandEndOffset
                                && $startOfCommentOffset !== null
                                && $startOfCommentOffset >= $startCurrentOperandIndex) {
                                $operands .= substr($rawStream, $startCurrentOperandIndex, $startOfCommentOffset - $startCurrentOperandIndex);
                                $operands .= substr($rawStream, $endCommentOffset, $operandEndOffset - $endCommentOffset);
                            } else {
                                $operands .= substr($rawStream, $startCurrentOperandIndex, $operandLength);
                            }
                        }

                        $startCurrentOperandIndex = $index + 1;
                        $endCommentOffset = $startOfCommentOffset = null;
                        yield new ContentStreamCommand($operator, trim($operands));
                    }
                }

                $fourthToLastChar = $thirdToLastChar;
                $thirdToLastChar = $secondToLastChar;
                $secondToLastChar = $previousChar;
                $previousChar = $char;
            }

            $previousContentStream = $contentStream;
            $previousContentStreamSize = $contentStreamSize;
            $startPreviousOperandIndex = $startCurrentOperandIndex;
        }
    }

    public static function getOperator(string $currentChar, ?string $previousChar, ?string $secondToLastChar, ?string $thirdToLastChar): CompatibilityOperator|InlineImageOperator|MarkedContentOperator|TextObjectOperator|ClippingPathOperator|ColorOperator|GraphicsStateOperator|PathConstructionOperator|PathPaintingOperator|TextPositioningOperator|TextShowingOperator|TextStateOperator|Type3FontOperator|XObjectOperator|null {
        if ($secondToLastChar !== null && isset(self::OPERATOR_CHARS[$secondToLastChar]) && $previousChar !== null && isset(self::OPERATOR_CHARS[$previousChar])) {
            $key = $secondToLastChar . $previousChar . $currentChar;
            if (isset(self::OPERATOR_MAP[$key])) {
                return ($thirdToLastChar === '\\' || $thirdToLastChar === '/') ? null : self::OPERATOR_MAP[$key];
            }
        }

        if ($previousChar !== null && isset(self::OPERATOR_CHARS[$previousChar])) {
            $key = $previousChar . $currentChar;
            if (isset(self::OPERATOR_MAP[$key])) {
                return ($secondToLastChar === '\\' || $secondToLastChar === '/') ? null : self::OPERATOR_MAP[$key];
            }
        }

        if (isset(self::OPERATOR_MAP[$currentChar])) {
            return ($previousChar === '\\' || $previousChar === '/') ? null : self::OPERATOR_MAP[$currentChar];
        }

        return null;
    }
}
