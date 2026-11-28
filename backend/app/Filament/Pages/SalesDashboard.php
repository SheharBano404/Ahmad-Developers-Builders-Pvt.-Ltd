<?php

namespace App\Filament\Pages;

use App\Models\Lead;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use UnitEnum;

class SalesDashboard extends Page
{
    protected string $view = 'filament.sales-dashboard';

    protected static ?string $title = 'Sales dashboard';

    protected static string | UnitEnum | null $navigationGroup = 'Sales';

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('manage', Lead::class) ?? false;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);
        $leads = Lead::visibleTo(Filament::auth()->user());
        $stages = (clone $leads)->select('stage')->selectRaw('count(*) as total')->groupBy('stage')->pluck('total', 'stage');
        $sources = (clone $leads)->select('source')->selectRaw('count(*) as total')->groupBy('source')->pluck('total', 'source');
        $salespeople = (clone $leads)->select('assignee_id')->selectRaw('count(*) as total')->groupBy('assignee_id')->get();
        $names = User::whereKey($salespeople->pluck('assignee_id')->filter()->all())->pluck('name', 'id');
        $closed = ($stages['won'] ?? 0) + ($stages['lost'] ?? 0);
        $winRate = $closed ? round(($stages['won'] ?? 0) * 100 / $closed, 1).'%' : '—';
        $followUp = (clone $leads)->pendingFollowUp();
        $overdue = (clone $followUp)->whereDate('next_follow_up', '<', today()->toDateString());
        $due = (clone $followUp)->whereDate('next_follow_up', today()->toDateString());

        return [
            'stageLabels' => Lead::STAGES, 'sourceLabels' => Lead::SOURCES,
            'stages' => $stages, 'sources' => $sources, 'salespeople' => $salespeople, 'names' => $names,
            'winRate' => $winRate, 'overdueCount' => (clone $overdue)->count(), 'dueCount' => (clone $due)->count(),
            'overdue' => $overdue->oldest('next_follow_up')->limit(25)->get(),
            'due' => $due->oldest('id')->limit(25)->get(),
        ];
    }
}
