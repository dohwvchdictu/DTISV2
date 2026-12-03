<?php

namespace App\Livewire\Report;

use App\Models\Action;
use App\Services\ApiService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Employee TAT | Document Tracking Information System')]
class EmployeeTat extends Component
{
    use LivewireAlert;
    use WithPagination;

    /**
     * Employee TAT: how long each employee holds a document, in working hours.
     *
     * A window opens when a document reaches an employee and closes when that
     * same employee passes it on:
     *  - starts: "Received" (credited to logs.user_id), or "Endorsed" (credited
     *    to logs.endorsed_to — the endorsee never logs a receive);
     *  - ends:   "Forwarded", "Closed" or "Endorsed" logged by the holder.
     * An "Endorsed" row therefore ends the endorser's window and opens the
     * endorsee's.
     *
     * Same conventions as TurnaroundTime: a repeat receive by the current holder
     * is a duplicate scan and keeps the original time; a start by someone else
     * while a window is open abandons that window unmeasured; an end logged by a
     * different user than the holder is not credited to anyone.
     */
    private const ACTION_RECEIVED = 1;
    private const ACTION_FORWARDED = 3;
    private const ACTION_CLOSED = 5;

    /** Office hours, in minutes from midnight, Monday to Friday (lunch excluded). */
    private const WORK_BLOCKS = [[8 * 60, 12 * 60], [13 * 60, 17 * 60]];

    private const SORTABLE = ['documents', 'avg', 'min', 'max', 'sum'];

    public $perPage = 10;

    public $sortColumn = 'avg';
    public $sortDirection = 'desc';

    /** Filter form inputs — take effect only when Filter is clicked */
    public $officeFilter = '';
    public $startDate;
    public $endDate;

    /** Filters currently applied to the data */
    public $applied = [];

    /**
     * Only the employees listed in config('app.employee_tat_viewers') may see
     * this report, matched on the signed-in employee's employee number
     * ("employeeId", e.g. 06-0077). If the session copy lacks it, it is read
     * from the cached employee directory by the employee's id.
     */
    public static function canView(): bool
    {
        $user = session('user', []);
        $employeeNo = $user['employeeId'] ?? null;

        if (($employeeNo === null || $employeeNo === '') && isset($user['id'])) {
            try {
                $employeeNo = app(ApiService::class)->lookupEmployee($user['id'])['employee']['employeeId'] ?? null;
            } catch (\Exception $e) {
                $employeeNo = null;
            }
        }

        if ($employeeNo === null || $employeeNo === '') {
            return false;
        }

        $viewers = array_map('strtoupper', (array) config('app.employee_tat_viewers'));

        return in_array(strtoupper(trim((string) $employeeNo)), $viewers, true);
    }

    public function mount()
    {
        if (!self::canView()) {
            $this->flash('error', 'Access denied. You are not allowed to view this report.', [
                'position' => 'top-end',
                'timer' => 10000,
                'toast' => true,
            ]);

            $this->skipRender();

            return $this->redirect(route('dashboard'));
        }

        $this->startDate = Carbon::now()->subMonths(1)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');

        $this->applyFilters();

        if (empty($this->employees())) {
            $this->alert('warning', 'No employee data available.');
        }
    }

    public function applyFilters()
    {
        $this->applied = [
            'office' => $this->officeFilter,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
        ];

        $this->resetPage();
    }

    public function sortBy($column)
    {
        if (!in_array($column, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'desc';
        }

        $this->resetPage();
    }

    /** Working minutes as "Xh Ym" for the view. */
    public function formatMinutes($minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $minutes = (int) round($minutes);
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours > 0 ? "{$hours}h {$rest}m" : "{$rest}m";
    }

    /**
     * Minutes between two moments that fall inside office hours (WORK_BLOCKS),
     * weekdays only. Holidays are not excluded.
     */
    private function workingMinutes($start, $end): int
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        $from = $start->getTimestamp();
        $to = $end->getTimestamp();
        $seconds = 0;

        $day = $start->copy()->startOfDay();

        while ($day->getTimestamp() < $to) {
            if (!$day->isWeekend()) {
                $base = $day->getTimestamp();

                foreach (self::WORK_BLOCKS as [$blockStart, $blockEnd]) {
                    $overlap = min($to, $base + $blockEnd * 60) - max($from, $base + $blockStart * 60);

                    if ($overlap > 0) {
                        $seconds += $overlap;
                    }
                }
            }

            $day->addDay();
        }

        return intdiv($seconds, 60);
    }

    /**
     * Per-employee window stats for every employee, cached by date range only so
     * every office shares the same walk; the office is a cheap post-filter.
     */
    private function computeWindows(): array
    {
        $signature = md5(json_encode([
            'start' => $this->applied['startDate'] ?? $this->startDate,
            'end' => $this->applied['endDate'] ?? $this->endDate,
        ]));

        return Cache::remember('employee_tat_v1_' . $signature, now()->addMinutes(5), function () {
            return $this->walkWindows();
        });
    }

