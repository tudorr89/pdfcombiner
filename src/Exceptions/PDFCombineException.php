<?php

declare(strict_types=1);

namespace PdfCombine\Exceptions;

use RuntimeException;

class PDFCombineException extends RuntimeException
{
    public static function fileNotFound(string $path): self
    {
        return new self("PDF file not found at path: {$path}");
    }

    public static function invalidFile(string $path): self
    {
        return new self("The file at '{$path}' is not a valid PDF or could not be read.");
    }

    public static function noFilesAdded(): self
    {
        return new self('No PDF files have been added to combine. Call addFile() or addRaw() first.');
    }

    public static function saveFailed(string $path): self
    {
        return new self("Failed to save the combined PDF to: {$path}");
    }

    public static function pageOutOfRange(int $page, int $total): self
    {
        return new self("Requested page {$page} is out of range. The document has {$total} pages.");
    }
}
