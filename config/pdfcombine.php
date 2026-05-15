<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Page Orientation
    |--------------------------------------------------------------------------
    |
    | Supported: "P" (portrait), "L" (landscape)
    |
    */

    'orientation' => env('PDFCOMBINE_ORIENTATION', 'P'),

    /*
    |--------------------------------------------------------------------------
    | Default Unit of Measurement
    |--------------------------------------------------------------------------
    |
    | Supported: "mm", "cm", "in", "pt"
    |
    */

    'unit' => env('PDFCOMBINE_UNIT', 'mm'),

    /*
    |--------------------------------------------------------------------------
    | Default Paper Size
    |--------------------------------------------------------------------------
    |
    | Standard TCPDF paper formats. Examples: "A4", "A3", "Letter", "Legal".
    | Custom sizes as array: [width, height].
    |
    */

    'paper_size' => env('PDFCOMBINE_PAPER_SIZE', 'A4'),

];