    /** The uncached walk backing computeWindows(). */
    private function walkWindows(): array
    {
        $endorsedId = Action::firstWhere('name', 'Endorsed')?->id;

        $boundaries = array_values(array_filter([
            self::ACTION_RECEIVED,
            self::ACTION_FORWARDED,
            self::ACTION_CLOSED,
            $endorsedId,
        ]));

        $rangeStart = Carbon::parse($this->applied['startDate'] ?? $this->startDate);
        $rangeEnd = Carbon::parse($this->applied['endDate'] ?? $this->endDate)->addDay();

        /** Bundle children carry their own copies of the bundle's logs; skip them to avoid double-counting. */
        $logs = DB::table('logs')
            ->join('documents', 'documents.id', '=', 'logs.document_id')
            ->whereIn('logs.action_id', $boundaries)
            ->whereNull('logs.bundle_id')
            ->whereBetween('documents.created_at', [$rangeStart, $rangeEnd])
            ->orderBy('logs.document_id')
            ->orderBy('logs.created_at')
            ->orderBy('logs.id')
            ->select('logs.document_id', 'logs.action_id', 'logs.user_id', 'logs.endorsed_to', 'logs.created_at')
            ->cursor();

        $perEmployee = [];
        $currentDoc = null;
        $open = null; // ['employee' => id, 'time' => created_at]

        foreach ($logs as $log) {
            $documentId = (int) $log->document_id;
            $action = (int) $log->action_id;
            $actor = (int) $log->user_id;

            if ($documentId !== $currentDoc) {
                $currentDoc = $documentId;
                $open = null;
            }

            if ($action === self::ACTION_RECEIVED) {
                if ($open === null || $open['employee'] !== $actor) {
                    $open = ['employee' => $actor, 'time' => $log->created_at];
                }

                continue;
            }

            /** Forwarded, Closed or Endorsed: ends the holder's window if the holder logged it. */
            if ($open !== null && $open['employee'] === $actor) {
                $minutes = $this->workingMinutes($open['time'], $log->created_at);

                if (!isset($perEmployee[$actor])) {
                    $perEmployee[$actor] = ['count' => 0, 'sum' => 0, 'min' => $minutes, 'max' => $minutes];
                }

                $perEmployee[$actor]['count']++;
                $perEmployee[$actor]['sum'] += $minutes;
                $perEmployee[$actor]['min'] = min($perEmployee[$actor]['min'], $minutes);
                $perEmployee[$actor]['max'] = max($perEmployee[$actor]['max'], $minutes);
            }

            /** An endorsement hands the document to the endorsee, whose clock starts now. */
            $open = ($action === $endorsedId && $log->endorsed_to)
                ? ['employee' => (int) $log->endorsed_to, 'time' => $log->created_at]
                : null;
        }

        return $perEmployee;
    }

    /**
     * Employees from the (cached) employee directory: everyone by default, or
     * only those of the given office.
     */
    private function employees($officeId = ''): array
    {
        try {
            $list = app(ApiService::class)->getEmployeesData()['employeesList'] ?? [];
        } catch (\Exception $e) {
            $list = [];
        }

        if ($officeId === '' || $officeId === null) {
            return $list;
        }

        return array_values(array_filter($list, function ($employee) use ($officeId) {
            return isset($employee['office']['id']) && $employee['office']['id'] == $officeId;
        }));
    }

    public function render()
    {
        $perEmployee = $this->computeWindows();
        $employees = $this->employees($this->applied['office'] ?? '');

        $allRows = collect($employees)->map(function ($employee) use ($perEmployee) {
            $stats = $perEmployee[(int) $employee['id']] ?? null;

            return [
                'id' => $employee['id'],
                'name' => trim(($employee['lastName'] ?? '') . ', ' . ($employee['firstName'] ?? ''), ', '),
                'office' => $employee['office']['officeName'] ?? '',
                'documents' => $stats['count'] ?? 0,
                'avg' => $stats && $stats['count'] ? $stats['sum'] / $stats['count'] : null,
                'min' => $stats['min'] ?? null,
                'max' => $stats['max'] ?? null,
                'sum' => $stats['sum'] ?? null,
            ];
        });

        /** Employees with no measured window always sink to the bottom. */
        $column = $this->sortColumn;
        $factor = $this->sortDirection === 'asc' ? 1 : -1;

        $allRows = $allRows->sort(function ($a, $b) use ($column, $factor) {
            if ($a[$column] === null || $b[$column] === null) {
                return ($a[$column] === null) <=> ($b[$column] === null) ?: strcmp($a['name'], $b['name']);
            }

            return (($a[$column] <=> $b[$column]) * $factor) ?: strcmp($a['name'], $b['name']);
        })->values();

        $measured = $allRows->where('documents', '>', 0);
        $windowCount = $measured->sum('documents');

        $totals = [
            'documents' => $windowCount,
            'average' => $windowCount ? $measured->sum('sum') / $windowCount : null,
            'fastest' => $measured->min('min'),
            'slowest' => $measured->max('max'),
        ];

        $page = Paginator::resolveCurrentPage('page');
        $rows = new LengthAwarePaginator(
            $allRows->slice(($page - 1) * $this->perPage, $this->perPage)->values(),
            $allRows->count(),
            $this->perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page']
        );

        return view('livewire.report.employee-tat', [
            'rows' => $rows,
            'totals' => $totals,
            'offices' => app(ApiService::class)->getActiveOffices(),
        ]);
    }
}
