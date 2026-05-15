<?php

declare(strict_types=1);

namespace PdfCombine;

use PdfCombine\Contracts\PDFCombinerInterface;
use PdfCombine\Exceptions\PDFCombineException;
use setasign\Fpdi\FpdiException;
use setasign\Fpdi\Tcpdf\Fpdi;

class PDFCombiner implements PDFCombinerInterface
{
    private array $files = [];

    private string $orientation = self::ORIENTATION_PORTRAIT;

    private string $unit = self::UNIT_MM;

    private string $paperSize = 'A4';

    public function addFile(string $path, array $pages = []): self
    {
        if (! file_exists($path)) {
            throw PDFCombineException::fileNotFound($path);
        }

        if (! is_readable($path)) {
            throw PDFCombineException::invalidFile($path);
        }

        $this->validatePdf($path);

        $this->files[] = [
            'type' => 'file',
            'path' => $path,
            'pages' => $pages,
        ];

        return $this;
    }

    public function addRaw(string $content, string $filename = 'document.pdf', array $pages = []): self
    {
        $tmpPath = sys_get_temp_dir() . '/' . uniqid('pdfcombine_', true) . '.pdf';

        if (file_put_contents($tmpPath, $content) === false) {
            throw PDFCombineException::invalidFile($filename);
        }

        try {
            $this->validatePdf($tmpPath);
        } catch (PDFCombineException $e) {
            @unlink($tmpPath);
            throw $e;
        }

        $this->files[] = [
            'type' => 'raw',
            'path' => $tmpPath,
            'filename' => $filename,
            'pages' => $pages,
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

    public function withPaperSize(string $size): self
    {
        $this->paperSize = $size;

        return $this;
    }

    public function save(string $outputPath): bool
    {
        if (empty($this->files)) {
            throw PDFCombineException::noFilesAdded();
        }

        $pdf = $this->buildPdf();

        try {
            $pdf->Output($outputPath, 'F');
        } catch (\Throwable $e) {
            throw PDFCombineException::saveFailed($outputPath, 0, $e);
        }

        $this->cleanupTempFiles();

        return file_exists($outputPath);
    }

    public function download(string $filename = 'combined.pdf'): never
    {
        if (empty($this->files)) {
            throw PDFCombineException::noFilesAdded();
        }

        $pdf = $this->buildPdf();
        $pdf->Output($filename, 'D');
        $this->cleanupTempFiles();

        exit;
    }

    public function stream(string $filename = 'combined.pdf'): string
    {
        if (empty($this->files)) {
            throw PDFCombineException::noFilesAdded();
        }

        $pdf = $this->buildPdf();
        $content = $pdf->Output($filename, 'S');
        $this->cleanupTempFiles();

        return $content;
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

            if (empty($file['pages'])) {
                $count += $pageCount;
            } else {
                foreach ($file['pages'] as $page) {
                    if ($page <= $pageCount) {
                        $count++;
                    }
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
            $pageCount = $pdf->setSourceFile($file['path']);

            $pagesToImport = empty($file['pages'])
                ? range(1, $pageCount)
                : $file['pages'];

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
        $pdf = new Fpdi();

        try {
            return $pdf->setSourceFile($path);
        } catch (FpdiException $e) {
            throw PDFCombineException::invalidFile($path, 0, $e);
        }
    }

    private function validatePdf(string $path): void
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw PDFCombineException::invalidFile($path);
        }

        $header = fread($handle, 5);
        fclose($handle);

        if ($header === false || ! str_starts_with($header, '%PDF')) {
            throw PDFCombineException::invalidFile($path);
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
