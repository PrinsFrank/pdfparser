# Retrieving document metadata

Document metadata can be present in both the [Information dictionary](../14.3-document-information.md) and the [XMP metadata](../extra-xmp-metadata.md).

If you want to use the content from the information dictionary, and fall back to _any_ xmp metadata, you can do something like this:

```php
/** @var \PrinsFrank\PdfParser\Document\Document $document */
$title = $document->getInformationDictionary()?->getTitle()
    ?? $document->getMetadata()->getAnyTitle();
```
