<?php

declare(strict_types=1);

namespace PdfCombine;

use PdfCombine\Contracts\PDFCombinerInterface;
use PdfCombine\Exceptions\PDFCombineException;
use setasign\Fpdi\FpdiException;
use setasign\Fpdi\Tcpdf\Fpdi;

class PDFCombiner implements PDFCombinerInterface
{
    /** @var list<array{type: 'file'|'raw', path: string, pages: list<int>}> */
    private array $files = [];

    private string $orientation = self::ORIENTATION_PORTRAIT;

    private string $unit = self::UNIT_MM;

    /** @var string|array{0: float|int, 1: float|int} */
    private string|array $paperSize = 'A4';

    /** @var array<string, int> */
    private array $pageCountCache = [];

    /**
     * @param  array<int|string, mixed>  $pages  List of 1-indexed page numbers. Empty means all pages.
     */
    public function addFile(string $path, array $pages = []): self
    {
        if (! file_exists($path)) {
            throw PDFCombineException::fileNotFound($path);
        }

        if (! is_readable($path)) {
            throw PDFCombineException::invalidFile($path);
        }

        $this->assertPdfHeader($this->readHeader($path), $path);

        $this->files[] = [
            'type' => 'file',
            'path' => $path,
            'pages' => $this->normalizePages($pages),
        ];

        return $this;
    }

    /**
     * @param  array<int, mixed>  $paths  Each entry is either a path string or a [path, pages] tuple.
     */
    public function addFiles(array $paths): self
    {
        foreach ($paths as $entry) {
            if (is_string($entry)) {
                $this->addFile($entry);
                continue;
            }

            if (is_array($entry) && isset($entry[0]) && is_string($entry[0])) {
                $pages = isset($entry[1]) && is_array($entry[1]) ? $entry[1] : [];
                $this->addFile($entry[0], $pages);
                continue;
            }

            throw new \InvalidArgumentException(
                'addFiles() expects an array of paths or [path, pages] tuples.'
            );
        }

        return $this;
    }

    /**
     * @param  array<int|string, mixed>  $pages  List of 1-indexed page numbers. Empty means all pages.
     */
    public function addRaw(string $content, string $filename = 'document.pdf', array $pages = []): self
    {
        $this->assertPdfHeader(substr($content, 0, 5), $filename);

        $tmpPath = tempnam(sys_get_temp_dir(), 'pdfcombine_');

        if ($tmpPath === false || file_put_contents($tmpPath, $content) === false) {
            throw PDFCombineException::invalidFile($filename);
        }

        $this->files[] = [
            'type' => 'raw',
            'path' => $tmpPath,
            'pages' => $this->normalizePages($pages),
        ];

        return $this;
    }

    public function withOrientation(string $orientation): self
    {
        if (! in_array($orientation, [self::ORIENTATION_PORTRAIT, self::ORIENTATION_LANDSCAPE], true)) {
            throw new \InvalidArgumentException(
                "Invalid orientation '{$orientation}'. Use ORIENTATION_PORTRAIT or ORIENTATION_LANDSCAPE."
            );
        }

        $this->orientation = $orientation;

        return $this;
    }

    public function withUnit(string $unit): self
    {
        $valid = [self::UNIT_MM, self::UNIT_CM, self::UNIT_IN, self::UNIT_PT];

        if (! in_array($unit, $valid, true)) {
            throw new \InvalidArgumentException(
                "Invalid unit '{$unit}'. Use UNIT_MM, UNIT_CM, UNIT_IN, or UNIT_PT."
            );
        }

        $this->unit = $unit;

        return $this;
    }

    /**
     * @param  string|array{0: float|int, 1: float|int}  $size  TCPDF format string (e.g. "A4") or [width, height] in the current unit.
     */
    public function withPaperSize(string|array $size): self
    {
        if (is_array($size)) {
            /** @var array<int|string, mixed> $size */
            $values = array_values($size);

            if (count($values) !== 2 || ! is_numeric($values[0]) || ! is_numeric($values[1])) {
                throw new \InvalidArgumentException(
                    'Paper size array must be [width, height] with two numeric values.'
                );
            }

            $this->paperSize = [(float) $values[0], (float) $values[1]];

            return $this;
        }

        $this->paperSize = $size;

        return $this;
    }

