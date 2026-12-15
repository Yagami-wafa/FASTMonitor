<?php

namespace App\Http\Controllers;

use App\Enums\ContentType;
use App\Models\ActivityLog;
use App\Support\Monitor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $month] = $this->bounds($request);
        $items = $this->items($request, $from, $to);

        return view('reports.index', [
            'month' => $month,
            'items' => $items,
            'perPic' => Monitor::perPicPerType($items),
            'summary' => Monitor::summarise($items),
            'onTime' => Monitor::onTimePercent($items),
            'perType' => $items->countBy(fn ($i) => $i->type->shortLabel()),
            'donePerType' => $items->filter->isComplete()->countBy(fn ($i) => $i->type->shortLabel()),
        ]);
    }

    /** CSV — opens directly in Excel. The print view covers PDF. */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $month] = $this->bounds($request);
        $items = $this->items($request, $from, $to);

        $filename = sprintf('rekap-konten-%s-%s.csv', $request->string('pic', 'semua'), $month->format('Y-m'));

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8
            fputcsv($out, ['Tanggal', 'Hari', 'Jenis', 'Kode', 'Tema', 'Judul', 'PIC', 'Status', 'Selesai', 'Deadline', 'Overdue']);

            foreach ($items as $item) {
                fputcsv($out, [
                    $item->scheduled_date->format('d/m/Y'),
                    $item->day_name,
                    $item->type->shortLabel(),
                    $item->code,
                    $item->theme,
                    $item->title,
                    $item->pic,
                    $item->doneCount().'/'.$item->statusCount().' kolom selesai',
                    $item->completed_at?->format('d/m/Y H:i'),
                    $item->deadline(),
                    $item->isOverdue() ? 'YA' : 'TIDAK',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function audit(Request $request): View
    {
        return view('reports.audit', [
            'logs' => ActivityLog::query()
                ->with('contentItem')
                ->when($request->filled('user'), fn ($q) => $q->where('user_name', $request->string('user')))
                ->latest('id')
                ->paginate(100)
                ->withQueryString(),
            'users' => ActivityLog::query()->distinct()->orderBy('user_name')->pluck('user_name'),
        ]);
    }

    private function items(Request $request, string $from, string $to): Collection
    {
        return Monitor::visibleItems($request->user())
            ->between($from, $to)
            ->when($request->filled('pic'), fn ($q) => $q->where('pic', $request->string('pic')))
            ->when($request->filled('jenis'), fn ($q) => $q->where('type', ContentType::from($request->string('jenis')->toString())->value))
            ->orderBy('scheduled_date')
            ->get();
    }

    /** @return array{0: string, 1: string, 2: Carbon} */
    private function bounds(Request $request): array
    {
        $month = Carbon::createFromFormat('Y-m', $request->string('bulan', now()->format('Y-m'))->toString())->startOfMonth();

        return [$month->toDateString(), $month->copy()->endOfMonth()->toDateString(), $month];
    }
}
