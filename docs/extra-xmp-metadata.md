# XMP Metadata

Some Pages, Fonts, or other objects might contain XMP metadata. This library has several methods to access that information.

Internally, XMP data is either a simple string, a list of strings, or a map where the key is the language or `x-default`.

```php
/** @var \PrinsFrank\PdfParser\Document\Metadata\Content\DocumentXMPMetadata|\PrinsFrank\PdfParser\Document\Metadata\Content\FontXMPMetadata $XMPMetadata */
$allRawValues = $XMPMetadata->values;

$hasValue = $XMPMetadata->hasValue($key);
$value = $XMPMetadata->getValue($key);
$stringValue = $XMPMetadata->getStringValue($key);
$integerValue = $XMPMetadata->getIntegerValue($key);
$booleanValue = $XMPMetadata->getBooleanValue($key);
$listValue = $XMPMetadata->getListValue($key);
$dateValue = $XMPMetadata->getDateValue($key);
```

There are currently two concrete implementations of `XMPMetadata`; [DocumentXMPMetadata](#document-xmp-metadata) and [FontXMPMetadata](#font-xmp-metadata), which provide methods for common XMP fields. On those classes, you can still retrieve all the underlying data or use the available methods of `XMPMetadata`.

## Document XMP Metadata

To retrieve the XMPMetadata for a document, there are two methods: Either call the `getXMPMetadata()` method on the [Document Catalog](./7.7.2-document-catalog.md), or the `getXMPMetadata()` method on the [Document](../README.md) itself (Which in turn first retrieves the document catalog).

Several properties, like Author, Creator, CreatorTool, Title, Subject, Description, CreationDate, ModifyDate and MetadataDate can be present in one of several fields. If you don't care if the field is prefixed by `pdf:`, `dc:`, `xmp:`, etc, several methods are available that return the first non-empty field:

```php
/** @var \PrinsFrank\PdfParser\Document\Document $document */
$documentMetadata = $document->getXMPMetadata();

$documentMetadata->getAnyAuthor();
$documentMetadata->getAnyCreator();
$documentMetadata->getAnyCreatorTool();
$documentMetadata->getAnyTitle();
$documentMetadata->getAnySubject();
$documentMetadata->getAnyDescription();
$documentMetadata->getAnyCreationDate();
$documentMetadata->getAnyModifyDate();
$documentMetadata->getAnyMetadataDate();
```

If you want more granular control over which field gets returned, or what field takes precedence, you can use the default methods available:

```php
/** @var \PrinsFrank\PdfParser\Document\Document $document */
$documentMetadata = $document->getXMPMetadata();

$PDFProducer = $documentMetadata->getPDFProducer();
$PDFAuthor = $documentMetadata->getPDFAuthor();
$PDFCreator = $documentMetadata->getPDFCreator();
$PDFTitle = $documentMetadata->getPDFTitle();
$PDFSubject = $documentMetadata->getPDFSubject();
$PDFCreatorTool = $documentMetadata->getPDFCreatorTool();
$PDFKeywords = $documentMetadata->getPDFKeywords();
$PDFTrapped = $documentMetadata->getPDFTrapped();
$PDFCreationDate = $documentMetadata->getPDFCreationDate();
$PDFCreateDate = $documentMetadata->getPDFCreateDate();
$PDFModDate = $documentMetadata->getPDFModDate();
$PDFModifyDate = $documentMetadata->getPDFModifyDate();
$PDFMetadataDate = $documentMetadata->getPDFMetadataDate();
$DCLanguage = $documentMetadata->getDCLanguage();
$DCCreator = $documentMetadata->getDCCreator();
$DCTitle = $documentMetadata->getDCTitle();
$DCDescription = $documentMetadata->getDCDescription();
$DCFormat = $documentMetadata->getDCFormat();
$DCSubject = $documentMetadata->getDCSubject();
$DCIdentifier = $documentMetadata->getDCIdentifier();
$DCPublisher = $documentMetadata->getDCPublisher();
$DCDate = $documentMetadata->getDCDate();
$XMPTitle = $documentMetadata->getXMPTitle();
$XMPCreateDate = $documentMetadata->getXMPCreateDate();
$XMPModifyDate = $documentMetadata->getXMPModifyDate();
$XMPMetadataDate = $documentMetadata->getXMPMetadataDate();
$XMPCreatorTool = $documentMetadata->getXMPCreatorTool();
$XMPMMVersionId = $documentMetadata->getXMPMMVersionId();
$XMPMMDocumentId = $documentMetadata->getXMPMMDocumentId();
$XMPMMOriginalDocumentId = $documentMetadata->getXMPMMOriginalDocumentId();
$XMPMMInstanceId = $documentMetadata->getXMPMMInstanceId();
$XMPMMRenditionClass = $documentMetadata->getXMPMMRenditionClass();
$XMPMMSubject = $documentMetadata->getXMPMMSubject();
$XAPCreateDate = $documentMetadata->getXAPCreateDate();
$XAPModifyDate = $documentMetadata->getXAPModifyDate();
$XAPMetadataDate = $documentMetadata->getXAPMetadataDate();
$XAPAuthor = $documentMetadata->getXAPAuthor();
$XAPTitle = $documentMetadata->getXAPTitle();
$XAPDescription = $documentMetadata->getXAPDescription();
$XAPCreatorTool = $documentMetadata->getXAPCreatorTool();
```

## Font XMP Metadata

Several fonts have metadata as well. To retrieve the metadata for a font, call the `getXMPMetadata()` method on a [Font](./9.6-fonts.md).

```php
/** @var \PrinsFrank\PdfParser\Document\Dictionary\Decorator\Font $font */
$fontMetadata = $font->getXMPMetadata();

$XMPRightsCopyright = $fontMetadata->getXMPRightsCopyright();
$XMPRightsMarked = $fontMetadata->getXMPRightsMarked();
$XMPRightsOwner = $fontMetadata->getXMPRightsOwner();
$XMPRightsUsageTerms = $fontMetadata->getXMPRightsUsageTerms();
$XMPTitle = $fontMetadata->getXMPTitle();
```
