<?php

namespace App\Services;

use App\Models\TaskGroup;
use App\Support\DueView;
use App\Support\FlagFilter;
use App\Support\TaskWindow;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Validation\ValidationException;

class TaskExport
{
    public function __construct(private TaskBoard $board) {}

    /**
     * @param  array<string, array{column: string, direction: string}>  $groupSorts
     * @param  list<int|string>  $groupIds
     * @return array{html: string, filename: string, summary: string}
     */
    public function document(
        string $search,
        string $timeframe,
        bool $showFinished,
        array $groupSorts,
        array $groupIds,
        bool $includeReports,
        bool $expandSubtasks = true,
        bool $expandDetails = true,
        string $dueView = DueView::ALL,
        string $flagFilter = FlagFilter::ALL,
    ): array {
        $board = $this->board->collect($search, $timeframe, $showFinished, $groupSorts, $dueView, $flagFilter);
        $wanted = [];

        foreach ($groupIds as $id) {
            $id = (string) $id;

            if (preg_match('/^\d+$/', $id) === 1) {
                $wanted[$id] = true;
            }
        }

        $groups = $board['groups']
            ->reject(fn (TaskGroup $group) => (bool) $group->hidden_by_search)
            ->filter(fn (TaskGroup $group) => isset($wanted[(string) $group->id]))
            ->values();

        if ($groups->isEmpty() && ! $includeReports) {
            throw ValidationException::withMessages([
                'exportGroups' => 'Choose a task group or reports.',
            ]);
        }

        $label = TaskWindow::OPTIONS[$timeframe] ?? TaskWindow::OPTIONS['6m'];
        $search = trim($search);
        $names = $groups->pluck('name')->all();

        if ($includeReports) {
            $names[] = 'Reports';
        }

        $summary = 'Included: '.implode(', ', $names).'. Timeframe: '.$label.'.';

        if ($search !== '') {
            $summary .= ' Search: '.$search.'.';
        }

        $summary .= $expandSubtasks ? ' Sub-tasks are expanded.' : ' Sub-tasks are left out.';
        $summary .= $expandDetails ? ' Details are expanded.' : ' Details are left out.';

        $html = view('exports.tasks-pdf', [
            'groups' => $groups,
            'reports' => $includeReports ? $board['reports'] : null,
            'reportsEmpty' => $board['reportsEmpty'],
            'timeframe' => $label,
            'search' => $search,
            'showFinished' => $showFinished,
            'expandSubtasks' => $expandSubtasks,
            'expandDetails' => $expandDetails,
            'generatedAt' => now()->timezone(config('app.timezone'))->format('Y-m-d H:i'),
        ])->render();

        return [
            'html' => $html,
            'filename' => 'tasks-'.now()->timezone(config('app.timezone'))->format('Y-m-d').'.pdf',
            'summary' => $summary,
        ];
    }

    /**
     * @param  array<string, array{column: string, direction: string}>  $groupSorts
     * @param  list<int|string>  $groupIds
     * @return array{html: string, pdf: string, filename: string, summary: string}
     */
    public function package(
        string $search,
        string $timeframe,
        bool $showFinished,
        array $groupSorts,
        array $groupIds,
        bool $includeReports,
        bool $expandSubtasks = true,
        bool $expandDetails = true,
        string $dueView = DueView::ALL,
        string $flagFilter = FlagFilter::ALL,
    ): array {
        $document = $this->document($search, $timeframe, $showFinished, $groupSorts, $groupIds, $includeReports, $expandSubtasks, $expandDetails, $dueView, $flagFilter);
        $document['pdf'] = $this->pdf($document['html']);

        return $document;
    }

    public function pdf(string $html): string
    {
        $cache = storage_path('framework/cache');
        $options = new Options;
        $options->set([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'fontCache' => $cache,
            'tempDir' => $cache,
        ]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }
}
