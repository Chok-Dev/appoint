<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TimeSlotExportService
{
    /**
     * Export time slots to Excel (.xlsx) file.
     *
     * @param  iterable  $timeSlots  Collection or LazyCollection of TimeSlot models
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function export($timeSlots, Request $request): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('ช่วงเวลาการนัดหมาย');

        // Show grid lines
        $sheet->setShowGridLines(true);

        // Title Block
        $sheet->setCellValue('A1', 'รายงานช่วงเวลาการนัดหมาย (Time Slots)');
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(32);

        // Filter details
        $filters = [];
        if ($request->filled('clinic_id')) {
            $clinic = Clinic::find($request->clinic_id);
            if ($clinic) {
                $filters[] = 'คลินิก: ' . $clinic->name;
            }
        }
        if ($request->filled('doctor_id')) {
            $doctor = Doctor::find($request->doctor_id);
            if ($doctor) {
                $filters[] = 'แพทย์: ' . $doctor->name;
            }
        }
        if ($request->filled('date_range')) {
            $filters[] = 'ช่วงวันที่: ' . $request->date_range;
        } elseif ($request->filled('date')) {
            $filters[] = 'วันที่: ' . $request->date;
        } else {
            $filters[] = 'ช่วงวันที่: ตั้งแต่วันนี้เป็นต้นไป (' . Carbon::today()->thaidate('j M Y') . ')';
        }

        $nowThai = Carbon::now()->thaidate('j F Y') . ' เวลา ' . Carbon::now()->format('H:i') . ' น.';
        $filters[] = 'ส่งออกข้อมูลเมื่อ: ' . $nowThai;

        $sheet->setCellValue('A2', implode(' | ', $filters));
        $sheet->mergeCells('A2:M2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->getColor()->setRGB('4B5563');
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Table Headers
        $headers = [
            'A' => 'ลำดับ',
            'B' => 'วันที่ (พ.ศ.)',
            'C' => 'วันที่ (ค.ศ.)',
            'D' => 'วันในสัปดาห์',
            'E' => 'เวลาเริ่มต้น',
            'F' => 'เวลาสิ้นสุด',
            'G' => 'ช่วงเวลา',
            'H' => 'คลินิก',
            'I' => 'แพทย์',
            'J' => 'จำนวนรับสูงสุด',
            'K' => 'นัดหมายแล้ว',
            'L' => 'คงเหลือ',
            'M' => 'สถานะ',
        ];

        $headerRow = 4;
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        foreach ($headers as $col => $text) {
            $sheet->setCellValue($col . $headerRow, $text);
        }

        $headerRange = 'A' . $headerRow . ':M' . $headerRow;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E40AF'], // Professional Navy/Blue
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '1D4ED8'],
                ],
            ],
        ]);

        // Data Rows
        $currentRow = $headerRow + 1;
        $index = 1;
        $totalMax = 0;
        $totalBooked = 0;
        $totalRemaining = 0;

        $alignments = [
            'A' => Alignment::HORIZONTAL_CENTER,
            'B' => Alignment::HORIZONTAL_CENTER,
            'C' => Alignment::HORIZONTAL_CENTER,
            'D' => Alignment::HORIZONTAL_CENTER,
            'E' => Alignment::HORIZONTAL_CENTER,
            'F' => Alignment::HORIZONTAL_CENTER,
            'G' => Alignment::HORIZONTAL_CENTER,
            'H' => Alignment::HORIZONTAL_LEFT,
            'I' => Alignment::HORIZONTAL_LEFT,
            'J' => Alignment::HORIZONTAL_RIGHT,
            'K' => Alignment::HORIZONTAL_RIGHT,
            'L' => Alignment::HORIZONTAL_RIGHT,
            'M' => Alignment::HORIZONTAL_CENTER,
        ];

        // $timeSlots may be a LazyCollection, so iterate once and count as we go.
        foreach ($timeSlots as $slot) {
            $dateCarbon = Carbon::parse($slot->date);
            $startTime = Carbon::parse($slot->start_time)->format('H:i');
            $endTime = Carbon::parse($slot->end_time)->format('H:i');
            $remaining = max(0, $slot->max_appointments - $slot->booked_appointments);

            $totalMax += (int) $slot->max_appointments;
            $totalBooked += (int) $slot->booked_appointments;
            $totalRemaining += $remaining;

            $values = [
                'A' => $index,
                'B' => $dateCarbon->thaidate('j M Y'),
                'C' => ExcelDate::PHPToExcel($dateCarbon->copy()->startOfDay()),
                'D' => $dateCarbon->thaidate('l'),
                'E' => $startTime,
                'F' => $endTime,
                'G' => $startTime . ' - ' . $endTime,
                'H' => $slot->clinic->name ?? '-',
                'I' => $slot->doctor->name ?? '-',
                'J' => (int) $slot->max_appointments,
                'K' => (int) $slot->booked_appointments,
                'L' => $remaining,
                'M' => $slot->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน',
            ];
            foreach ($values as $col => $value) {
                $sheet->setCellValue($col . $currentRow, $value);
                $sheet->getStyle($col . $currentRow)->getAlignment()->setHorizontal($alignments[$col]);
            }

            // Real Excel date (sortable / filterable), displayed as yyyy-mm-dd
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('yyyy-mm-dd');

            $sheet->getRowDimension($currentRow)->setRowHeight(22);

            // Zebra striping
            $sheet->getStyle('A' . $currentRow . ':M' . $currentRow)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => ($index % 2 === 0) ? 'F8FAFC' : 'FFFFFF'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Status text color
            $sheet->getStyle('M' . $currentRow)->getFont()->getColor()
                ->setRGB($slot->is_active ? '16A34A' : 'DC2626');

            $currentRow++;
            $index++;
        }

        $slotCount = $index - 1;

        if ($slotCount === 0) {
            $sheet->setCellValue('A' . $currentRow, 'ไม่พบข้อมูลช่วงเวลาการนัดหมายตามเงื่อนไขที่ระบุ');
            $sheet->mergeCells('A' . $currentRow . ':M' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(28);
            $sheet->getStyle('A' . $currentRow . ':M' . $currentRow)->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '6B7280']],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB'],
                    ],
                ],
            ]);
        } else {
            // Summary row
            $summaryRow = $currentRow;
            $sheet->getRowDimension($summaryRow)->setRowHeight(25);
            $sheet->setCellValue('A' . $summaryRow, 'รวมทั้งหมด (' . $slotCount . ' ช่วงเวลา)');
            $sheet->mergeCells('A' . $summaryRow . ':I' . $summaryRow);
            $sheet->setCellValue('J' . $summaryRow, $totalMax);
            $sheet->setCellValue('K' . $summaryRow, $totalBooked);
            $sheet->setCellValue('L' . $summaryRow, $totalRemaining);

            $sheet->getStyle('A' . $summaryRow . ':M' . $summaryRow)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => '0F172A'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getStyle('A' . $summaryRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('J' . $summaryRow . ':L' . $summaryRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        // Auto-fit column widths
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'timeslots_export_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return new StreamedResponse(
            function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            },
            200,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0, no-cache, must-revalidate',
                'Pragma' => 'public',
            ]
        );
    }
}
