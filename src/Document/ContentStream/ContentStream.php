<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream;

use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\TextObjectOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\GraphicsStateOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\IncludesXObjects;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithColorState;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithMarkedContentStack;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTextState;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTransformationMatrix;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\ProducesPositionedTextElements;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\XObjectOperator;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\ColorState;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\MarkedContent;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\PositionedTextElement;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TextState;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TransformationMatrix;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Page;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\XObject;
use PrinsFrank\PdfParser\Document\Dictionary\DictionaryValue\TextString\NameObjectStringValue;
use PrinsFrank\PdfParser\Document\Object\CompressedObject\CompressedObject;
use PrinsFrank\PdfParser\Document\Object\UncompressedObject\UncompressedObject;
use PrinsFrank\PdfParser\Exception\ParseFailureException;

/** @api */
readonly class ContentStream {
    /** @var list<UncompressedObject|CompressedObject> */
    public array $content;

    /** @no-named-arguments */
    public function __construct(
        UncompressedObject|CompressedObject... $content,
    ) {
        $this->content = $content;
    }

    /**
     * @param list<int> $visitedObjectIds
     * @return list<PositionedTextElement>
     */
    public function getPositionedTextElements(Page|XObject $context, XObject|Page|null $parent, TransformationMatrix $transformationMatrix, array $visitedObjectIds): array {
        $positionedTextElements = $transformationStateStack = $textStateStack = $markedContentStack = [];
        $textState = new TextState(null, null); // See table 103, Tf operator for initial value
        $colorState = new ColorState();
        $textMatrix = $identityMatrix = new TransformationMatrix(1, 0, 0, 1, 0, 0); // Identity matrix, See Table 106, Tm operator for initial value in text object
        $inTextObject = false;
        foreach (ContentStreamParser::parse($this->content) as $content) {
            $operator = $content->operator;
            $operands = $content->operands;

            if ($operator === TextObjectOperator::BEGIN) {
                $textMatrix = $identityMatrix;
                $inTextObject = true;
            } elseif ($operator === TextObjectOperator::END) {
                $inTextObject = false;
            } elseif ($operator === GraphicsStateOperator::SaveCurrentStateToStack) {
                $transformationStateStack[] = $transformationMatrix;
                $textStateStack[] = $textState;
            } elseif ($operator === GraphicsStateOperator::RestoreMostRecentStateFromStack) {
                $transformationMatrix = array_pop($transformationStateStack)
                    ?? throw new ParseFailureException('An error occurred when resetting the transformation state stack');
                $textState = array_pop($textStateStack)
                    ?? throw new ParseFailureException('An error occurred when resetting the text state stack');
            } else {
                if ($operator instanceof InteractsWithMarkedContentStack) {
                    $markedContentStack = $operator->applyToMarkedContentStack($operands, $markedContentStack);
                }

                if ($operator instanceof InteractsWithColorState) {
                    $colorState = $operator->applyToColorState($operands, $colorState);
                }

                if ($operator instanceof InteractsWithTextState) {
                    $textState = $operator->applyToTextState($operands, $textState, $context, $parent);
                }

                if ($operator instanceof InteractsWithTransformationMatrix) {
                    if ($inTextObject) {
                        $textMatrix = $operator->applyToTransformationMatrix($operands, $textMatrix, $textState);
                    } else {
                        $transformationMatrix = $operator->applyToTransformationMatrix($operands, $transformationMatrix, $textState);
                    }
                }

                if ($operator instanceof IncludesXObjects) {
                    $positionedTextElements = [...$positionedTextElements, ...$operator->getPositionedTextElements($operands, $transformationMatrix, $context, $visitedObjectIds)];
                }

                if ($operator instanceof ProducesPositionedTextElements && $textState !== null) {
                    $positionedTextElement = $operator->getPositionedTextElement($operands, $textMatrix, $transformationMatrix, $textState, $colorState);
                    foreach ($markedContentStack as $stackIndex => $markedContent) {
                        if ($markedContent->actualText !== null && $markedContent->actualText !== '') {
                            if ($markedContent->applied === true) {
                                continue 2;
                            }

                            $markedContentStack[$stackIndex] = new MarkedContent($markedContent->actualText, true);
                            $positionedTextElement = new PositionedTextElement($positionedTextElement->textSegments, $positionedTextElement->absoluteMatrix, $positionedTextElement->textState, $markedContent->actualText);
                            break;
                        }
                    }

                    $positionedTextElements[] = $positionedTextElement;
                }
            }
        }

        return $positionedTextElements;
    }

    /** @return list<NameObjectStringValue> */
    public function getImageReferences(): array {
        $imageReferences = [];
        foreach (ContentStreamParser::parse($this->content) as $content) {
            if ($content->operator === XObjectOperator::Paint) {
                $imageReferences[] = NameObjectStringValue::fromValue($content->operands);
            }
        }

        return array_values(array_filter(
            $imageReferences,
            static fn(?NameObjectStringValue $nameObjectStringValue) => $nameObjectStringValue !== null,
        ));
    }
}
