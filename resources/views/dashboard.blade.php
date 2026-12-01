@extends('layouts.backend')

@section('content')
  <!-- Page Content -->
  <div class="content dash-viz">

    <!-- KPI tiles -->
    <div class="row">
      <div class="col-6 col-xl">
        <a class="block block-rounded block-link-shadow dash-kpi" href="{{ route('appointments.index') }}">
          <div class="block-content block-content-full">
            <div class="dash-kpi-label"><i class="fa fa-calendar me-1"></i>
              {{ $isAdmin ? 'นัดหมายทั้งหมด' : 'นัดหมายของฉัน' }}</div>
            <div class="dash-kpi-value">{{ number_format($kpi['total']) }}</div>
            <div class="dash-kpi-sub">ยืนยันแล้ว {{ number_format($kpi['confirmed']) }}</div>
          </div>
        </a>
      </div>
      <div class="col-6 col-xl">
        <div class="block block-rounded dash-kpi">
          <div class="block-content block-content-full">
            <div class="dash-kpi-label"><i class="fa fa-clock me-1"></i> รอดำเนินการ</div>
            <div class="dash-kpi-value">{{ number_format($kpi['pending']) }}</div>
            <div class="dash-kpi-sub">รอการยืนยัน</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-xl">
        <div class="block block-rounded dash-kpi">
          <div class="block-content block-content-full">
            <div class="dash-kpi-label"><i class="fa fa-check me-1"></i> เสร็จสิ้นแล้ว</div>
            <div class="dash-kpi-value">{{ number_format($kpi['completed']) }}</div>
            <div class="dash-kpi-sub">ยกเลิก {{ number_format($kpi['cancelled']) }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-xl">
        <div class="block block-rounded dash-kpi">
          <div class="block-content block-content-full">
            <div class="dash-kpi-label"><i class="fa fa-user-times me-1"></i> ไม่มาตามนัด</div>
            <div class="dash-kpi-value">{{ number_format($kpi['missed']) }}</div>
            <div class="dash-kpi-sub">ไม่มาตามที่นัดไว้</div>
          </div>
        </div>
      </div>
      <div class="col-12 col-xl">
        <div class="block block-rounded dash-kpi dash-kpi-accent">
          <div class="block-content block-content-full">
            <div class="dash-kpi-label"><i class="fa fa-percent me-1"></i> อัตราการมาตามนัด</div>
            <div class="dash-kpi-value">
              {{ $kpi['attendance_rate'] !== null ? $kpi['attendance_rate'] . '%' : '-' }}
            </div>
            <div class="dash-kpi-sub">จากนัดที่สิ้นสุดแล้ว</div>
          </div>
        </div>
      </div>
    </div>

    @if ($isAdmin)
      <div class="dash-entities mb-4">
        <a href="{{ route('clinics.index') }}"><i class="fa fa-hospital me-1"></i> คลินิก <strong>{{ $counts['clinics'] }}</strong></a>
        <a href="{{ route('doctors.index') }}"><i class="fa fa-user-md me-1"></i> แพทย์ <strong>{{ $counts['doctors'] }}</strong></a>
        <a href="{{ route('groups.index') }}"><i class="fa fa-layer-group me-1"></i> กลุ่มงาน <strong>{{ $counts['groups'] }}</strong></a>
      </div>
    @endif
    <!-- END KPI tiles -->

    <!-- Charts -->
    <div class="row">
      <div class="col-lg-8">
        <div class="block block-rounded">
          <div class="block-header block-header-default">
            <h3 class="block-title">การนัดหมายรายวัน
              <small class="text-muted fw-normal">14 วันก่อน – 14 วันข้างหน้า (ไม่รวมที่ยกเลิก)</small></h3>
          </div>
          <div class="block-content block-content-full">
            <div class="dash-chart" style="height: 280px;"><canvas id="chart-trend" role="img"
                aria-label="กราฟเส้นจำนวนการนัดหมายรายวัน"></canvas></div>
            <details class="dash-details"><summary>ดูเป็นตาราง</summary><div id="table-trend"></div></details>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="block block-rounded">
          <div class="block-header block-header-default">
            <h3 class="block-title">สัดส่วนตามสถานะ</h3>
          </div>
          <div class="block-content block-content-full">
            <div class="dash-chart dash-chart-donut"><canvas id="chart-status" role="img"
                aria-label="กราฟโดนัทสัดส่วนการนัดหมายตามสถานะ"></canvas></div>
            <ul class="dash-legend" id="legend-status"></ul>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-6">
        <div class="block block-rounded">
          <div class="block-header block-header-default">
            <h3 class="block-title">คลินิกที่มีการนัดหมายมากที่สุด
              <small class="text-muted fw-normal">Top {{ count($charts['clinics']) }}</small></h3>
          </div>
          <div class="block-content block-content-full">
            <div class="dash-chart" style="height: 300px;"><canvas id="chart-clinics" role="img"
                aria-label="กราฟแท่งคลินิกที่มีการนัดหมายมากที่สุด"></canvas></div>
            <details class="dash-details"><summary>ดูเป็นตาราง</summary><div id="table-clinics"></div></details>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="block block-rounded">
          <div class="block-header block-header-default">
            <h3 class="block-title">การนัดหมายแยกตามวันในสัปดาห์</h3>
          </div>
          <div class="block-content block-content-full">
            <div class="dash-chart" style="height: 300px;"><canvas id="chart-weekday" role="img"
                aria-label="กราฟแท่งจำนวนการนัดหมายตามวันในสัปดาห์"></canvas></div>
            <details class="dash-details"><summary>ดูเป็นตาราง</summary><div id="table-weekday"></div></details>
          </div>
        </div>
      </div>
    </div>

    @if ($isAdmin)
      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">ความจุช่วงเวลา 14 วันข้างหน้า
            <small class="text-muted fw-normal">จองแล้ว เทียบกับที่ยังว่าง (เฉพาะช่วงเวลาที่เปิดใช้งาน)</small></h3>
          <div class="block-options">
            <a href="{{ route('timeslots.schedule') }}" class="btn btn-sm btn-alt-secondary">
              <i class="fa fa-calendar-alt me-1"></i> ตารางเวรแพทย์</a>
          </div>
        </div>
        <div class="block-content block-content-full">
          <div class="dash-chart" style="height: 280px;"><canvas id="chart-capacity" role="img"
              aria-label="กราฟแท่งซ้อนความจุช่วงเวลาที่จองแล้วและที่ยังว่าง"></canvas></div>
          <ul class="dash-legend dash-legend-inline" id="legend-capacity"></ul>
          <details class="dash-details"><summary>ดูเป็นตาราง</summary><div id="table-capacity"></div></details>
        </div>
      </div>
    @endif
    <!-- END Charts -->


    

    <!-- Recent Appointments -->
{{--     <div class="block block-rounded">
      <div class="block-header block-header-default">
        <h3 class="block-title">
          @if (Auth::user()->isAdmin())
            การนัดหมายล่าสุดทั้งหมด
          @else
            การนัดหมายล่าสุดของฉัน
          @endif
        </h3>
        <div class="block-options">
          <a href="{{ route('appointments.create') }}" class="btn btn-alt-primary">
            <i class="fa fa-plus"></i> นัดหมายใหม่
          </a>
        </div>
      </div>
      <div class="block-content">
        @php
          if (Auth::user()->isAdmin()) {
              $recentAppointments = \App\Models\Appointment::with(['user', 'doctor', 'clinic', 'timeSlot'])
                  ->orderBy('created_at', 'desc')
                  ->take(10)
                  ->get();
          } else {
              $recentAppointments = Auth::user()
                  ->appointments()
                  ->with(['doctor', 'clinic', 'timeSlot'])
                  ->orderBy('created_at', 'desc')
                  ->take(10)
                  ->get();
          }
        @endphp

        @if ($recentAppointments->isEmpty())
          <div class="alert alert-info">
            ไม่พบการนัดหมาย <a href="{{ route('appointments.create') }}" class="alert-link">นัดหมายใหม่</a>
          </div>
        @else
          <div class="table-responsive">
            <table class="table table-vcenter">
              <thead>
                <tr>
                  @if (Auth::user()->isAdmin())
                    <th>ผู้นัด</th>
                  @endif
                  <th>ผู้ป่วย</th>
                  <th>คลินิก</th>
                  <th>แพทย์</th>
                  <th>วันที่</th>
                  <th>เวลา</th>
                  <th>สถานะ</th>
                  <th class="text-center" style="width: 100px;">จัดการ</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($recentAppointments as $appointment)
                  @php
                    $isOverdue = \Carbon\Carbon::parse($appointment->timeSlot->date)->isPast() && 
                                 in_array($appointment->status, ['confirmed', 'pending']);
                  @endphp
                  <tr class="{{ ($isOverdue && Auth::user()->isAdmin()) ? 'table-warning' : '' }}">
                    @if (Auth::user()->isAdmin())
                      <td>
                        <strong>{{ $appointment->user->name }}</strong>
                        <br>
                        <small class="text-muted">{{ $appointment->user->department ?? 'ไม่ระบุแผนก' }}</small>
                      </td>
                    @endif
                    <td>
                      <strong>{{ $appointment->patient_pname }} {{ $appointment->patient_fname }} {{ $appointment->patient_lname }}</strong>
                      <br>
                      <small class="text-muted">{{ $appointment->patient_cid }}</small>
                    </td>
                    <td>{{ $appointment->clinic->name }}</td>
                    <td>{{ $appointment->doctor->name }}</td>
                    <td>
                      {{ \Carbon\Carbon::parse($appointment->timeSlot->date)->thaidate('D j M y') }}
                      @if ($isOverdue && Auth::user()->isAdmin())
                        <br><small class="text-warning"><i class="fa fa-clock"></i> เลยกำหนด</small>
                      @endif
                    </td>
                    <td>{{ \Carbon\Carbon::parse($appointment->timeSlot->start_time)->format('H:i') }} -
                      {{ \Carbon\Carbon::parse($appointment->timeSlot->end_time)->format('H:i') }}</td>
                    <td>
                      @if ($appointment->status == 'pending')
                        <span class="badge bg-warning">รอดำเนินการ</span>
                      @elseif($appointment->status == 'confirmed')
                        <span class="badge bg-success">ยืนยันแล้ว</span>
                      @elseif($appointment->status == 'cancelled')
                        <span class="badge bg-danger">ยกเลิกแล้ว</span>
                      @elseif($appointment->status == 'completed')
                        <span class="badge bg-success">เสร็จสิ้น</span>
                      @endif
                    </td>
                    <td class="text-center">
                      <div class="btn-group">
                        <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-alt-secondary"
                          data-toggle="tooltip" title="ดูรายละเอียด">
                          <i class="fa fa-eye"></i>
                        </a>
                        @if (Auth::user()->isAdmin())
                          <a href="{{ route('appointments.print', $appointment) }}" class="btn btn-sm btn-alt-secondary"
                            data-toggle="tooltip" title="พิมพ์ใบนัด" target="_blank">
                            <i class="fa fa-print"></i>
                          </a>
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="text-center mt-4">
            <a href="{{ route('appointments.index') }}" class="btn btn-sm btn-alt-secondary">
              @if (Auth::user()->isAdmin())
                ดูการนัดหมายทั้งหมด
              @else
                ดูการนัดหมายของฉันทั้งหมด
              @endif
            </a>
          </div>
        @endif
      </div>
    </div> --}}
    <!-- END Recent Appointments -->

    @if (Auth::user()->isAdmin())
      <!-- Statistics Section for Admin -->
      <div class="row">
        <div class="col-lg-6">
          <!-- Top Users by Appointments -->
          <div class="block block-rounded">
            <div class="block-header block-header-default">
              <h3 class="block-title">ผู้ใช้งานที่นัดหมายมากที่สุด</h3>
            </div>
            <div class="block-content">
              @php
                $topUsers = \App\Models\User::withCount('appointments')
                    ->where('role', 'user')
                    ->orderBy('appointments_count', 'desc')
                    ->take(10)
                    ->get();
              @endphp
              
              @if ($topUsers->isEmpty())
                <div class="alert alert-info">ไม่มีข้อมูลการใช้งาน</div>
              @else
                <table class="table table-sm table-vcenter">
                  <thead>
                    <tr>
                      <th>ผู้ใช้งาน</th>
                      <th>แผนก</th>
                      <th class="text-end">จำนวนการนัด</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($topUsers as $user)
                      <tr>
                        <td>
                          <strong>{{ $user->name }}</strong>
                          <br>
                          <small class="text-muted">{{ $user->email }}</small>
                        </td>
                        <td>{{ $user->department ?? '-' }}</td>
                        <td class="text-end">
                          <span class="badge bg-primary">{{ $user->appointments_count }}</span>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              @endif
            </div>
          </div>
        </div>
        
        <div class="col-lg-6">
          <!-- Top Clinics by Appointments -->
          <div class="block block-rounded">
            <div class="block-header block-header-default">
              <h3 class="block-title">คลินิกที่มีการนัดหมายมากที่สุด</h3>
            </div>
            <div class="block-content">
              @php
                $topClinics = \App\Models\Clinic::withCount('appointments')
                    ->orderBy('appointments_count', 'desc')
                    ->take(10)
                    ->get();
              @endphp
              
              @if ($topClinics->isEmpty())
                <div class="alert alert-info">ไม่มีข้อมูลการนัดหมาย</div>
              @else
                <table class="table table-sm table-vcenter">
                  <thead>
                    <tr>
                      <th>คลินิก</th>
                      <th>กลุ่มงาน</th>
                      <th class="text-end">จำนวนการนัด</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($topClinics as $clinic)
                      <tr>
                        <td>
                          <strong>{{ $clinic->name }}</strong>
                        </td>
                        <td>{{ $clinic->group->name ?? '-' }}</td>
                        <td class="text-end">
                          <span class="badge bg-success">{{ $clinic->appointments_count }}</span>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              @endif
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Time Slots -->
      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">ช่วงเวลานัดหมายที่กำลังจะมาถึง</h3>
          <div class="block-options">
            <a href="{{ route('timeslots.schedule') }}" class="btn btn-alt-secondary me-1">
              <i class="fa fa-calendar-alt"></i> ดูตารางเวรแพทย์
            </a>
            <a href="{{ route('timeslots.create') }}" class="btn btn-alt-primary">
              <i class="fa fa-plus"></i> เพิ่มช่วงเวลา
            </a>
          </div>
        </div>
        <div class="block-content">
          @php
            $upcomingTimeSlots = \App\Models\TimeSlot::with(['doctor', 'clinic'])
                ->whereDate('date', '>=', \Carbon\Carbon::today())
                ->where('is_active', true)
                ->orderBy('date')
                ->orderBy('start_time')
                ->take(8)
                ->get();
          @endphp

          @if ($upcomingTimeSlots->isEmpty())
            <div class="alert alert-info">
              ไม่พบช่วงเวลาที่กำลังจะมาถึง <a href="{{ route('timeslots.create') }}"
                class="alert-link">เพิ่มช่วงเวลาใหม่</a>
            </div>
          @else
            <div class="table-responsive">
              <table class="table table-vcenter">
                <thead>
                  <tr>
                    <th>คลินิก</th>
                    <th>แพทย์</th>
                    <th>วันที่</th>
                    <th>เวลา</th>
                    <th class="text-center">จำนวนที่นัดได้</th>
                    <th class="text-center">จำนวนที่นัดไปแล้ว</th>
                    <th class="text-center">คงเหลือ</th>
                    <th class="text-center" style="width: 100px;">จัดการ</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($upcomingTimeSlots as $timeSlot)
                    @php
                      $remaining = $timeSlot->max_appointments - $timeSlot->booked_appointments;
                      $percentage = $timeSlot->max_appointments > 0 ? ($timeSlot->booked_appointments / $timeSlot->max_appointments) * 100 : 0;
                    @endphp
                    <tr class="{{ $remaining == 0 ? 'table-danger' : ($remaining <= 2 ? 'table-warning' : '') }}">
                      <td>{{ $timeSlot->clinic->name }}</td>
                      <td>{{ $timeSlot->doctor->name }}</td>
                      <td>{{ \Carbon\Carbon::parse($timeSlot->date)->thaidate('D j M y') }}</td>
                      <td>{{ \Carbon\Carbon::parse($timeSlot->start_time)->format('H:i') }} -
                        {{ \Carbon\Carbon::parse($timeSlot->end_time)->format('H:i') }}</td>
                      <td class="text-center">{{ $timeSlot->max_appointments }}</td>
                      <td class="text-center">{{ $timeSlot->booked_appointments }}</td>
                      <td class="text-center">
                        @if ($remaining == 0)
                          <span class="badge bg-danger">เต็ม</span>
                        @elseif ($remaining <= 2)
                          <span class="badge bg-warning">{{ $remaining }}</span>
                        @else
                          <span class="badge bg-success">{{ $remaining }}</span>
                        @endif
                      </td>
                      <td class="text-center">
                        <a href="{{ route('timeslots.show', $timeSlot) }}" class="btn btn-sm btn-alt-secondary"
                          data-toggle="tooltip" title="ดูรายละเอียด">
                          <i class="fa fa-eye"></i>
                        </a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="text-center mt-4">
              <a href="{{ route('timeslots.index') }}" class="btn btn-sm btn-alt-secondary">
                ดูช่วงเวลาทั้งหมด
              </a>
            </div>
          @endif
        </div>
      </div>
      <!-- END Recent Time Slots -->
    @endif
  </div>
  <!-- END Page Content -->
@endsection

@section('css')
  <style>
    /* Highlight styles for overdue appointments */
    .table-warning {
      background-color: rgba(255, 193, 7, 0.1) !important;
    }
    
    .table-warning td {
      border-color: rgba(255, 193, 7, 0.2) !important;
    }
    
    .table-danger {
      background-color: rgba(220, 53, 69, 0.1) !important;
    }
    
    .table-danger td {
      border-color: rgba(220, 53, 69, 0.2) !important;
    }
    
    /* Dashboard card hover effects */
    .block-link-shadow:hover {
      transform: translateY(-2px);
      transition: transform 0.2s;
    }

    /* ---- Dashboard data-viz tokens (light) ---- */
    .dash-viz {
      --ink: #191919;
      --ink-2: #666666;
      --grid: #e7e7e7;
      --axis: #c2c2c2;
      --series-1: #257de0;
      --series-muted: #cce3fd;
      --st-completed: #0aac23;
      --st-confirmed: #257de0;
      --st-pending: #fbb315;
      --st-missed: #dc3c3d;
      --st-cancelled: #9c9c9c;
    }
    /* ---- dark: same hues stepped for the dark surface ---- */
    html.dark .dash-viz {
      --ink: #efefef;
      --ink-2: #9c9c9c;
      --grid: #303030;
      --axis: #474747;
      --series-1: #338ced;
      --series-muted: #0e3d7e;
      --st-confirmed: #338ced;
      --st-cancelled: #7a7a7a;
    }

    .dash-kpi { margin-bottom: 1.25rem; }
    .dash-kpi .block-content { padding-top: 1rem; padding-bottom: 1rem; }
    .dash-kpi-label {
      font-size: .8125rem; font-weight: 600; color: var(--ink-2); white-space: nowrap;
    }
    .dash-kpi-value {
      font-size: 2rem; line-height: 1.2; font-weight: 700; color: var(--ink);
      margin: .25rem 0 .125rem;
    }
    .dash-kpi-sub { font-size: .75rem; color: var(--ink-2); }
    .dash-kpi-accent { border-left: 4px solid var(--series-1); }

    .dash-entities { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; font-size: .875rem; }
    .dash-entities a { color: var(--ink-2); text-decoration: none; }
    .dash-entities a:hover { color: var(--ink); }
    .dash-entities strong { color: var(--ink); margin-left: .25rem; }

    .dash-chart { position: relative; }
    .dash-chart-donut { height: 200px; }
    .dash-empty-msg {
      position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
      color: var(--ink-2); font-size: .875rem;
    }

    .dash-legend { list-style: none; margin: 1rem 0 0; padding: 0; font-size: .875rem; }
    .dash-legend li { display: flex; align-items: center; gap: .5rem; padding: .25rem 0; color: var(--ink); }
    .dash-legend .sw { width: 10px; height: 10px; border-radius: 2px; flex: none; }
    .dash-legend .name { flex: 1; }
    .dash-legend .val { font-weight: 600; }
    .dash-legend .pct { color: var(--ink-2); min-width: 3.25rem; text-align: right; font-variant-numeric: tabular-nums; }
    .dash-legend-inline { display: flex; gap: 1.25rem; justify-content: center; }
    .dash-legend-inline li { padding: 0; }

    .dash-details { margin-top: .75rem; font-size: .8125rem; color: var(--ink-2); }
    .dash-details summary { cursor: pointer; }
    .dash-details table { width: 100%; margin-top: .5rem; font-variant-numeric: tabular-nums; }
    .dash-details th, .dash-details td { padding: .25rem .5rem; border-bottom: 1px solid var(--grid); color: var(--ink); }
    .dash-details th { color: var(--ink-2); font-weight: 600; }
    .dash-details td:not(:first-child), .dash-details th:not(:first-child) { text-align: right; }
    .dash-details > div { max-height: 240px; overflow: auto; }
  </style>
@endsection

@section('js')
  <script src="{{ asset('js/plugins/chart.js/chart.umd.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const DATA = @json($charts);
      const IS_ADMIN = @json($isAdmin);
      const root = document.querySelector('.dash-viz');
      const cssVar = n => getComputedStyle(root).getPropertyValue(n).trim();
      const sum = rows => rows.reduce((a, r) => a + (r.value ?? 0), 0);
      let live = [];

      const rgba = (hex, a) => {
        const n = parseInt(hex.replace('#', ''), 16);
        return `rgba(${n >> 16 & 255}, ${n >> 8 & 255}, ${n & 255}, ${a})`;
      };

      function tokens() {
        const block = root.querySelector('.block');
        return {
          surface: getComputedStyle(block).backgroundColor,
          ink: cssVar('--ink'), ink2: cssVar('--ink-2'),
          grid: cssVar('--grid'), axis: cssVar('--axis'),
          s1: cssVar('--series-1'), muted: cssVar('--series-muted'),
          status: {
            completed: cssVar('--st-completed'), confirmed: cssVar('--st-confirmed'),
            pending: cssVar('--st-pending'), missed: cssVar('--st-missed'),
            cancelled: cssVar('--st-cancelled'),
          },
        };
      }

      // ---- plugins -------------------------------------------------------
      const valueLabels = {
        id: 'valueLabels',
        afterDatasetsDraw(chart, _a, opts) {
          if (!opts.enabled) return;
          const { ctx } = chart;
          const horizontal = chart.options.indexAxis === 'y';
          ctx.save();
          ctx.fillStyle = opts.color;
          ctx.font = `600 12px ${Chart.defaults.font.family}`;
          chart.getDatasetMeta(0).data.forEach((bar, i) => {
            const v = chart.data.datasets[0].data[i];
            if (!v) return;
            if (horizontal) {
              ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
              ctx.fillText(v, bar.x + 6, bar.y);
            } else {
              ctx.textAlign = 'center'; ctx.textBaseline = 'bottom';
              ctx.fillText(v, bar.x, bar.y - 4);
            }
          });
          ctx.restore();
        },
      };

      const todayLine = {
        id: 'todayLine',
        afterDatasetsDraw(chart, _a, opts) {
          if (opts.index == null || opts.index < 0) return;
          const { ctx, chartArea, scales } = chart;
          const x = scales.x.getPixelForValue(opts.index);
          ctx.save();
          ctx.strokeStyle = opts.color; ctx.lineWidth = 1; ctx.setLineDash([4, 4]);
          ctx.beginPath(); ctx.moveTo(x, chartArea.top + 14); ctx.lineTo(x, chartArea.bottom); ctx.stroke();
          ctx.setLineDash([]);
          ctx.fillStyle = opts.color; ctx.font = `600 11px ${Chart.defaults.font.family}`;
          ctx.textAlign = 'center'; ctx.textBaseline = 'top';
          ctx.fillText('วันนี้', x, chartArea.top);
          ctx.restore();
        },
      };

      const donutCenter = {
        id: 'donutCenter',
        afterDraw(chart, _a, opts) {
          const { ctx, chartArea } = chart;
          const cx = (chartArea.left + chartArea.right) / 2;
          const cy = (chartArea.top + chartArea.bottom) / 2;
          ctx.save();
          ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
          ctx.fillStyle = opts.ink; ctx.font = `700 26px ${Chart.defaults.font.family}`;
          ctx.fillText(opts.total.toLocaleString(), cx, cy - 8);
          ctx.fillStyle = opts.ink2; ctx.font = `12px ${Chart.defaults.font.family}`;
          ctx.fillText('นัดหมาย', cx, cy + 14);
          ctx.restore();
        },
      };

      // ---- helpers -------------------------------------------------------
      function baseOptions(t, extra = {}) {
        return Object.assign({
          responsive: true,
          maintainAspectRatio: false,
          animation: { duration: 400 },
          layout: { padding: { top: 4, right: 4 } },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: t.surface, titleColor: t.ink, bodyColor: t.ink,
              borderColor: t.axis, borderWidth: 1, padding: 10, boxPadding: 4,
              titleFont: { weight: '600' }, displayColors: true,
            },
          },
        }, extra);
      }

      const axisY = (t, extra = {}) => Object.assign({
        beginAtZero: true,
        border: { display: false },
        grid: { color: t.grid },
        ticks: { color: t.ink2, precision: 0 },
      }, extra);

      const axisX = (t, extra = {}) => Object.assign({
        border: { color: t.axis },
        grid: { display: false },
        ticks: { color: t.ink2, maxRotation: 0, autoSkip: true },
      }, extra);

      function setEmpty(canvasId, empty, message) {
        const wrap = document.getElementById(canvasId).parentElement;
        let msg = wrap.querySelector('.dash-empty-msg');
        if (empty && !msg) {
          msg = document.createElement('div');
          msg.className = 'dash-empty-msg';
          msg.textContent = message || 'ยังไม่มีข้อมูล';
          wrap.appendChild(msg);
        } else if (!empty && msg) {
          msg.remove();
        }
        document.getElementById(canvasId).style.visibility = empty ? 'hidden' : '';
      }

      function fillTable(id, headers, rows) {
        const el = document.getElementById(id);
        if (!el) return;
        const head = headers.map(h => `<th>${h}</th>`).join('');
        const body = rows.map(r => `<tr>${r.map(c => `<td>${c}</td>`).join('')}</tr>`).join('');
        el.innerHTML = `<table><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table>`;
      }

      const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
      const truncate = (s, n) => (s.length > n ? s.slice(0, n - 1) + '…' : s);

      // ---- charts --------------------------------------------------------
      function renderAll() {
        live.forEach(c => c.destroy());
        live = [];
        const t = tokens();
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.color = t.ink2;

        // 1. Daily trend (line + soft area)
        const trend = DATA.trend;
        const todayIdx = trend.findIndex(p => p.today);
        setEmpty('chart-trend', sum(trend) === 0);
        live.push(new Chart(document.getElementById('chart-trend'), {
          type: 'line',
          data: {
            labels: trend.map(p => p.label),
            datasets: [{
              label: 'การนัดหมาย', data: trend.map(p => p.value),
              borderColor: t.s1, backgroundColor: rgba(t.s1, 0.12), fill: true,
              borderWidth: 2, tension: 0,
              pointRadius: 0, pointHoverRadius: 5,
              pointHoverBackgroundColor: t.s1, pointHoverBorderColor: t.surface, pointHoverBorderWidth: 2,
            }],
          },
          options: baseOptions(t, {
            interaction: { mode: 'index', intersect: false },
            scales: { x: axisX(t, { ticks: { color: t.ink2, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }), y: axisY(t) },
          }),
          plugins: [todayLine],
        }));
        live[live.length - 1].options.plugins.todayLine = { index: todayIdx, color: t.ink2 };
        live[live.length - 1].update('none');
        fillTable('table-trend', ['วันที่', 'จำนวนนัด'], trend.map(p => [esc(p.label), p.value]));

        // 2. Status donut + HTML legend (identity never colour-alone)
        const status = DATA.status;
        const total = sum(status);
        setEmpty('chart-status', total === 0);
        live.push(new Chart(document.getElementById('chart-status'), {
          type: 'doughnut',
          data: {
            labels: status.map(s => s.label),
            datasets: [{
              data: status.map(s => s.value),
              backgroundColor: status.map(s => t.status[s.key]),
              borderColor: t.surface, borderWidth: 2, hoverOffset: 4,
            }],
          },
          options: baseOptions(t, { cutout: '68%', layout: { padding: 4 } }),
          plugins: [donutCenter],
        }));
        live[live.length - 1].options.plugins.donutCenter = { total, ink: t.ink, ink2: t.ink2 };
        live[live.length - 1].update('none');
        document.getElementById('legend-status').innerHTML = status.map(s => {
          const pct = total ? (s.value / total * 100).toFixed(1) + '%' : '-';
          return `<li><span class="sw" style="background:${t.status[s.key]}"></span>` +
                 `<span class="name">${esc(s.label)}</span><span class="val">${s.value.toLocaleString()}</span>` +
                 `<span class="pct">${pct}</span></li>`;
        }).join('');

        // 3. Top clinics (horizontal bars, one hue)
        const clinics = DATA.clinics;
        setEmpty('chart-clinics', clinics.length === 0);
        live.push(new Chart(document.getElementById('chart-clinics'), {
          type: 'bar',
          data: {
            labels: clinics.map(c => c.label),
            datasets: [{
              label: 'การนัดหมาย', data: clinics.map(c => c.value),
              backgroundColor: t.s1, maxBarThickness: 18,
              borderRadius: { topRight: 4, bottomRight: 4 }, borderSkipped: false,
            }],
          },
          options: baseOptions(t, {
            indexAxis: 'y',
            layout: { padding: { right: 32 } },
            scales: {
              x: axisY(t),
              y: { border: { color: t.axis }, grid: { display: false },
                   ticks: { color: t.ink2, callback(v) { return truncate(this.getLabelForValue(v), 24); } } },
            },
          }),
          plugins: [valueLabels],
        }));
        live[live.length - 1].options.plugins.valueLabels = { enabled: true, color: t.ink };
        live[live.length - 1].update('none');
        fillTable('table-clinics', ['คลินิก', 'จำนวนนัด'], clinics.map(c => [esc(c.label), c.value]));

        // 4. Weekday (columns, one hue)
        const weekday = DATA.weekday;
        setEmpty('chart-weekday', sum(weekday) === 0);
        live.push(new Chart(document.getElementById('chart-weekday'), {
          type: 'bar',
          data: {
            labels: weekday.map(d => d.label),
            datasets: [{
              label: 'การนัดหมาย', data: weekday.map(d => d.value),
              backgroundColor: t.s1, maxBarThickness: 36,
              borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: false,
            }],
          },
          options: baseOptions(t, {
            layout: { padding: { top: 20 } },
            scales: { x: axisX(t), y: axisY(t) },
          }),
          plugins: [valueLabels],
        }));
        live[live.length - 1].options.plugins.valueLabels = { enabled: true, color: t.ink };
        live[live.length - 1].update('none');
        fillTable('table-weekday', ['วัน', 'จำนวนนัด'], weekday.map(d => [esc(d.label), d.value]));

        // 5. Capacity (admin): booked vs remaining, stacked
        if (IS_ADMIN && DATA.capacity) {
          const cap = DATA.capacity;
          setEmpty('chart-capacity', cap.every(c => c.booked + c.remaining === 0), 'ไม่มีช่วงเวลาที่เปิดใช้งานใน 14 วันข้างหน้า');
          live.push(new Chart(document.getElementById('chart-capacity'), {
            type: 'bar',
            data: {
              labels: cap.map(c => c.label),
              datasets: [
                { label: 'จองแล้ว', data: cap.map(c => c.booked), backgroundColor: t.s1,
                  borderColor: t.surface, borderWidth: 2, maxBarThickness: 28 },
                { label: 'ยังว่าง', data: cap.map(c => c.remaining), backgroundColor: t.muted,
                  borderColor: t.surface, borderWidth: 2, maxBarThickness: 28 },
              ],
            },
            options: baseOptions(t, {
              interaction: { mode: 'index', intersect: false },
              scales: { x: axisX(t, { stacked: true }), y: axisY(t, { stacked: true }) },
            }),
          }));
          document.getElementById('legend-capacity').innerHTML =
            `<li><span class="sw" style="background:${t.s1}"></span><span class="name">จองแล้ว</span></li>` +
            `<li><span class="sw" style="background:${t.muted}"></span><span class="name">ยังว่าง</span></li>`;
          fillTable('table-capacity', ['วันที่', 'จองแล้ว', 'ยังว่าง'], cap.map(c => [esc(c.label), c.booked, c.remaining]));
        }
      }

      renderAll();

      // Re-render when the template toggles dark mode (class on <html>).
      let last = document.documentElement.classList.contains('dark');
      new MutationObserver(() => {
        const now = document.documentElement.classList.contains('dark');
        if (now !== last) { last = now; renderAll(); }
      }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    });
  </script>
@endsection