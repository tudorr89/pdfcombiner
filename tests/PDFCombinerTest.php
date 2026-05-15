<?php

declare(strict_types=1);

namespace PdfCombine\Tests;

use PdfCombine\Contracts\PDFCombinerInterface;
use PdfCombine\Exceptions\PDFCombineException;
use PdfCombine\PDFCombiner;
use PHPUnit\Framework\TestCase;

class PDFCombinerTest extends TestCase
{
    private PDFCombinerInterface $combiner;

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

    private function createTestPdf(string $filename): string
    {
        $path = $this->fixturesDir . '/' . $filename;

        if (file_exists($path)) {
            return $path;
        }

        $pdf = new \TCPDF(PDFCombinerInterface::ORIENTATION_PORTRAIT, PDFCombinerInterface::UNIT_MM, PDFCombinerInterface::SIZE_A4);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, 'Test page for ' . $filename, 0, 1);
        $pdf->Output($path, 'F');

        return $path;
    }

    public function test_add_file(): void
    {
        $path = $this->createTestPdf('single.pdf');

        $result = $this->combiner->addFile($path);

        $this->assertSame($this->combiner, $result);
        $this->assertSame(1, $this->combiner->getFileCount());
    }

    public function test_add_file_throws_on_missing_file(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->combiner->addFile('/nonexistent/file.pdf');
    }

    public function test_add_raw(): void
    {
        $path = $this->createTestPdf('raw.pdf');
        $content = file_get_contents($path);

        $this->combiner->addRaw($content, 'test.pdf');

        $this->assertSame(1, $this->combiner->getFileCount());
    }

    public function test_get_page_count(): void
    {
        $path1 = $this->createTestPdf('doc1.pdf');
        $path2 = $this->createTestPdf('doc2.pdf');

        $this->combiner
            ->addFile($path1)
            ->addFile($path2);

        $this->assertSame(2, $this->combiner->getPageCount());
    }

    public function test_combine_multiple_files(): void
    {
        $path1 = $this->createTestPdf('merge1.pdf');
        $path2 = $this->createTestPdf('merge2.pdf');
        $output = $this->fixturesDir . '/combined_output.pdf';

        $this->combiner
            ->addFile($path1)
            ->addFile($path2)
            ->save($output);

        $this->assertFileExists($output);
        unlink($output);
    }

    public function test_combine_specific_pages(): void
    {
        $pdf = new \TCPDF(PDFCombinerInterface::ORIENTATION_PORTRAIT, PDFCombinerInterface::UNIT_MM, PDFCombinerInterface::SIZE_A4);
        $pdf->AddPage();
        $pdf->AddPage();
        $pdf->AddPage();
        $pdf->Output($this->fixturesDir . '/multipage.pdf', 'F');

        $output = $this->fixturesDir . '/selected_pages.pdf';

        $this->combiner
            ->addFile($this->fixturesDir . '/multipage.pdf', [1, 3])
            ->save($output);

        $this->assertFileExists($output);
        unlink($output);
    }

    public function test_reset_clears_state(): void
    {
        $path = $this->createTestPdf('reset.pdf');

        $this->combiner->addFile($path);
        $this->assertSame(1, $this->combiner->getFileCount());

        $this->combiner->reset();
        $this->assertSame(0, $this->combiner->getFileCount());
    }

    public function test_stream_returns_content(): void
    {
        $path = $this->createTestPdf('stream.pdf');

        $content = $this->combiner
            ->addFile($path)
            ->stream();

        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_blob_returns_content(): void
    {
        $path = $this->createTestPdf('blob.pdf');

        $content = $this->combiner
            ->addFile($path)
            ->blob();

        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_throws_when_no_files_added_for_save(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->combiner->save('/tmp/empty.pdf');
    }

    public function test_throws_when_no_files_added_for_stream(): void
    {
        $this->expectException(PDFCombineException::class);
        $this->combiner->stream();
    }

    public function test_orientation_setter(): void
    {
        $result = $this->combiner->withOrientation(PDFCombinerInterface::ORIENTATION_LANDSCAPE);

        $this->assertSame($this->combiner, $result);
    }

    public function test_orientation_throws_on_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->combiner->withOrientation('X');
    }

    public function test_unit_setter(): void
    {
        $result = $this->combiner->withUnit(PDFCombinerInterface::UNIT_CM);

        $this->assertSame($this->combiner, $result);
    }

    public function test_paper_size_setter(): void
    {
        $result = $this->combiner->withPaperSize(PDFCombinerInterface::SIZE_A3);
        $this->assertSame($this->combiner, $result);

        $result = $this->combiner->withPaperSize(PDFCombinerInterface::SIZE_A6);
        $this->assertSame($this->combiner, $result);
    }

    public function test_add_file_rejects_non_pdf(): void
    {
        $txtPath = $this->fixturesDir . '/not-a-pdf.txt';
        file_put_contents($txtPath, 'This is not a PDF.');

        $this->expectException(PDFCombineException::class);
        $this->combiner->addFile($txtPath);

        unlink($txtPath);
    }

    public function test_page_out_of_range(): void
    {
        $path = $this->createTestPdf('range.pdf');

        $this->expectException(PDFCombineException::class);
        $this->combiner
            ->addFile($path, [999])
            ->stream();
    }

    protected function tearDown(): void
    {
        $this->combiner->reset();

        $files = glob($this->fixturesDir . '/*');
        foreach ($files as $file) {
            @unlink($file);
        }

        if (is_dir($this->fixturesDir)) {
            @rmdir($this->fixturesDir);
        }

        parent::tearDown();
    }
}
