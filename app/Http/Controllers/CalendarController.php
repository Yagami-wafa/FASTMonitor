<?php

namespace App\Http\Controllers;

use App\Models\ContentItem;
use App\Support\Monitor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $month = Carbon::createFromFormat('Y-m', $request->string('bulan', now()->format('Y-m'))->toString())->startOfMonth();
        $from = $month->copy()->startOfWeek(Carbon::MONDAY);
        $to = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $items = Monitor::visibleItems($request->user())
            ->between($from->toDateString(), $to->toDateString())
            ->orderBy('scheduled_date')
            ->get();

        return view('calendar', [
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'map' => Monitor::calendarMap($items),
        ]);
    }
}