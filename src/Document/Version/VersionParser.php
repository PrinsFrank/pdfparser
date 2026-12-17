<?php
declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Version;

use PrinsFrank\PdfParser\Document\Generic\Marker;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Stream\Stream;

use function sprintf;
use function strlen;

/** @internal */
class VersionParser {
    /** @throws ParseFailureException */
    public static function parse(Stream $stream): Version {
        $startOfFile = 0;
        if ($stream->getSizeInBytes() < Marker::VERSION->length()
            || $stream->read(0, Marker::VERSION->length()) !== Marker::VERSION->value
            && ($startOfFile = $stream->firstPos(Marker::VERSION, 1, $stream->getSizeInBytes())) === null) {
            throw new ParseFailureException('Unexpected start of file format. is this a pdf?');
        }

        $versionString = $stream->read($startOfFile + strlen(Marker::VERSION->value), Version::length());
        $version = Version::tryFrom($versionString);
        if ($version === null) {
            throw new ParseFailureException(sprintf('Unsupported PDF version "%f"', (float) $versionString));
        }

        return $version;
    }
}
