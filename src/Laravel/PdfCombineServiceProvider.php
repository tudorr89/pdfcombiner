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

        $this->app->singleton(PDFCombinerInterface::class, function (Application $app) {
            $combiner = new PDFCombiner;

            $combiner
                ->withOrientation($app['config']->get('pdfcombine.orientation', 'P'))
                ->withUnit($app['config']->get('pdfcombine.unit', 'mm'))
                ->withPaperSize($app['config']->get('pdfcombine.paper_size', 'A4'));

            return $combiner;
        });

        $this->app->alias(PDFCombinerInterface::class, 'pdfcombine');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/pdfcombine.php' => config_path('pdfcombine.php'),
        ], 'pdfcombine-config');
    }

    public function provides(): array
    {
        return [PDFCombinerInterface::class, 'pdfcombine'];
    }
}
