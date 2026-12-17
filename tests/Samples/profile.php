<?php declare(strict_types=1);

require_once \dirname(__DIR__, 2) . '/.al-custom.php';
require_once \dirname(__DIR__, 2) . '/vendor/prinsfrank/markdown-dom/.al-custom.php';
require_once \dirname(__DIR__, 2) . '/vendor/prinsfrank/glyph-lists/src/AGlyphList.php';

spl_autoload_register(
    function (string $FQN): void {
        if (str_starts_with($FQN, 'PrinsFrank\\Core14FontMetrics\\') === false) {
            throw new RuntimeException();
        }

        require_once \dirname(__DIR__, 2) . '/vendor/prinsfrank/core-14-font-metrics/src/' . str_replace('\\', \DIRECTORY_SEPARATOR, substr($FQN, 29)) . '.php';
    },
);

$sampleName = $argv[1] ?? throw new InvalidArgumentException('Missing sample name');
if (preg_match('/^[a-zA-Z0-9_-]+$/', $sampleName) !== 1) {
    throw new InvalidArgumentException('Invalid sample name. Only alphanumeric characters, hyphens, and underscores are allowed.');
}

$document = (new \PrinsFrank\PdfParser\PdfParser())
    ->parseFile(__DIR__ . '/files/' . $sampleName . '/file.pdf');

match ($argv[2] ?? throw new InvalidArgumentException('Missing profile type')) {
    'getText' => $document->getText(),
    'getImages' => array_map(static fn(\PrinsFrank\PdfParser\Document\Dictionary\Decorator\XObject $image) => $image->getContent()->toString(), $document->getImages()),
    default => throw new InvalidArgumentException('Please provide a profile type'),
};
