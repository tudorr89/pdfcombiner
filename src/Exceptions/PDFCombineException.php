<?php

declare(strict_types=1);

namespace PdfCombine\Exceptions;

use RuntimeException;
use Throwable;

class PDFCombineException extends RuntimeException
{
    public static function fileNotFound(string $path, int $code = 0, ?Throwable $previous = null): self
    {
        return new self("PDF file not found at path: {$path}", $code, $previous);
    }

    public static function invalidFile(string $path, int $code = 0, ?Throwable $previous = null): self
    {
        return new self("The file at '{$path}' is not a valid PDF or could not be read.", $code, $previous);
    }

    public static function noFilesAdded(int $code = 0, ?Throwable $previous = null): self
    {
        return new self('No PDF files have been added to combine. Call addFile() or addRaw() first.', $code, $previous);
    }

    public static function saveFailed(string $path, int $code = 0, ?Throwable $previous = null): self
    {
        return new self("Failed to save the combined PDF to: {$path}", $code, $previous);
    }

    public static function pageOutOfRange(int $page, int $total, int $code = 0, ?Throwable $previous = null): self
    {
        return new self("Requested page {$page} is out of range. The document has {$total} pages.", $code, $previous);
    }
}
