<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\Screen;
use App\Services\ReportArchive;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Unified Single Report Module (Image 1, 2, 3, 4 Replica)
     */
    public function index(Request $request)
    {
        $allMedia = Media::query()->orderBy('name')->get();
        $allPlaylists = Playlist::query()->orderBy('name')->get();
        $allScreens = Screen::query()->orderBy('screen_name')->get();

        $todayDisplay = date('m/d/Y');
        $todayYmd = date('Y-m-d');
        $fromDateRaw = $request->input('from_date', $todayDisplay);
        $endDateRaw = $request->input('end_date', $todayDisplay);
        $fromDate = $this->normalizeDate($fromDateRaw, $todayYmd);
        $endDate = $this->normalizeDate($endDateRaw, $todayYmd);

        $isGenerating = $request->has('generate') || $request->has('report_type');
        $reportType = $request->input('report_type');
        if ($reportType && !in_array(strtolower($reportType), ['media', 'playlist', 'display'])) {
            $reportType = 'media';
        }
        if ($reportType) {
            $reportType = strtolower($reportType);
        }

        $itemId = $request->input('item_id');

        $reportData = null;
        if ($isGenerating && $reportType) {
            if (empty($itemId)) {
                $itemId = 'all';
            }
            $reportData = $this->calculateReportData($fromDate, $endDate, $reportType, $itemId, $allMedia, $allPlaylists, $allScreens);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $reportData,
            ]);
        }

        return view('admin.reports.index', [
            'allMedia' => $allMedia,
            'allPlaylists' => $allPlaylists,
            'allScreens' => $allScreens,
            'fromDate' => $fromDate,
            'endDate' => $endDate,
            'fromDateDisplay' => $this->formatDateDisplay($fromDate),
            'endDateDisplay' => $this->formatDateDisplay($endDate),
            'reportType' => $reportType,
            'itemId' => $itemId,
            'reportData' => $reportData,
            'showReport' => ($isGenerating && $reportData !== null),
        ]);
    }

    /**
     * Normalize date string (handles MM/DD/YYYY and YYYY-MM-DD).
     */
    protected function normalizeDate(?string $date, ?string $default = null): string
    {
        if ($default === null) {
            $default = date('Y-m-d');
        }
        if (empty($date)) {
            return $default;
        }
        $date = trim($date);
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $date, $matches)) {
            return sprintf('%04d-%02d-%02d', $matches[3], $matches[1], $matches[2]);
        }
        $ts = strtotime($date);
        return $ts ? date('Y-m-d', $ts) : $default;
    }

    /**
     * Format date for MM/DD/YYYY display as in screenshots
     */
    protected function formatDateDisplay(string $ymd): string
    {
        $ts = strtotime($ymd);
        return $ts ? date('m/d/Y', $ts) : date('m/d/Y');
    }

    /**
     * Calculate hits, duration, displays, and table rows using existing project data.
     */
    public function calculateReportData(string $fromDate, string $endDate, string $reportType, mixed $itemId, $allMedia, $allPlaylists, $allScreens): array
    {
        // Ensure chronological date range
        if ($fromDate > $endDate) {
            $tmp = $fromDate;
            $fromDate = $endDate;
            $endDate = $tmp;
        }

        $selectedItemName = 'All';

        if ($reportType === 'media') {
            if ($itemId && $itemId !== 'all') {
                $m = $allMedia->firstWhere('id', (int)$itemId);
                if ($m) {
                    $selectedItemName = $m->name . ($m->type ? ' (' . $m->type . ')' : '');
                }
            } else {
                $selectedItemName = 'All Media';
            }
        } elseif ($reportType === 'playlist') {
            if ($itemId && $itemId !== 'all') {
                $p = $allPlaylists->firstWhere('id', (int)$itemId);
                if ($p) {
                    $selectedItemName = $p->name;
                }
            } else {
                $selectedItemName = 'All Playlists';
            }
        } elseif ($reportType === 'display') {
            if ($itemId && $itemId !== 'all') {
                $s = $allScreens->firstWhere('id', (int)$itemId);
                if ($s) {
                    $selectedItemName = $s->screen_name . ' (' . $s->screen_code . ')';
                }
            } else {
                $selectedItemName = 'All Displays';
            }
        }

        $subjectId = ($itemId && $itemId !== 'all') ? (int) $itemId : 0;
        $stored = app(ReportArchive::class)->forRange($reportType, $subjectId, $fromDate, $endDate);
        $rows = [];
        foreach ($stored['rows'] as $index => $line) {
            $rows[] = [
                'index' => $index,
                'day' => $line['day'],
                'display' => $line['display'],
                'screen_id' => $line['screen_id'],
                'count' => $line['count'],
                'duration' => $this->formatDuration($line['duration_seconds']),
                'duration_seconds' => $line['duration_seconds'],
            ];
        }

        return [
            'report_type' => $reportType,
            'item_id' => $itemId,
            'selected_item_name' => $selectedItemName,
            'from_date' => $fromDate,
            'end_date' => $endDate,
            'total_hits' => $stored['hits'],
            'total_duration' => $this->formatDuration($stored['duration_seconds']),
            'total_duration_seconds' => $stored['duration_seconds'],
            'total_displays' => $stored['displays'],
            'rows' => $rows,
        ];
    }

    /**
     * Format seconds to MM:SS or HH:MM:SS
     */
    protected function formatDuration(int $seconds): string
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
        }
        return sprintf('%02d:%02d', $minutes, $secs);
    }

    /**
     * Export As CSV matching Image 4
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $todayYmd = date('Y-m-d');
        $fromDate = $this->normalizeDate($request->input('from_date'), $todayYmd);
        $endDate = $this->normalizeDate($request->input('end_date'), $todayYmd);
        $reportType = strtolower($request->input('report_type', 'media'));
        $itemId = $request->input('item_id', 'all');

        $allMedia = Media::query()->get();
        $allPlaylists = Playlist::query()->get();
        $allScreens = Screen::query()->get();

        $reportData = $this->calculateReportData($fromDate, $endDate, $reportType, $itemId, $allMedia, $allPlaylists, $allScreens);

        $filename = "report-{$reportType}-{$fromDate}.csv";

        return response()->streamDownload(function () use ($reportData) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['#', 'Day', 'Display', 'Count', 'Duration']);
            foreach ($reportData['rows'] as $r) {
                fputcsv($out, [
                    $r['index'],
                    $r['day'],
                    $r['display'],
                    $r['count'],
                    $r['duration'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Export As HTML matching Image 4
     */
    public function exportHtml(Request $request)
    {
        $todayYmd = date('Y-m-d');
        $fromDate = $this->normalizeDate($request->input('from_date'), $todayYmd);
        $endDate = $this->normalizeDate($request->input('end_date'), $todayYmd);
        $reportType = strtolower($request->input('report_type', 'media'));
        $itemId = $request->input('item_id', 'all');

        $allMedia = Media::query()->get();
        $allPlaylists = Playlist::query()->get();
        $allScreens = Screen::query()->get();

        $reportData = $this->calculateReportData($fromDate, $endDate, $reportType, $itemId, $allMedia, $allPlaylists, $allScreens);

        return view('admin.reports.export_html', [
            'reportData' => $reportData,
            'fromDate' => $fromDate,
            'endDate' => $endDate,
            'reportType' => $reportType,
        ]);
    }

    // Legacy Redirects
    public function screens(Request $request) { return redirect()->route('reports.index'); }
    public function screensCsv(Request $request): StreamedResponse { return $this->exportCsv($request); }
    public function assignments(Request $request) { return redirect()->route('reports.index'); }
    public function assignmentsCsv(Request $request): StreamedResponse { return $this->exportCsv($request); }
    public function media(Request $request) { return redirect()->route('reports.index'); }
    public function mediaCsv(Request $request): StreamedResponse { return $this->exportCsv($request); }
}
