<?php

namespace App\Services\Questions;

use RuntimeException;

class PdfTextExtractor
{
    public function extract(string $path): string
    {
        if (! is_readable($path)) {
            throw new RuntimeException('The uploaded PDF could not be read.');
        }

        $binary = file_get_contents($path);

        if ($binary === false || $binary === '') {
            throw new RuntimeException('The uploaded PDF is empty.');
        }

        if (! str_starts_with($binary, '%PDF')) {
            throw new RuntimeException('Please upload a valid PDF file.');
        }

        $fromUtility = $this->extractWithPdftotext($path);

        if ($fromUtility !== null && trim($fromUtility) !== '') {
            return $this->normalize($fromUtility);
        }

        $fromStreams = $this->extractFromContentStreams($binary);

        if (trim($fromStreams) === '') {
            throw new RuntimeException('No readable text was found in this PDF. Try a text-based PDF rather than a scanned image.');
        }

        return $this->normalize($fromStreams);
    }

    private function extractWithPdftotext(string $path): ?string
    {
        if (! function_exists('shell_exec')) {
            return null;
        }

        $locator = PHP_OS_FAMILY === 'Windows' ? 'where pdftotext 2>NUL' : 'command -v pdftotext 2>/dev/null';
        $resolved = trim((string) shell_exec($locator));

        if ($resolved === '') {
            return null;
        }

        $binary = strtok($resolved, "\r\n") ?: 'pdftotext';
        $command = escapeshellarg($binary).' -layout -enc UTF-8 '.escapeshellarg($path).' -';
        $output = shell_exec($command);

        return is_string($output) ? $output : null;
    }

    private function extractFromContentStreams(string $binary): string
    {
        $chunks = [];

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binary, $matches) === false) {
            return '';
        }

        foreach ($matches[1] as $stream) {
            $decoded = $this->decodeStream($stream);
            $chunks[] = $this->extractTextOperators($decoded);
        }

        return implode("\n", array_filter($chunks));
    }

    private function decodeStream(string $stream): string
    {
        $decoded = @gzuncompress($stream);

        if ($decoded !== false) {
            return $decoded;
        }

        $decoded = @gzinflate($stream);

        if ($decoded !== false) {
            return $decoded;
        }

        return $stream;
    }

    private function extractTextOperators(string $content): string
    {
        $parts = [];

        if (preg_match_all('/\\((?:\\\\.|[^\\\\)])*\\)\\s*Tj/s', $content, $matches)) {
            foreach ($matches[0] as $match) {
                if (preg_match('/\\((.*)\\)\\s*Tj/s', $match, $inner)) {
                    $parts[] = $this->unescapePdfString($inner[1]);
                }
            }
        }

        if (preg_match_all('/\\[(.*?)\\]\\s*TJ/s', $content, $arrayMatches)) {
            foreach ($arrayMatches[1] as $arrayBody) {
                if (preg_match_all('/\\((?:\\\\.|[^\\\\)])*\\)/s', $arrayBody, $stringMatches)) {
                    foreach ($stringMatches[0] as $stringMatch) {
                        $parts[] = $this->unescapePdfString(substr($stringMatch, 1, -1));
                    }
                }
            }
        }

        return implode(' ', $parts);
    }

    private function unescapePdfString(string $value): string
    {
        return stripcslashes(str_replace(['\\n', '\\r', '\\t'], ["\n", "\r", "\t"], $value));
    }

    private function normalize(string $text): string
    {
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
