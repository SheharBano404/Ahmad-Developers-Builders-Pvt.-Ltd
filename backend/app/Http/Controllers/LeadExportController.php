<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('manage', Lead::class);

        return response()->streamDownload(function () use ($request): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['Name', 'Phone', 'Email', 'Source', 'Stage', 'Query status', 'Property', 'Project', 'Budget (PKR)', 'Assigned to', 'Next follow-up', 'Lost reason'], escape: '');
            $leads = Lead::visibleTo($request->user())->with(['property', 'project', 'assignee'])->lazyById();

            foreach ($leads as $lead) {
                $row = [
                    $lead->name, $lead->phone, $lead->email, Lead::SOURCES[$lead->source], Lead::STAGES[$lead->stage],
                    Lead::QUERY_STATUSES[$lead->query_status], $lead->property?->name, $lead->project?->name,
                    $lead->budget_pkr, $lead->assignee?->name, $lead->next_follow_up?->toDateString(), $lead->lost_reason,
                ];
                fputcsv($stream, array_map($this->csvCell(...), $row), escape: '');
            }
            fclose($stream);
        }, 'adb-leads.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function csvCell(?string $value): string
    {
        $value ??= '';

        return preg_match('/^(?:[\t\r\n]|[\p{Z}\p{C}]*[=+@\-＝＋＠－])/u', $value) ? "'".$value : $value;
    }
}