    public function save(string $outputPath): bool
    {
        $this->guardHasFiles();

        $directory = dirname($outputPath);

        if (! is_dir($directory) || ! is_writable($directory)) {
            throw PDFCombineException::saveFailed($outputPath);
        }

        $pdf = $this->buildPdf();

        try {
            $pdf->Output($outputPath, 'F');
        } catch (\Throwable $e) {
            throw PDFCombineException::saveFailed($outputPath, 0, $e);
        }

        return file_exists($outputPath);
    }

    public function download(string $filename = 'combined.pdf'): void
    {
        $this->guardHasFiles();

        $this->buildPdf()->Output($filename, 'D');
    }

    public function stream(string $filename = 'combined.pdf'): string
    {
        $this->guardHasFiles();

        return $this->buildPdf()->Output($filename, 'S');
    }

    public function blob(): string
    {
        return $this->stream('combined.pdf');
    }

    public function getPageCount(): int
    {
        $count = 0;

        foreach ($this->files as $file) {
            $pageCount = $this->getPdfPageCount($file['path']);

            if ($file['pages'] === []) {
                $count += $pageCount;
                continue;
            }

            foreach ($file['pages'] as $page) {
                if ($page >= 1 && $page <= $pageCount) {
                    $count++;
                }
            }
        }

        return $count;
    }

    public function getFileCount(): int
    {
        return count($this->files);
    }

    public function reset(): self
    {
        $this->cleanupTempFiles();
        $this->files = [];
        $this->pageCountCache = [];

        return $this;
    }

    public function resetConfig(): self
    {
        $this->orientation = self::ORIENTATION_PORTRAIT;
        $this->unit = self::UNIT_MM;
        $this->paperSize = 'A4';

        return $this;
    }

    public function __destruct()
    {
        $this->cleanupTempFiles();
    }

    private function buildPdf(): Fpdi
    {
        $pdf = new Fpdi($this->orientation, $this->unit, $this->paperSize);

        foreach ($this->files as $file) {
            try {
                $pageCount = $pdf->setSourceFile($file['path']);
            } catch (FpdiException $e) {
                throw PDFCombineException::invalidFile($file['path'], 0, $e);
            }

            $pagesToImport = $file['pages'] === [] ? range(1, $pageCount) : $file['pages'];

            foreach ($pagesToImport as $page) {
                if ($page < 1 || $page > $pageCount) {
                    throw PDFCombineException::pageOutOfRange($page, $pageCount);
                }

                try {
                    $tplIdx = $pdf->importPage($page);
                    $size = $pdf->getTemplateSize($tplIdx);

                    $orientation = $size['width'] > $size['height']
                        ? self::ORIENTATION_LANDSCAPE
                        : self::ORIENTATION_PORTRAIT;

                    $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                    $pdf->useTemplate($tplIdx, 0, 0, $size['width'], $size['height']);
                } catch (FpdiException $e) {
                    throw PDFCombineException::invalidFile($file['path'], 0, $e);
                }
            }
        }

        return $pdf;
    }

    private function getPdfPageCount(string $path): int
    {
        if (isset($this->pageCountCache[$path])) {
            return $this->pageCountCache[$path];
        }

        try {
            return $this->pageCountCache[$path] = (new Fpdi())->setSourceFile($path);
        } catch (FpdiException $e) {
            throw PDFCombineException::invalidFile($path, 0, $e);
        }
    }

    private function readHeader(string $path): string
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw PDFCombineException::invalidFile($path);
        }

        $header = fread($handle, 5);
        fclose($handle);

        return $header === false ? '' : $header;
    }

    private function assertPdfHeader(string $header, string $label): void
    {
        if (! str_starts_with($header, '%PDF')) {
            throw PDFCombineException::invalidFile($label);
        }
    }

    /**
     * @param  array<int|string, mixed>  $pages
     * @return list<int>
     */
    private function normalizePages(array $pages): array
    {
        $normalized = [];

        foreach ($pages as $page) {
            if (! is_int($page) || $page < 1) {
                throw new \InvalidArgumentException(
                    'Page numbers must be positive integers (1-indexed).'
                );
            }

            $normalized[] = $page;
        }

        return $normalized;
    }

    private function guardHasFiles(): void
    {
        if ($this->files === []) {
            throw PDFCombineException::noFilesAdded();
        }
    }

    private function cleanupTempFiles(): void
    {
        foreach ($this->files as $file) {
            if ($file['type'] === 'raw' && file_exists($file['path'])) {
                @unlink($file['path']);
            }
        }
    }
}
