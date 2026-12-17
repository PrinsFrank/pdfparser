<?php declare(strict_types=1);

namespace PrinsFrank\PdfParser\Document\Metadata;

use PrinsFrank\PdfParser\Document\Metadata\Content\XMPMetadata;
use PrinsFrank\PdfParser\Exception\ParseFailureException;
use PrinsFrank\PdfParser\Exception\RuntimeException;
use PrinsFrank\PdfParser\Stream\Stream;
use XMLParser;

use function array_key_exists;
use function extension_loaded;

use const XML_OPTION_CASE_FOLDING;
use const XML_OPTION_SKIP_WHITE;

/** @phpstan-import-type XMPValue from XMPMetadata */
class XMPMetadataParser {
    private const TAG_RDF_BAG = 'rdf:Bag';
    private const TAG_RDF_ALT = 'rdf:Alt';
    private const TAG_RDF_SEQ = 'rdf:Seq';
    private const TAG_RDF_LI = 'rdf:li';
    private const ATTRIBUTE_XML_LANG = 'xml:lang';

    /**
     * @template T of XMPMetadata
     * @param class-string<T> $FQN
     * @return T
     */
    public static function parse(Stream $xmlStream, string $FQN): XMPMetadata {
        if (extension_loaded('xml') === false) {
            throw new RuntimeException('Parsing XMP metadata requires the ext-xml PHP extension');
        }

        if ($xmlStream->getSizeInBytes() === 0) {
            return new $FQN([]);
        }

        /** @var array<string, XMPValue> $values */
        $values = [];
        $value = '';
        $key = $language = null;
        $inBagOrSeq = $inAlt = false;
        $xmlParser = xml_parser_create();
        xml_parser_set_option($xmlParser, XML_OPTION_CASE_FOLDING, false);
        xml_parser_set_option($xmlParser, XML_OPTION_SKIP_WHITE, true);
        xml_set_character_data_handler(
            $xmlParser,
            static function (XMLParser $parser, string $data) use (&$key, &$value): void {
                /** @var string|null $key */
                if ($key === null) {
                    return;
                }
                $value .= $data;
            },
        );
        xml_set_element_handler(
            $xmlParser,
            static function (XMLParser $parser, string $name, array $attributes) use (&$key, &$inBagOrSeq, &$inAlt, &$language, &$value): void {
                if ($name === self::TAG_RDF_BAG || $name === self::TAG_RDF_SEQ) {
                    $inBagOrSeq = true;
                    return;
                }
                if ($name === self::TAG_RDF_ALT) {
                    $inAlt = true;
                    return;
                }
                if ($name === self::TAG_RDF_LI) {
                    $language = $attributes[self::ATTRIBUTE_XML_LANG] ?? XMPMetadata::DEFAULT_LANGUAGE;
                    $value = '';
                    return;
                }
                $key = $name;
                $value = '';
            },
            static function (XMLParser $parser, string $name) use (&$key, &$inBagOrSeq, &$inAlt, &$language, &$value, &$values): void {
                /** @var string $key */
                /** @var bool $inBagOrSeq */
                /** @var bool $inAlt */
                /** @var string|null $language */
                if ($name === self::TAG_RDF_BAG || $name === self::TAG_RDF_SEQ) {
                    $inBagOrSeq = false;
                    return;
                }
                if ($name === self::TAG_RDF_ALT) {
                    $inAlt = false;
                    return;
                }
                if ($name === self::TAG_RDF_LI) {
                    if ($key !== null && ($trimmedValue = trim($value)) !== '') {
                        if ($inBagOrSeq) {
                            /** @phpstan-ignore offsetAssign.dimType */
                            $values[$key][] = $trimmedValue;
                        } elseif ($inAlt) {
                            /** @phpstan-ignore offsetAssign.dimType */
                            $values[$key][$language ?? XMPMetadata::DEFAULT_LANGUAGE] = $trimmedValue;
                        }
                    }
                    $value = '';
                    $language = null;
                    return;
                }
                if ($key === $name) {
                    if ($inBagOrSeq === false && $inAlt === false && array_key_exists($key, $values) === false && ($trimmedValue = trim($value)) !== '') {
                        $values[$key] = $trimmedValue;
                    }
                    $key = null;
                    $value = '';
                }
            },
        );

        $xml = $xmlStream->read(0, $xmlStream->getSizeInBytes());
        if (($normalizedXML = iconv('UTF-8', 'UTF-8//IGNORE', $xml)) !== false) {
            $xml = $normalizedXML;
        }
        $xml = preg_replace('/<\?xpacket\b.*?\?>/su', '', $xml) ?? $xml;
        $xml = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $xml) ?? $xml;
        $xml = preg_replace('/&#(?:x0*(?:[0-8bcef]|1[0-9a-f])|0*(?:[0-8]|1[4-9]|2[0-9]|3[01]));/i', '', $xml) ?? $xml;
        $xml = preg_replace('/&(?!amp;|lt;|gt;|quot;|apos;|#\d+;|#x[0-9a-fA-F]+;)/', '&amp;', $xml) ?? $xml;
        if (trim($xml) === '') {
            return new $FQN([]);
        }

        if (xml_parse($xmlParser, $xml, true) === 0) {
            throw new ParseFailureException('Unable to parse XMP metadata');
        }

        return new $FQN(array_filter($values, static fn(string|array $value) => $value !== '' && $value !== []));
    }
}
