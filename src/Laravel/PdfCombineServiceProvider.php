<?php

declare(strict_types=1);

namespace PdfCombine\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use PdfCombine\Contracts\PDFCombinerInterface;
use PdfCombine\PDFCombiner;

class PdfCombineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/pdfcombine.php',
            'pdfcombine'
        );

        $this->app->bind(PDFCombinerInterface::class, function (Application $app): PDFCombiner {
            $config = $app['config']->get('pdfcombine', []);

            return (new PDFCombiner)
                ->withOrientation($config['orientation'] ?? PDFCombinerInterface::ORIENTATION_PORTRAIT)
                ->withUnit($config['unit'] ?? PDFCombinerInterface::UNIT_MM)
                ->withPaperSize($config['paper_size'] ?? PDFCombinerInterface::SIZE_A4);
        });

        $this->app->alias(PDFCombinerInterface::class, 'pdfcombine');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/pdfcombine.php' => $this->app->configPath('pdfcombine.php'),
            ], 'pdfcombine-config');
        }
    }

    /**
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [PDFCombinerInterface::class, 'pdfcombine'];
    }
}
