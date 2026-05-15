<?php

declare(strict_types=1);

namespace PdfCombine\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \PdfCombine\Contracts\PDFCombinerInterface addFile(string $path, array<int|string, mixed> $pages = [])
 * @method static \PdfCombine\Contracts\PDFCombinerInterface addFiles(array<int, mixed> $paths)
 * @method static \PdfCombine\Contracts\PDFCombinerInterface addRaw(string $content, string $filename = 'document.pdf', array<int|string, mixed> $pages = [])
 * @method static \PdfCombine\Contracts\PDFCombinerInterface withOrientation(string $orientation)
 * @method static \PdfCombine\Contracts\PDFCombinerInterface withUnit(string $unit)
 * @method static \PdfCombine\Contracts\PDFCombinerInterface withPaperSize(string|array{0: float|int, 1: float|int} $size)
 * @method static bool save(string $outputPath)
 * @method static void download(string $filename = 'combined.pdf')
 * @method static string stream(string $filename = 'combined.pdf')
 * @method static string blob()
 * @method static int getPageCount()
 * @method static int getFileCount()
 * @method static \PdfCombine\Contracts\PDFCombinerInterface reset()
 * @method static \PdfCombine\Contracts\PDFCombinerInterface resetConfig()
 *
 * @see \PdfCombine\PDFCombiner
 */
class PDFCombine extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'pdfcombine';
    }
}
