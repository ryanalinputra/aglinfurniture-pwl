<?php

namespace Tests\Feature;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ComposerSpikeTest extends TestCase
{
    public function test_dompdf_dapat_menghasilkan_berkas_pdf_valid(): void
    {
        $binary = Pdf::loadHTML('<html><body><h1>Nota AGLIN Furniture</h1><p>Rp 1.250.000</p></body></html>')
            ->setPaper('a5', 'portrait')
            ->output();

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith('%PDF-', $binary);
    }

    public function test_maatwebsite_excel_dapat_menghasilkan_berkas_xlsx_valid(): void
    {
        $export = new class implements FromArray
        {
            /**
             * @return array<int, array<int, string|int>>
             */
            public function array(): array
            {
                return [
                    ['Produk', 'Qty', 'Total'],
                    ['Kasur Springbed Serenity', 2, 4500000],
                ];
            }
        };

        $binary = Excel::raw($export, ExcelWriter::XLSX);

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith("PK\x03\x04", $binary);

        $tempPath = tempnam(sys_get_temp_dir(), 'aglin_xlsx_');
        $this->assertNotFalse($tempPath);

        try {
            file_put_contents($tempPath, $binary);
            $spreadsheet = IOFactory::load($tempPath);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('Produk', $sheet->getCell('A1')->getValue());
            $this->assertSame('Kasur Springbed Serenity', $sheet->getCell('A2')->getValue());
            $this->assertSame(4500000, $sheet->getCell('C2')->getValue());
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_blade_lucide_icons_dapat_dirender(): void
    {
        $rendered = Blade::render('<x-lucide-house class="ui-icon size-[18px]" stroke-width="1.75" />');

        $this->assertStringContainsString('<svg', $rendered);
        $this->assertStringContainsString('ui-icon', $rendered);
    }
}
