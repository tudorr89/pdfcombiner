<?php

declare(strict_types=1);

namespace PdfCombine\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static self addFile(string $path, array $pages = [])
 * @method static self addRaw(string $content, string $filename = 'document.pdf', array $pages = [])
 * @method static self withOrientation(string $orientation)
 * @method static self withUnit(string $unit)
 * @method static self withPaperSize(string $size)
 * @method static bool save(string $outputPath)
 * @method static never download(string $filename = 'combined.pdf')
 * @method static string stream(string $filename = 'combined.pdf')
 * @method static string blob()
 * @method static int getPageCount()
 * @method static int getFileCount()
 * @method static self reset()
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
