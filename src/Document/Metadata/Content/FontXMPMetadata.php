<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Metadata\Content;

readonly class FontXMPMetadata extends XMPMetadata {
    public function getXMPRightsCopyright(): ?string {
        return $this->getStringValue('xmpRights:Copyright');
    }

    public function getXMPRightsMarked(): ?bool {
        return $this->getBooleanValue('xmpRights:Marked');
    }

    public function getXMPRightsOwner(): ?string {
        return $this->getStringValue('xmpRights:Owner');
    }

    public function getXMPRightsUsageTerms(): ?string {
        return $this->getStringValue('xmpRights:UsageTerms');
    }

    public function getXMPTitle(): ?string {
        return $this->getStringValue('xmp:Title');
    }
}
