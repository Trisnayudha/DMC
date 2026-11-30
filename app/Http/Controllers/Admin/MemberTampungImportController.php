<?php

namespace App\Http\Controllers\Admin;

use App\Exports\MemberImportTampungReport;
use App\Exports\MemberImportTampungTemplate;
use App\Http\Controllers\Controller;
use App\Services\MemberImport\TampungImportJournal;
use App\Services\MemberImport\TampungImportService;
use App\Services\MemberImport\TampungRowClassifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * "Import from Data Tampung" on Members DMC: upload → preview (read-only)
 * → commit in small AJAX chunks. One-off migration tool; the same logic is
 * available as `php artisan members:import-tampung`.
 */
class MemberTampungImportController extends Controller
{
    const UPLOAD_DIR = 'member-import/uploads';
    const CHUNK_SIZE = 10;
    const REVERT_PLAN_CHUNK = 50;
    const REVERT_RUN_CHUNK = 20;

    /** @var TampungImportService */
    private $service;

    public function __construct(TampungImportService $service)
    {
        $this->service = $service;
    }

    public function template()
    {
        return Excel::download(new MemberImportTampungTemplate(), 'template-import-member-tampung.xlsx');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        $token = (string) Str::uuid();
        $extension = strtolower($request->file('file')->getClientOriginalExtension() ?: 'xlsx');
        $request->file('file')->storeAs(self::UPLOAD_DIR, $token . '.' . $extension, 'local');

        return redirect()->route('users.tampung_import.preview', $token);
    }

    public function preview(string $token)
    {
        $parsed = $this->service->analyze($this->filePath($token));

        if ($parsed['missing'] || !$parsed['rows']) {
            $message = $parsed['missing']
                ? 'Data Tampung import: missing required column(s) ' . implode(', ', $parsed['missing']) . '. Use the template.'
                : 'Data Tampung import: the file has no data rows.';

            return redirect()->route('users')->with('error', $message);
        }

        $mailchimp = $this->service->mailchimpStatuses();

        return view('admin.users.tampung_import.preview', [
            'token'      => $token,
            'rows'       => $parsed['rows'],
            'counts'     => TampungImportService::counts($parsed['rows']),
            'actions'    => TampungImportService::statusActions(),
            'mailchimp'  => $mailchimp ?: [],
            'mailchimpOk'=> $mailchimp !== null,
            'committed'  => is_file($this->resultsPath($token)),
            'revertable' => count($this->journal($token)->activeEntries()),
        ]);
    }

    /**
     * Processes the next CHUNK_SIZE rows starting at `offset`. The file is
     * re-classified on every call, so a retried chunk never imports twice.
     */
    public function commit(Request $request, string $token)
    {
        $request->validate([
            'offset'     => 'required|integer|min:0',
            'max_writes' => 'nullable|integer|min:0',
            'mailchimp'  => 'required|boolean',
        ]);

        $lock = Cache::lock('tampung-import:' . $token, 300);
        if (!$lock->get()) {
            return response()->json(['message' => 'This import is already running in another tab.'], 409);
        }

        try {
            @set_time_limit(300);

            $rows = $this->service->analyze($this->filePath($token))['rows'];

            $mailchimp = null;
            if ($request->boolean('mailchimp')) {
                $mailchimp = $this->service->mailchimpStatuses();
                if ($mailchimp === null) {
                    return response()->json(['message' => 'The Mailchimp audience could not be loaded. Nothing was imported in this step.'], 422);
                }
            }

            return response()->json($this->processChunk($token, $rows, $request, $mailchimp));
        } finally {
            $lock->release();
        }
    }

