<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Tests\Unit\Document\Metadata\Content;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrinsFrank\PdfParser\Document\Metadata\Content\FontXMPMetadata;

#[CoversClass(FontXMPMetadata::class)]
class FontXMPMetadataTest extends TestCase {
    public function testGetOtherData(): void {
        static::assertSame('foo', (new FontXMPMetadata(['xmpRights:Copyright' => 'foo']))->getXMPRightsCopyright());
        static::assertTrue((new FontXMPMetadata(['xmpRights:Marked' => 'true']))->getXMPRightsMarked());
        static::assertSame('foo', (new FontXMPMetadata(['xmpRights:Owner' => 'foo']))->getXMPRightsOwner());
        static::assertSame('foo', (new FontXMPMetadata(['xmpRights:UsageTerms' => 'foo']))->getXMPRightsUsageTerms());
        static::assertSame('foo', (new FontXMPMetadata(['xmp:Title' => 'foo']))->getXMPTitle());
    }
}
