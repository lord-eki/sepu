<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateMonthlyReportRequest;
use App\Jobs\GenerateMonthlyReportsJob;
use App\Models\GeneratedReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeneratedReportController extends Controller
{
    // Lists the generated report packs, newest period first.
    public function index(): Response
    {
        return Inertia::render('Reports/Generated/Index', [
            'reports' => GeneratedReport::orderByDesc('period_start')->limit(36)->get(),
        ]);
    }

    // Downloads a generated report file.
    public function download(GeneratedReport $report): StreamedResponse
    {
        abort_unless(
            $report->status === 'completed' && $report->file_path && Storage::disk('local')->exists($report->file_path),
            404
        );

        return Storage::disk('local')->download($report->file_path, 'SEPU-monthly-reports-' . $report->period_start->format('Y-m') . '.xlsx');
    }

    // Queues the report pack for a chosen month.
    public function generate(GenerateMonthlyReportRequest $request): RedirectResponse
    {
        GenerateMonthlyReportsJob::dispatch($request->validated('month'));

        return back()->with('success', 'The report pack is being prepared. You will be notified when it is ready.');
    }
}