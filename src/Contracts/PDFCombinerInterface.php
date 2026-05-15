<?php

declare(strict_types=1);

namespace PdfCombine\Contracts;

interface PDFCombinerInterface
{
    public const ORIENTATION_PORTRAIT = 'P';
    public const ORIENTATION_LANDSCAPE = 'L';

    public const UNIT_MM = 'mm';
    public const UNIT_CM = 'cm';
    public const UNIT_IN = 'in';
    public const UNIT_PT = 'pt';

    public const SIZE_A0 = 'A0';
    public const SIZE_A1 = 'A1';
    public const SIZE_A2 = 'A2';
    public const SIZE_A3 = 'A3';
    public const SIZE_A4 = 'A4';
    public const SIZE_A5 = 'A5';
    public const SIZE_A6 = 'A6';
    public const SIZE_LETTER = 'Letter';
    public const SIZE_LEGAL = 'Legal';

    /**
     * @param  array<int|string, mixed>  $pages
     */
    public function addFile(string $path, array $pages = []): self;

    /**
     * @param  array<int, mixed>  $paths
     */
    public function addFiles(array $paths): self;

    /**
     * @param  array<int|string, mixed>  $pages
     */
    public function addRaw(string $content, string $filename = 'document.pdf', array $pages = []): self;

    public function withOrientation(string $orientation): self;

    public function withUnit(string $unit): self;

    /**
     * @param  string|array{0: float|int, 1: float|int}  $size  TCPDF format string (e.g. "A4") or [width, height] in the current unit.
     */
    public function withPaperSize(string|array $size): self;

    public function save(string $outputPath): bool;

    public function download(string $filename = 'combined.pdf'): void;

    public function stream(string $filename = 'combined.pdf'): string;

    public function blob(): string;

    public function getPageCount(): int;

    public function getFileCount(): int;

    public function reset(): self;

    public function resetConfig(): self;
}
