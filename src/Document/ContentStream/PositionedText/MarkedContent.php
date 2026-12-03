<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\ContentStream\PositionedText;

readonly class MarkedContent {
    public function __construct(
        public ?string $actualText,
        public bool $applied,
    ) {}
}
