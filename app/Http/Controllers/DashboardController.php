<?php

namespace App\Http\Controllers;

use App\Models\ContentItem;
use App\Support\Monitor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today();

        $todayItems = Monitor::visibleItems($user)
            ->between($today->toDateString(), $today->toDateString())
            ->orderBy('type')
            ->get();

        $weekItems = Monitor::visibleItems($user)
            ->between($today->copy()->startOfWeek(Carbon::MONDAY)->toDateString(), $today->copy()->endOfWeek(Carbon::SUNDAY)->toDateString())
            ->get();

        $monthItems = Monitor::visibleItems($user)
            ->between($today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString())
            ->get();

        return view('dashboard', [
            'todayItems' => $todayItems,
            'weekSummary' => Monitor::summarise($weekItems),
            'perPic' => Monitor::perPicPerType($monthItems),
            'onTime' => Monitor::onTimePercent($monthItems),
            'overdue' => $todayItems->filter->isOverdue(),
            'monthTotal' => $monthItems->count(),
            'monthDone' => $monthItems->filter->isComplete()->count(),
        ]);
    }

    public function myTasks(Request $request): View
    {
        $items = ContentItem::query()
            ->where('pic', $request->user()->name)
            ->orderBy('scheduled_date')
            ->orderBy('type')
            ->get()
            ->groupBy(fn (ContentItem $item) => $item->scheduled_date->toDateString());

        return view('tasks.mine', [
            'groups' => $items,
            'summary' => Monitor::summarise($items->flatten()),
        ]);
    }
}