<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Group;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Window (days) before/after today shown on the daily trend chart. */
    private const TREND_DAYS_BACK = 14;
    private const TREND_DAYS_AHEAD = 14;
    private const CLINIC_LIMIT = 8;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        // Admin sees everything; a regular user sees only their own appointments.
        $scoped = fn () => Appointment::query()
            ->when(!$isAdmin, fn ($q) => $q->where('appointments.user_id', $user->id));

        $statusCounts = $scoped()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $total = array_sum($statusCounts);
        $count = fn (string $s) => (int) ($statusCounts[$s] ?? 0);

        // Rates are only meaningful against appointments that have been resolved.
        $attended = $count('completed');
        $missed = $count('missed');
        $resolved = $attended + $missed;

        $kpi = [
            'total' => $total,
            'pending' => $count('pending'),
            'confirmed' => $count('confirmed'),
            'completed' => $attended,
            'cancelled' => $count('cancelled'),
            'missed' => $missed,
            'attendance_rate' => $resolved > 0 ? round($attended / $resolved * 100, 1) : null,
        ];

        $charts = [
            'status' => $this->statusChart($statusCounts),
            'trend' => $this->trendChart($scoped),
            'weekday' => $this->weekdayChart($scoped),
            'clinics' => $this->clinicChart($scoped),
        ];

        if ($isAdmin) {
            $charts['capacity'] = $this->capacityChart();
        }

        $counts = $isAdmin ? [
            'clinics' => Clinic::count(),
            'doctors' => Doctor::count(),
            'groups' => Group::count(),
        ] : null;

        return view('dashboard', compact('kpi', 'charts', 'counts', 'isAdmin'));
    }

    private function statusChart(array $statusCounts): array
    {
        $labels = [
            'completed' => 'เสร็จสิ้น',
            'confirmed' => 'ยืนยันแล้ว',
            'pending' => 'รอดำเนินการ',
            'missed' => 'ไม่มาตามนัด',
            'cancelled' => 'ยกเลิก',
        ];

        $rows = [];
        foreach ($labels as $key => $label) {
            $rows[] = ['key' => $key, 'label' => $label, 'value' => (int) ($statusCounts[$key] ?? 0)];
        }

        return $rows;
    }

    /** Appointments per appointment date, zero-filled so gaps show as zero. */
    private function trendChart(\Closure $scoped): array
    {
        $from = Carbon::today()->subDays(self::TREND_DAYS_BACK);
        $to = Carbon::today()->addDays(self::TREND_DAYS_AHEAD);

        $byDate = $scoped()
            ->join('time_slots', 'time_slots.id', '=', 'appointments.time_slot_id')
            ->whereBetween('time_slots.date', [$from->toDateString(), $to->toDateString()])
            ->where('appointments.status', '!=', 'cancelled')
            ->select(DB::raw('DATE(time_slots.date) as d'), DB::raw('COUNT(*) as total'))
            ->groupBy('d')
            ->pluck('total', 'd');

        $points = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $points[] = [
                'date' => $day->toDateString(),
                'label' => $day->thaidate('j M'),
                'value' => (int) ($byDate[$day->toDateString()] ?? 0),
                'today' => $day->isToday(),
            ];
        }

        return $points;
    }

    /** Appointments by weekday (Mon..Sun) of the appointment date. */
    private function weekdayChart(\Closure $scoped): array
    {
        // MySQL WEEKDAY(): 0 = Monday ... 6 = Sunday
        $byDay = $scoped()
            ->join('time_slots', 'time_slots.id', '=', 'appointments.time_slot_id')
            ->where('appointments.status', '!=', 'cancelled')
            ->select(DB::raw('WEEKDAY(time_slots.date) as wd'), DB::raw('COUNT(*) as total'))
            ->groupBy('wd')
            ->pluck('total', 'wd');

        $names = ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์', 'อาทิตย์'];

        return collect($names)->map(fn ($name, $i) => [
            'label' => $name,
            'value' => (int) ($byDay[$i] ?? 0),
        ])->all();
    }

    private function clinicChart(\Closure $scoped): array
    {
        return $scoped()
            ->join('clinics', 'clinics.id', '=', 'appointments.clinic_id')
            ->where('appointments.status', '!=', 'cancelled')
            ->select('clinics.name', DB::raw('COUNT(*) as total'))
            ->groupBy('clinics.id', 'clinics.name')
            ->orderByDesc('total')
            ->limit(self::CLINIC_LIMIT)
            ->get()
            ->map(fn ($r) => ['label' => $r->name, 'value' => (int) $r->total])
            ->all();
    }

    /** Booked vs remaining capacity of active slots for the next 14 days. */
    private function capacityChart(): array
    {
        $from = Carbon::today();
        $to = Carbon::today()->addDays(13);

        $rows = TimeSlot::query()
            ->where('is_active', true)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->select(
                DB::raw('DATE(date) as d'),
                DB::raw('SUM(max_appointments) as capacity'),
                DB::raw('SUM(LEAST(booked_appointments, max_appointments)) as booked')
            )
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $points = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $row = $rows[$day->toDateString()] ?? null;
            $capacity = (int) ($row->capacity ?? 0);
            $booked = (int) ($row->booked ?? 0);
            $points[] = [
                'label' => $day->thaidate('j M'),
                'booked' => $booked,
                'remaining' => max(0, $capacity - $booked),
            ];
        }

        return $points;
    }
}