    public function report(string $token)
    {
        $resultsPath = $this->resultsPath($token);

        if (is_file($resultsPath)) {
            $lines = json_decode((string) file_get_contents($resultsPath), true) ?: [];
            ksort($lines);
            $kind = 'commit';
        } else {
            $mailchimp = $this->service->mailchimpStatuses() ?: [];
            $lines = array_map(function ($row) use ($mailchimp) {
                return TampungImportService::reportLine($row, null, $mailchimp);
            }, $this->service->analyze($this->filePath($token))['rows']);
            $kind = 'preview';
        }

        return Excel::download(
            new MemberImportTampungReport(array_values($lines)),
            'data-tampung-import-' . $kind . '-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    private function processChunk(string $token, array $rows, Request $request, ?array $mailchimp): array
    {
        $offset = (int) $request->input('offset');
        $maxWrites = (int) $request->input('max_writes', 0);
        $importer = $this->service->importer($mailchimp);

        $lines = [];
        $results = [];
        $writes = 0;
        $index = $offset;
        $limitReached = false;

        for (; $index < count($rows) && $index < $offset + self::CHUNK_SIZE; $index++) {
            $row = $rows[$index];
            $isWrite = in_array($row['status'], TampungRowClassifier::PROCESSED, true);

            if ($isWrite && $maxWrites > 0 && $writes >= $maxWrites) {
                $limitReached = true;
                break;
            }

            $outcome = $importer->import($row, $this->journal($token));
            $writes += ($isWrite && $outcome['result'] !== 'failed') ? 1 : 0;
            $lines[$index] = TampungImportService::reportLine($row, $outcome, $mailchimp ?: []);
            $results[] = [
                'index'     => $index,
                'result'    => $outcome['result'],
                'user_id'   => $outcome['user_id'],
                'mailchimp' => $outcome['mailchimp'] ?? '',
                'notes'     => implode(' | ', $outcome['notes'] ?? []),
            ];
        }

        $this->appendResults($token, $lines);

        return [
            'next_offset' => $index,
            'total'       => count($rows),
            'writes'      => $writes,
            'done'        => $limitReached || $index >= count($rows),
            'results'     => $results,
        ];
    }

    /**
     * Revert page: lists what will be undone (loaded in chunks by revertPlan).
     */
    public function revert(string $token)
    {
        $this->filePath($token);

        return view('admin.users.tampung_import.revert', [
            'token' => $token,
            'total' => count($this->journal($token)->activeEntries()),
        ]);
    }

    /** Read-only plan for the next REVERT_PLAN_CHUNK active entries from `offset`. */
    public function revertPlan(Request $request, string $token)
    {
        $offset = max(0, (int) $request->query('offset', 0));
        $entries = array_slice($this->journal($token)->activeEntries(), $offset, self::REVERT_PLAN_CHUNK);
        $plans = $this->service->reverter()->plan($entries);

        return response()->json([
            'plans'       => TampungImportService::planRows($plans),
            'next_offset' => $offset + count($entries),
            'done'        => count($entries) < self::REVERT_PLAN_CHUNK,
        ]);
    }

    /**
     * Reverts the next REVERT_RUN_CHUNK active entries. Entries whose revert
     * failed stay active, so the client passes how many to `skip`.
     */
    public function revertRun(Request $request, string $token)
    {
        $request->validate(['skip' => 'required|integer|min:0']);

        $lock = Cache::lock('tampung-import:' . $token, 300);
        if (!$lock->get()) {
            return response()->json(['message' => 'An import or revert of this file is already running.'], 409);
        }

        try {
            @set_time_limit(300);
            $journal = $this->journal($token);
            $entries = array_slice($journal->activeEntries(), (int) $request->input('skip'), self::REVERT_RUN_CHUNK);
            $results = $this->service->reverter()->revert($entries, $journal);

            return response()->json([
                'results' => $results,
                'done'    => count($entries) < self::REVERT_RUN_CHUNK,
            ]);
        } finally {
            $lock->release();
        }
    }

    private function journal(string $token): TampungImportJournal
    {
        return new TampungImportJournal(storage_path('app/' . self::UPLOAD_DIR . '/' . $token . '.journal.jsonl'));
    }

    private function appendResults(string $token, array $lines): void
    {
        $path = $this->resultsPath($token);
        $existing = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];

        file_put_contents($path, json_encode($lines + $existing), LOCK_EX);
    }

    private function filePath(string $token): string
    {
        $matches = glob(storage_path('app/' . self::UPLOAD_DIR . '/' . $token . '.{xlsx,xls,csv}'), GLOB_BRACE) ?: [];
        abort_if(!$matches, 404, 'Upload not found. Please upload the file again.');

        return $matches[0];
    }

    private function resultsPath(string $token): string
    {
        return storage_path('app/' . self::UPLOAD_DIR . '/' . $token . '.results.json');
    }
}
