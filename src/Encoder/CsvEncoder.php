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
use MonkeysLegion\Serializer\Exception\DeserializationException;
use MonkeysLegion\Serializer\Exception\SerializationException;

use InvalidArgumentException;
use JsonException;

/**
 * CSV encoder/decoder (RFC 4180 quoting) with a header row.
 *
 * Every cell is text: null is an empty cell, booleans are "true" and "false",
 * and nested values are JSON. Decoding returns strings; the serializer turns
 * them into the types of the class.
 */
final readonly class CsvEncoder implements EncoderInterface
{
    private const string BOM = "\xEF\xBB\xBF";

    /**
     * @param string $delimiter      One character between the cells.
     * @param string $enclosure      One character around cells that need quotes.
     * @param string $eol            Line ending: "\n" or "\r\n".
     * @param bool   $bom            Start with a byte order mark, so Excel reads UTF-8.
     * @param bool   $escapeFormulas Put ' before text that a spreadsheet would run as a formula.
     *                               Decoding does not remove it.
     */
    public function __construct(
        private string $delimiter = ',',
        private string $enclosure = '"',
        private string $eol = "\n",
        private bool $bom = false,
        private bool $escapeFormulas = false,
    ) {
        $reserved = ["\r", "\n"];
        if (strlen($delimiter) !== 1 || strlen($enclosure) !== 1 || $delimiter === $enclosure
            || in_array($delimiter, $reserved, true) || in_array($enclosure, $reserved, true)
        ) {
            throw new InvalidArgumentException('The CSV delimiter and enclosure must be two different single characters');
        }
        if (!in_array($eol, ["\n", "\r\n"], true)) {
            throw new InvalidArgumentException('The CSV line ending must be "\n" or "\r\n"');
        }
    }

    /**
     * Encode one row, or a list of rows. Columns appear in the order in which the
     * rows first use them, so a row may leave out cells.
     *
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $options
     */
    public function encode(array $data, array $options = []): string
    {
        $rows = array_is_list($data) ? $data : [$data];

        $columns = [];
        foreach ($rows as $row) {
            if (!is_array($row) || ($row !== [] && array_is_list($row))) {
                throw new SerializationException('CSV needs an object or a list of objects');
            }
            $columns += array_fill_keys(array_keys($row), true);
        }
        if ($columns === []) {
            return '';
        }
        $columns = array_keys($columns);

        $lines = $this->line(array_map($this->text(...), $columns));
        foreach ($rows as $row) {
            /** @var array<array-key, mixed> $row */
            $lines .= $this->line(array_map(fn(int|string $column): string => $this->cell($row[$column] ?? null), $columns));
        }

        return ($this->bom ? self::BOM : '') . $lines;
    }

    /**
     * Decode into a list of rows, each with the names of the header as keys.
     *
     * @return list<array<string, string>>
     */
    public function decode(string $data): array
    {
        if (str_starts_with($data, self::BOM)) {
            $data = substr($data, strlen(self::BOM));
        }
        if (trim($data, "\r\n") === '') {
            return [];
        }
        // PHP would read a missing quote as one cell up to the end of the file.
        if (substr_count($data, $this->enclosure) % 2 !== 0) {
            throw DeserializationException::invalidData('the CSV has a quote that is not closed');
        }

        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            throw DeserializationException::invalidData('the CSV could not be read');
        }

        try {
            fwrite($stream, $data);
            rewind($stream);

            $header = null;
            $rows = [];
            $number = 0;
            while (($cells = fgetcsv($stream, null, $this->delimiter, $this->enclosure, '')) !== false) {
                $number++;
                if ($cells === [null]) {
                    continue; // An empty line.
                }
                $cells = array_map(static fn(?string $cell): string => $cell ?? '', $cells);

                if ($header === null) {
                    $header = array_map(trim(...), $cells);
                    if (count(array_unique($header)) !== count($header)) {
                        throw DeserializationException::invalidData('the CSV header uses a name twice');
                    }
                    continue;
                }
                if (count($cells) !== count($header)) {
                    throw DeserializationException::invalidData(sprintf(
                        'CSV row %d has %d cells, but the header has %d',
                        $number,
                        count($cells),
                        count($header),
                    ));
                }
                $rows[] = array_combine($header, $cells);
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    public function supportsFormat(string $format): bool
    {
        return $format === 'csv';
    }

    // ── Internal ───────────────────────────────────────────────

    /**
     * @param list<string> $cells
     */
    private function line(array $cells): string
    {
        // An empty line means "no row", so a row with one empty cell needs quotes.
        if ($cells === ['']) {
            return $this->enclosure . $this->enclosure . $this->eol;
        }

        $special = $this->delimiter . $this->enclosure . "\r\n";
        $quoted = [];
        foreach ($cells as $cell) {
            $quoted[] = strpbrk($cell, $special) === false && trim($cell) === $cell
                ? $cell
                : $this->enclosure . str_replace($this->enclosure, $this->enclosure . $this->enclosure, $cell) . $this->enclosure;
        }

        return implode($this->delimiter, $quoted) . $this->eol;
    }

    private function cell(mixed $value): string
    {
        if (is_string($value)) {
            return $this->text($value);
        }
        if ($value === null) {
            return '';
        }

        try {
            // JSON also gives true/false, and floats with all their digits.
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new SerializationException("A value does not fit in a CSV cell: {$e->getMessage()}", 0, $e);
        }
    }

    private function text(int|string $value): string
    {
        $value = (string) $value;

        return $this->escapeFormulas && $value !== '' && str_contains("=+-@\t\r", $value[0])
            ? "'" . $value
            : $value;
    }
}
