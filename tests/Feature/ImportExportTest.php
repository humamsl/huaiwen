<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SerialNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-09');
        $this->product(['model_number' => 'HW-PC-001', 'default_warranty_months' => 36]);
    }

    private function csv(string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'csv').'.csv';
        file_put_contents($path, $content);

        return new UploadedFile($path, 'serials.csv', 'text/csv', null, true);
    }

    public function test_csv_import_reports_success_and_failed_rows(): void
    {
        $admin = $this->superAdmin();
        $this->serial('HWEXIST001', '2026-01-01', 12, ['product_id' => Product::first()->id]);

        $csv = "serial_number,model_number,warranty_start_date,warranty_duration_months,customer_name,purchase_date,notes\n"
            ."hwimp0001,HW-PC-001,2026-01-01,24,Alice,2025-12-30,ok\n"
            ."HWIMP0002,hw-pc-001,15/02/2026,,Bob,,\n"            // d/m/Y + default duration
            ."HWIMP0001,HW-PC-001,2026-01-01,24,,,\n"            // duplicate in file
            ."HWEXIST001,HW-PC-001,2026-01-01,24,,,\n"           // already registered
            ."HWIMP0003,UNKNOWN,2026-01-01,24,,,\n"              // unknown model
            ."HWIMP0004,HW-PC-001,not-a-date,24,,,\n"            // bad date
            .",,,,,,\n";                                          // blank row ignored

        $this->actingAs($admin)->post('/admin/import-export/serials', ['file' => $this->csv($csv)])
            ->assertRedirect(route('admin.import-export.index'))
            ->assertSessionHas('warning');

        $report = session('import_report');
        $this->assertSame(6, $report['total']);
        $this->assertSame(2, $report['imported']);
        $this->assertCount(4, $report['failed']);
        $this->assertSame([4, 5, 6, 7], array_column($report['failed'], 'row'));

        $imp2 = SerialNumber::with('warranty')->firstWhere('serial_number', 'HWIMP0002');
        $this->assertSame('2026-02-15', $imp2->warranty->start_date->toDateString());
        $this->assertSame(36, $imp2->warranty->duration_months);
        $this->assertSame('2029-02-15', $imp2->warranty->end_date->toDateString());
        $this->assertDatabaseHas('serial_numbers', ['serial_number' => 'HWIMP0001', 'customer_name' => 'Alice']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'imported']);

        $this->get('/admin/import-export')->assertSee('Import Report')->assertSee('Serial number already registered.');
    }

    public function test_import_can_update_existing_serials(): void
    {
        $this->serial('HWEXIST001', '2026-01-01', 12);
        $csv = "serial_number,model_number,warranty_start_date,warranty_duration_months\nHWEXIST001,HW-PC-001,2026-06-01,24\n";

        $this->actingAs($this->superAdmin())->post('/admin/import-export/serials', ['file' => $this->csv($csv), 'update_existing' => '1']);

        $this->assertSame(1, session('import_report')['updated']);
        $this->assertSame('2028-06-01', SerialNumber::firstWhere('serial_number', 'HWEXIST001')->warranty->end_date->toDateString());
    }

    public function test_xlsx_import(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Serial Number', 'Model Number', 'Warranty Start Date', 'Warranty Duration Months']));
        $writer->addRow(Row::fromValues(['HWXLSX0001', 'HW-PC-001', new \DateTimeImmutable('2026-03-01'), 12]));
        $writer->addRow(Row::fromValues(['HWXLSX0002', 'HW-PC-001', '2026-04-01', 24]));
        $writer->close();

        $file = new UploadedFile($path, 'serials.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($this->superAdmin())->post('/admin/import-export/serials', ['file' => $file])->assertSessionHas('success');

        $this->assertSame(2, session('import_report')['imported']);
        $this->assertSame('2027-03-01', SerialNumber::firstWhere('serial_number', 'HWXLSX0001')->warranty->end_date->toDateString());
    }

    public function test_import_rejects_invalid_files_and_missing_columns(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/import-export/serials', ['file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('file');
        $this->post('/admin/import-export/serials', ['file' => $this->csv("foo,bar\n1,2\n")])->assertSessionHasErrors('file');
        $this->assertSame(0, SerialNumber::count());
    }

    public function test_exports_and_template_downloads(): void
    {
        $this->serial('HWEXPORT01', '2026-01-01', 24, ['customer_name' => 'Exported Customer', 'notes' => '=HYPERLINK("x")']);
        $this->actingAs($this->superAdmin());

        $csv = $this->get('/admin/import-export/export/serials?format=csv')->assertOk()->assertDownload();
        $content = file_get_contents($csv->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString('HWEXPORT01', $content);
        $this->assertStringContainsString('Active', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content); // formula injection neutralised

        $this->get('/admin/import-export/export/serials?format=xlsx&status=active')->assertOk()->assertDownload();
        $this->get('/admin/import-export/export/products?format=csv')->assertOk()->assertDownload();
        $this->get('/admin/import-export/template/xlsx')->assertOk()->assertDownload('serial-number-import-template.xlsx');
        $this->get('/admin/import-export/template/csv')->assertOk()->assertDownload('serial-number-import-template.csv');
        $this->assertDatabaseHas('activity_logs', ['action' => 'exported']);
    }

    public function test_content_editor_cannot_import(): void
    {
        $this->actingAs($this->userWithRole('content-editor'));

        $this->post('/admin/import-export/serials', ['file' => $this->csv("serial_number\n")])->assertForbidden();
        $this->get('/admin/import-export/export/products')->assertOk(); // has data.export
    }
}
