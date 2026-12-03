<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream;

use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\Object\TextObjectOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\GraphicsStateOperator;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\IncludesXObjects;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithColorState;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTextState;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\InteractsWithTransformationMatrix;
use PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction\ProducesPositionedTextElements;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\ColorState;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\PositionedTextElement;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TextState;
use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\TransformationMatrix;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\Page;
use PrinsFrank\PdfParser\Document\Dictionary\Decorator\XObject;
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
    public function getPositionedTextElements(Page|XObject $context, ?Page $parent, TransformationMatrix $transformationMatrix, array $visitedObjectIds): array {
        $positionedTextElements = $transformationStateStack = $textStateStack = [];
        $textState = new TextState(null, null); // See table 103, Tf operator for initial value
        $colorState = new ColorState();
        $textMatrix = $identityMatrix = new TransformationMatrix(1, 0, 0, 1, 0, 0); // Identity matrix, See Table 106, Tm operator for initial value in text object
        $inTextObject = false;
        foreach (ContentStreamParser::parse($this->content) as $content) {
            if ($content->operator === TextObjectOperator::BEGIN) {
                $textMatrix = $identityMatrix;
                $inTextObject = true;
            } elseif ($content->operator === TextObjectOperator::END) {
                $inTextObject = false;
            } elseif ($inTextObject === false) {
                if ($content->operator === GraphicsStateOperator::SaveCurrentStateToStack) {
                    $transformationStateStack[] = $transformationMatrix;
                    $textStateStack[] = $textState;
                } elseif ($content->operator === GraphicsStateOperator::RestoreMostRecentStateFromStack) {
                    $transformationMatrix = array_pop($transformationStateStack)
                        ?? throw new ParseFailureException();
                    $textState = array_pop($textStateStack)
                        ?? throw new ParseFailureException();
                }

                if ($content->operator instanceof InteractsWithColorState) {
                    $colorState = $content->operator->applyToColorState($content->operands, $colorState);
                }

                if ($content->operator instanceof InteractsWithTextState) {
                    $textState = $content->operator->applyToTextState($content->operands, $textState, $context, $parent);
                }

                if ($content->operator instanceof InteractsWithTransformationMatrix) {
                    $transformationMatrix = $content->operator->applyToTransformationMatrix($content->operands, $transformationMatrix, $textState);
                }

                if ($content->operator instanceof IncludesXObjects) {
                    $positionedTextElements = [...$positionedTextElements, ...$content->operator->getPositionedTextElements($content->operands, $transformationMatrix, $context, $visitedObjectIds)];
                }
            } else {
                if ($content->operator instanceof InteractsWithColorState) {
                    $colorState = $content->operator->applyToColorState($content->operands, $colorState);
                }

                if ($content->operator instanceof InteractsWithTextState) {
                    $textState = $content->operator->applyToTextState($content->operands, $textState, $context, $parent);
                }

                if ($content->operator instanceof InteractsWithTransformationMatrix) {
                    $textMatrix = $content->operator->applyToTransformationMatrix($content->operands, $textMatrix, $textState);
                }

                if ($content->operator instanceof ProducesPositionedTextElements && $textState !== null) {
                    $positionedTextElements[] = $content->operator->getPositionedTextElement($content->operands, $textMatrix, $transformationMatrix, $textState, $colorState);
                }
            }
        }

        return $positionedTextElements;
    }
}
