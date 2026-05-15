<?php

declare(strict_types=1);

namespace PdfCombine\Tests;

use PdfCombine\Contracts\PDFCombinerInterface;
use PdfCombine\Exceptions\PDFCombineException;
use PdfCombine\PDFCombiner;
use PHPUnit\Framework\TestCase;

class PDFCombinerTest extends TestCase
{
    private PDFCombiner $combiner;

    private string $fixturesDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->combiner = new PDFCombiner;
        $this->fixturesDir = __DIR__ . '/fixtures';

        if (! is_dir($this->fixturesDir)) {
            mkdir($this->fixturesDir, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        $this->combiner->reset();

        foreach (glob($this->fixturesDir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        if (is_dir($this->fixturesDir)) {
            @rmdir($this->fixturesDir);
        }

        parent::tearDown();
    }

    private function createTestPdf(string $filename, int $pages = 1): string
    {
        $path = $this->fixturesDir . '/' . $filename;

        if (file_exists($path)) {
            return $path;
        }

        $pdf = new \TCPDF(
            PDFCombinerInterface::ORIENTATION_PORTRAIT,
            PDFCombinerInterface::UNIT_MM,
            PDFCombinerInterface::SIZE_A4
        );
        $pdf->SetFont('helvetica', '', 12);

        for ($i = 1; $i <= $pages; $i++) {
            $pdf->AddPage();
            $pdf->Cell(0, 10, "Page {$i} of {$filename}", 0, 1);
        }

        $pdf->Output($path, 'F');

        return $path;
    }

    public function test_add_file_returns_self_and_increments_count(): void
    {
        $path = $this->createTestPdf('single.pdf');

        $result = $this->combiner->addFile($path);

        $this->assertSame($this->combiner, $result);
        $this->assertSame(1, $this->combiner->getFileCount());
    }

    public function test_add_file_throws_on_missing_file(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->expectExceptionMessage('PDF file not found');

        $this->combiner->addFile('/nonexistent/file.pdf');
    }

    public function test_add_files_accepts_paths_and_tuples(): void
    {
        $a = $this->createTestPdf('a.pdf', 2);
        $b = $this->createTestPdf('b.pdf', 3);

        $this->combiner->addFiles([
            $a,
            [$b, [1, 3]],
        ]);

        $this->assertSame(2, $this->combiner->getFileCount());
        $this->assertSame(2 + 2, $this->combiner->getPageCount());
    }

    public function test_add_files_rejects_invalid_entry(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->combiner->addFiles([123]);
    }

    public function test_add_raw_accepts_valid_pdf(): void
    {
        $path = $this->createTestPdf('raw.pdf');
        $content = (string) file_get_contents($path);

        $this->combiner->addRaw($content, 'test.pdf');

        $this->assertSame(1, $this->combiner->getFileCount());
    }

    public function test_add_raw_rejects_non_pdf_content_without_writing_disk(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->combiner->addRaw('not a pdf', 'fake.pdf');
    }

    public function test_get_page_count_with_filters(): void
    {
        $a = $this->createTestPdf('count-a.pdf', 5);
        $b = $this->createTestPdf('count-b.pdf', 2);

        $this->combiner
            ->addFile($a, [1, 3, 99])
            ->addFile($b);

        $this->assertSame(2 + 2, $this->combiner->getPageCount());
    }

    public function test_save_produces_file(): void
    {
        $a = $this->createTestPdf('merge1.pdf');
        $b = $this->createTestPdf('merge2.pdf');
        $output = $this->fixturesDir . '/combined.pdf';

        $this->combiner->addFile($a)->addFile($b)->save($output);

        $this->assertFileExists($output);
        $this->assertStringStartsWith('%PDF', (string) file_get_contents($output));
    }

    public function test_combine_specific_pages(): void
    {
        $path = $this->createTestPdf('multi.pdf', 3);
        $output = $this->fixturesDir . '/selected.pdf';

        $this->combiner->addFile($path, [1, 3])->save($output);

        $this->assertFileExists($output);
    }

    public function test_reset_clears_queue_but_preserves_config(): void
    {
        $path = $this->createTestPdf('reset.pdf');

        $this->combiner
            ->withOrientation(PDFCombinerInterface::ORIENTATION_LANDSCAPE)
            ->withPaperSize(PDFCombinerInterface::SIZE_A3)
            ->addFile($path)
            ->reset();

        $this->assertSame(0, $this->combiner->getFileCount());

        $reflection = new \ReflectionObject($this->combiner);
        $orientation = $reflection->getProperty('orientation');
        $paperSize = $reflection->getProperty('paperSize');

        $this->assertSame('L', $orientation->getValue($this->combiner));
        $this->assertSame('A3', $paperSize->getValue($this->combiner));
    }

    public function test_reset_config_restores_defaults(): void
    {
        $this->combiner
            ->withOrientation(PDFCombinerInterface::ORIENTATION_LANDSCAPE)
            ->withUnit(PDFCombinerInterface::UNIT_IN)
            ->withPaperSize(PDFCombinerInterface::SIZE_LEGAL)
            ->resetConfig();

        $reflection = new \ReflectionObject($this->combiner);

        $this->assertSame('P', $reflection->getProperty('orientation')->getValue($this->combiner));
        $this->assertSame('mm', $reflection->getProperty('unit')->getValue($this->combiner));
        $this->assertSame('A4', $reflection->getProperty('paperSize')->getValue($this->combiner));
    }

    public function test_stream_and_blob_return_pdf_content(): void
    {
        $path = $this->createTestPdf('stream.pdf');

        $this->combiner->addFile($path);

        $this->assertStringStartsWith('%PDF', $this->combiner->stream());
        $this->assertStringStartsWith('%PDF', $this->combiner->blob());
    }

    public function test_save_throws_when_no_files_added(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->combiner->save($this->fixturesDir . '/empty.pdf');
    }

    public function test_stream_throws_when_no_files_added(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->combiner->stream();
    }

    public function test_orientation_setter_rejects_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->combiner->withOrientation('X');
    }

    public function test_unit_setter_rejects_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->combiner->withUnit('parsecs');
    }

    public function test_paper_size_accepts_string_and_array(): void
    {
        $this->combiner->withPaperSize(PDFCombinerInterface::SIZE_A3);
        $this->combiner->withPaperSize([210, 297]);

        $this->expectException(\InvalidArgumentException::class);
        $this->combiner->withPaperSize([210]);
    }

    public function test_pages_must_be_positive_integers(): void
    {
        $path = $this->createTestPdf('pages.pdf');

        $this->expectException(\InvalidArgumentException::class);
        $this->combiner->addFile($path, [0]);
    }

    public function test_add_file_rejects_non_pdf(): void
    {
        $txt = $this->fixturesDir . '/not-a-pdf.txt';
        file_put_contents($txt, 'plain text');

        $this->expectException(PDFCombineException::class);
        $this->combiner->addFile($txt);
    }

    public function test_page_out_of_range(): void
    {
        $path = $this->createTestPdf('range.pdf');

        $this->expectException(PDFCombineException::class);
        $this->combiner->addFile($path, [999])->stream();
    }

    public function test_save_throws_when_output_directory_unwritable(): void
    {
        $path = $this->createTestPdf('save.pdf');
        $this->combiner->addFile($path);

        $this->expectException(PDFCombineException::class);
        $this->expectExceptionMessage('Failed to save');

        $this->combiner->save('/this/path/does/not/exist/out.pdf');
    }

    public function test_exception_factories_accept_previous(): void
    {
        $previous = new \RuntimeException('inner');

        $e = PDFCombineException::invalidFile('/x.pdf', 0, $previous);

        $this->assertSame($previous, $e->getPrevious());
    }
}
