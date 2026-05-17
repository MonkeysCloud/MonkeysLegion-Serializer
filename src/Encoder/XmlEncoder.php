<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Encoder;

use MonkeysLegion\Serializer\Contracts\EncoderInterface;

use DOMDocument;
use RuntimeException;
use SimpleXMLElement;

/**
 * XML encoder/decoder with configurable root element and encoding.
 */
final readonly class XmlEncoder implements EncoderInterface
{
    public function __construct(
        private string $version = '1.0',
        private string $encoding = 'UTF-8',
        private string $defaultRootTag = 'root',
    ) {}

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options
     */
    public function encode(array $data, array $options = []): string
    {
        $rootTag = is_string($options['root_tag'] ?? null) ? $options['root_tag'] : $this->defaultRootTag;

        $xml = new SimpleXMLElement(
            "<?xml version=\"{$this->version}\" encoding=\"{$this->encoding}\"?><{$rootTag}/>",
        );

        $this->arrayToXml($data, $xml);

        $dom = new DOMDocument($this->version, $this->encoding);
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        $xmlString = $xml->asXML();
        if ($xmlString === false) {
            throw new RuntimeException('Failed to generate XML string');
        }

        $dom->loadXML($xmlString);
        $result = $dom->saveXML();

        if ($result === false) {
            throw new RuntimeException('Failed to format XML output');
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(string $data): array
    {
        $xml = simplexml_load_string($data, SimpleXMLElement::class, LIBXML_NOCDATA);

        if ($xml === false) {
            $lastError = libxml_get_last_error();
            $msg = $lastError !== false ? $lastError->message : 'unknown error';
            throw new RuntimeException('Failed to parse XML: ' . $msg);
        }

        $json = json_encode($xml, JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> */
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    public function supportsFormat(string $format): bool
    {
        return $format === 'xml';
    }

    // ── Internal ───────────────────────────────────────────────

    /**
     * Recursively convert an associative array to SimpleXML.
     *
     * @param array<int|string, mixed> $data
     */
    private function arrayToXml(array $data, SimpleXMLElement $xml): void
    {
        foreach ($data as $key => $value) {
            // Numeric keys get 'item' wrapper
            $elementName = is_int($key) ? 'item' : $key;

            if (is_array($value)) {
                // Check if it's a list (numeric keys)
                if ($this->isList($value)) {
                    foreach ($value as $listItem) {
                        if (is_array($listItem)) {
                            $child = $xml->addChild($elementName);
                            if ($child !== null) {
                                /** @var array<string, mixed> $listItem */
                                $this->arrayToXml($listItem, $child);
                            }
                        } else {
                            $xml->addChild($elementName, $this->escapeValue($listItem));
                        }
                    }
                } else {
                    $child = $xml->addChild($elementName);
                    if ($child !== null) {
                        /** @var array<string, mixed> $value */
                        $this->arrayToXml($value, $child);
                    }
                }
            } else {
                $xml->addChild($elementName, $this->escapeValue($value));
            }
        }
    }

    /**
     * Check if an array is a numeric list.
     *
     * @param array<mixed> $arr
     */
    private function isList(array $arr): bool
    {
        return $arr !== [] && array_keys($arr) === range(0, count($arr) - 1);
    }

    private function escapeValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return htmlspecialchars(is_string($value) ? $value : (is_int($value) || is_float($value) ? (string) $value : ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }
}
