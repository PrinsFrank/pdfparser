<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream\Command\Operator\State\Interaction;

use PrinsFrank\PdfParser\Document\ContentStream\PositionedText\MarkedContent;

interface InteractsWithMarkedContentStack {
    /**
     * @param list<MarkedContent> $markedContentStack
     * @return list<MarkedContent>
     */
    public function applyToMarkedContentStack(string $operands, array $markedContentStack): array;
}
