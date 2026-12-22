<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DmcSponsorSurvey;
use App\Services\SponsorSurveyDraftService;
use Illuminate\Http\Request;

/**
 * Admin view of the public sponsor survey (dmc_sponsor_surveys).
 * The answer summary only counts submitted surveys; autosaved drafts
 * (status in_progress) are listed but never counted as responses.
 */
class SponsorSurveyResponseController extends Controller
{
    public function index(Request $request, SponsorSurveyDraftService $drafts)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'year' => 'nullable|integer|min:2000|max:2100',
            'status' => 'nullable|in:' . DmcSponsorSurvey::STATUS_COMPLETED . ',' . DmcSponsorSurvey::STATUS_IN_PROGRESS,
        ]);
        $search = trim($filters['search'] ?? '');
        $year = $filters['year'] ?? null;
        $tracking = $drafts->enabled();
        $status = $tracking ? ($filters['status'] ?? null) : null;

        $responses = $this->baseQuery($search, $year)
            ->when($status, function ($query) use ($status) { $query->where('status', $status); })
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        $statusCounts = $tracking
            ? $this->baseQuery($search, $year)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')
            : collect();

        $completedQuery = $this->baseQuery($search, $year)
            ->when($tracking, function ($query) { $query->completed(); });

        return view('admin.sponsor_survey.index', [
            'responses' => $responses,
            'search' => $search,
            'year' => $year,
            'status' => $status,
            'tracking' => $tracking,
            'statusCounts' => $statusCounts,
            'summary' => $this->summary($completedQuery, $drafts->storesNewAnswers()),
        ]);
    }

    public function show(DmcSponsorSurvey $sponsorSurvey, SponsorSurveyDraftService $drafts)
    {
        return view('admin.sponsor_survey.show', [
            'response' => $sponsorSurvey,
            'storesNewAnswers' => $drafts->storesNewAnswers(),
        ]);
    }

    private function baseQuery(string $search, $year)
    {
        return DmcSponsorSurvey::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('company', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->when($year, function ($query) use ($year) { $query->whereYear('created_at', $year); });
    }

    /**
     * Answer counts per single-choice question. Current options come first in
     * form order; any older option labels (2025 form) follow, marked as legacy.
     */
    private function summary($completedQuery, bool $withBenefits): array
    {
        $total = (clone $completedQuery)->count();
        $questions = [];

        foreach (DmcSponsorSurvey::CHOICE_QUESTIONS as $column => $question) {
            list($number, $label, $options) = $question;

            $counts = (clone $completedQuery)
                ->where($column, '!=', '')
                ->selectRaw($column . ' as answer, COUNT(*) as total')
                ->groupBy($column)
                ->pluck('total', 'answer');

            // Match case-insensitively: the 2025 form saved e.g. "Yes, definitely"
            $rows = [];
            foreach ($options as $option) {
                $rows[strtolower($option)] = ['answer' => $option, 'total' => 0, 'legacy' => false];
            }
            foreach ($counts as $answer => $count) {
                $key = strtolower(trim($answer));
                if (!isset($rows[$key])) {
                    $rows[$key] = ['answer' => $answer, 'total' => 0, 'legacy' => true];
                }
                $rows[$key]['total'] += (int) $count;
            }
            $rows = array_values($rows);

            $questions[] = ['number' => $number, 'label' => $label, 'rows' => $rows, 'answered' => array_sum(array_column($rows, 'total')), 'multi' => false];
        }

        if ($withBenefits) {
            $questions[] = $this->benefitsSummary($completedQuery);
            usort($questions, function ($a, $b) { return $a['number'] <=> $b['number']; });
        }

        return ['total' => $total, 'questions' => $questions];
    }

    /**
     * Q4 is multi-select, so each option is counted against the number of
     * surveys that had the question (rows submitted before it existed are NULL).
     * Percentages can add up to more than 100%.
     */
    private function benefitsSummary($completedQuery): array
    {
        $answers = (clone $completedQuery)->whereNotNull('benefits_used')->pluck('benefits_used');

        $rows = [];
        foreach (DmcSponsorSurvey::BENEFIT_OPTIONS as $option) {
            $rows[$option] = ['answer' => $option, 'total' => 0, 'legacy' => false];
        }
        foreach ($answers as $selected) {
            $selected = is_array($selected) ? $selected : json_decode((string) $selected, true);
            foreach ((array) $selected as $option) {
                if (!isset($rows[$option])) {
                    $rows[$option] = ['answer' => $option, 'total' => 0, 'legacy' => true];
                }
                $rows[$option]['total']++;
            }
        }

        return [
            'number' => 4,
            'label' => 'Sponsorship benefits utilized (select all that apply)',
            'rows' => array_values($rows),
            'answered' => $answers->count(),
            'multi' => true,
        ];
    }
}
