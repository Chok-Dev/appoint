<?php

namespace Tests\Unit;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\TimeSlot;
use App\Services\TimeSlotExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

/**
 * These tests never touch the database: models are built in memory.
 */
class TimeSlotExportServiceTest extends TestCase
{
    private function makeSlot(array $attrs, string $clinic = 'คลินิกอายุรกรรม', string $doctor = 'นพ.ทดสอบ'): TimeSlot
    {
        $slot = new TimeSlot($attrs);
        $slot->setRelation('clinic', new Clinic(['name' => $clinic]));
        $slot->setRelation('doctor', new Doctor(['name' => $doctor]));

        return $slot;
    }

    private function exportToSheet(iterable $slots): Worksheet
    {
        $response = (new TimeSlotExportService())->export($slots, Request::create('/timeslots/export'));

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $binary = ob_get_clean();

        $path = tempnam(sys_get_temp_dir(), 'tsx');
        file_put_contents($path, $binary);

        try {
            return IOFactory::load($path)->getActiveSheet();
        } finally {
            @unlink($path);
        }
    }

    private function slots(): array
    {
        return [
            $this->makeSlot([
                'date' => '2026-12-10', 'start_time' => '09:00:00', 'end_time' => '10:00:00',
                'max_appointments' => 5, 'booked_appointments' => 2, 'is_active' => true,
            ]),
            $this->makeSlot([
                'date' => '2026-12-11', 'start_time' => '13:00:00', 'end_time' => '14:30:00',
                'max_appointments' => 3, 'booked_appointments' => 4, 'is_active' => false,
            ]),
        ];
    }

    public function test_exports_rows_and_totals_from_a_collection(): void
    {
        $sheet = $this->exportToSheet(new Collection($this->slots()));

        // Header is row 4, data starts at row 5.
        $this->assertSame('ลำดับ', $sheet->getCell('A4')->getValue());
        // Column C is a real Excel date, not text.
        $this->assertSame('2026-12-10', ExcelDate::excelToDateTimeObject($sheet->getCell('C5')->getValue())->format('Y-m-d'));
        $this->assertSame('yyyy-mm-dd', $sheet->getStyle('C5')->getNumberFormat()->getFormatCode());
        $this->assertSame('09:00 - 10:00', $sheet->getCell('G5')->getValue());
        $this->assertSame('คลินิกอายุรกรรม', $sheet->getCell('H5')->getValue());
        $this->assertSame(3, (int) $sheet->getCell('L5')->getValue());
        $this->assertSame('เปิดใช้งาน', $sheet->getCell('M5')->getValue());

        // Overbooked slot: remaining is clamped to 0, status is inactive.
        $this->assertSame(0, (int) $sheet->getCell('L6')->getValue());
        $this->assertSame('ปิดใช้งาน', $sheet->getCell('M6')->getValue());

        // Summary row (row 7).
        $this->assertStringContainsString('2 ช่วงเวลา', $sheet->getCell('A7')->getValue());
        $this->assertSame(8, (int) $sheet->getCell('J7')->getValue());
        $this->assertSame(6, (int) $sheet->getCell('K7')->getValue());
        $this->assertSame(3, (int) $sheet->getCell('L7')->getValue());
    }

    public function test_accepts_a_lazy_collection(): void
    {
        $slots = $this->slots();
        $sheet = $this->exportToSheet(LazyCollection::make(fn () => yield from $slots));

        $this->assertStringContainsString('2 ช่วงเวลา', $sheet->getCell('A7')->getValue());
    }

    public function test_empty_result_shows_message_and_no_summary_row(): void
    {
        $sheet = $this->exportToSheet(new Collection());

        $this->assertStringContainsString('ไม่พบข้อมูล', $sheet->getCell('A5')->getValue());
        $this->assertNull($sheet->getCell('A6')->getValue());
    }
}
