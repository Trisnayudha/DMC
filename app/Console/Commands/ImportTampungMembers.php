<?php

namespace App\Console\Commands;

use App\Exports\MemberImportTampungReport;
use App\Exports\MemberImportTampungTemplate;
use App\Services\MemberImport\TampungImportJournal;
use App\Services\MemberImport\TampungImportService;
use App\Services\MemberImport\TampungRowClassifier;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

/**
 * One-off migration of the "data tampung" member list into users / profiles /
 * company as ACTIVE members. Same logic as the "Import from Data Tampung"
 * button on Members DMC (MemberTampungImportController).
 *
 *   php artisan members:import-tampung --template          → writes the Excel template
 *   php artisan members:import-tampung file.xlsx           → dry run, nothing is written
 *   php artisan members:import-tampung file.xlsx --commit  → writes (asks for confirmation)
 *
 * Safe to re-run: rows already imported come back as ALREADY_ACTIVE.
 */
class ImportTampungMembers extends Command
{
    protected $signature = 'members:import-tampung
        {file? : Path to the .xlsx/.csv file}
        {--commit : Write to the database (default is a dry run)}
        {--limit=0 : Only process the first N NEW/ACTIVATE rows (for a trial batch)}
        {--skip-mailchimp : Do not subscribe emails to Mailchimp}
        {--template : Write the Excel template and exit}
        {--revert= : Path of a journal-*.jsonl written by a commit; shows (or with --commit runs) its revert}';

    protected $description = 'One-off import of the data tampung member list as active members';

    const OUTPUT_DIR = 'member-import';

    public function handle(TampungImportService $service): int
    {
        if ($this->option('template')) {
            $relative = self::OUTPUT_DIR . '/template-import-member-tampung.xlsx';
            Excel::store(new MemberImportTampungTemplate(), $relative, 'local');
            $this->info('Template written: ' . storage_path('app/' . $relative));

            return self::SUCCESS;
        }

        if ($this->option('revert')) {
            return $this->revert($service, (string) $this->option('revert'));
        }

        $file = (string) $this->argument('file');
        if ($file === '' || !is_file($file)) {
            $this->error('File not found: ' . $file);

            return self::FAILURE;
        }

        $parsed = $service->analyze($file);
        if ($parsed['missing']) {
            $this->error('Missing required column(s): ' . implode(', ', $parsed['missing'])
                . '. Found: ' . implode(', ', array_keys($parsed['columns'])));

            return self::FAILURE;
        }
        if (!$parsed['rows']) {
            $this->error('The file has no data rows.');

            return self::FAILURE;
        }
        $rows = $parsed['rows'];

        $mailchimp = null;
        if (!$this->option('skip-mailchimp')) {
            $mailchimp = $service->mailchimpStatuses(true);
            if ($mailchimp === null) {
                $this->error('Could not load the Mailchimp audience. Fix the Mailchimp config or pass --skip-mailchimp.');

                return self::FAILURE;
            }
        }

        $this->printSummary($rows);

        if (!$this->option('commit')) {
            $lines = array_map(function ($row) use ($mailchimp) {
                return TampungImportService::reportLine($row, null, $mailchimp ?: []);
            }, $rows);
            $this->info('Dry run only, nothing was written. Report: ' . $this->writeReport($lines, 'dry-run'));
            $this->line('Run again with --commit (optionally --limit=5 first) to import.');

            return self::SUCCESS;
        }

        return $this->commit($rows, $service, $mailchimp);
    }

    private function commit(array $rows, TampungImportService $service, ?array $mailchimp): int
    {
        $limit = max(0, (int) $this->option('limit'));
        $writes = 0;
        $selected = [];
        foreach ($rows as $index => $row) {
            $isWrite = in_array($row['status'], TampungRowClassifier::PROCESSED, true);
            if ($isWrite && $limit && $writes >= $limit) {
                continue;
            }
            if ($isWrite || $row['status'] === TampungRowClassifier::ALREADY_ACTIVE) {
                $selected[$index] = true;
                $writes += $isWrite ? 1 : 0;
            }
        }

        $connection = config('database.connections.' . config('database.default'));
        $this->warn(sprintf(
            'About to write %d member(s) to database "%s" on %s%s.',
            $writes,
            $connection['database'] ?? '?',
            $connection['host'] ?? '?',
            $mailchimp === null ? '' : ' and sync Mailchimp'
        ));
        if (!$this->confirm('Continue?')) {
            return self::FAILURE;
        }

        $importer = $service->importer($mailchimp);
        $journal = new TampungImportJournal(storage_path('app/' . self::OUTPUT_DIR . '/journal-' . now()->format('Ymd-His') . '.jsonl'));
        $this->line('Revert journal: ' . $journal->path());
        $lines = [];
        $counts = [];

        $bar = $this->output->createProgressBar(count($rows));
        foreach ($rows as $index => $row) {
            $outcome = isset($selected[$index]) ? $importer->import($row, $journal) : ['result' => 'skipped'];
            $counts[$outcome['result']] = ($counts[$outcome['result']] ?? 0) + 1;
            $lines[] = TampungImportService::reportLine($row, $outcome, $mailchimp ?: []);
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);

        $this->table(['Result', 'Rows'], collect($counts)->map(function ($n, $result) {
            return [$result, $n];
        })->values()->all());

        $this->info('Report (keep it: it lists previous status / member ID per user): ' . $this->writeReport($lines, 'commit'));
        $this->line('To undo this run: php artisan members:import-tampung --revert="' . $journal->path() . '"');

        return ($counts['failed'] ?? 0) > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function revert(TampungImportService $service, string $path): int
    {
        if (!is_file($path)) {
            $this->error('Journal not found: ' . $path);

            return self::FAILURE;
        }

        $journal = new TampungImportJournal($path);
        $entries = $journal->activeEntries();
        if (!$entries) {
            $this->info('Nothing left to revert in this journal.');

            return self::SUCCESS;
        }

        $reverter = $service->reverter();
        $plans = TampungImportService::planRows($reverter->plan($entries));
        $this->table(['Row', 'Email', 'User', 'Will be reverted', 'Will be kept (reason)'], array_map(function ($p) {
            return [$p['row'], $p['email'], '#' . $p['user_id'], implode("\n", $p['actions']) ?: '-', implode("\n", $p['skips']) ?: '-'];
        }, $plans));

        if (!$this->option('commit')) {
            $this->info('Dry run only. Add --commit to revert.');

            return self::SUCCESS;
        }
        if (!$this->confirm('Revert ' . count($entries) . ' imported row(s) on the live database?')) {
            return self::FAILURE;
        }

        $results = $reverter->revert($entries, $journal);
        $counts = array_count_values(array_column($results, 'status'));
        $this->table(['Result', 'Rows'], collect($counts)->map(function ($n, $status) {
            return [$status, $n];
        })->values()->all());

        return ($counts['failed'] ?? 0) > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function printSummary(array $rows): void
    {
        $counts = TampungImportService::counts($rows);
        $table = [];
        foreach (TampungImportService::statusActions() as $status => $action) {
            $table[] = [$status, $counts[$status], $action];
        }
        $this->table(['Status', 'Rows', 'Action'], $table);

        $toWrite = array_filter($rows, function ($row) {
            return in_array($row['status'], TampungRowClassifier::PROCESSED, true);
        });
        $verified = count(array_filter($toWrite, function ($row) {
            return $row['company_template'] !== null;
        }));
        $this->line(sprintf('Company: %d of %d rows to import match an already-verified company.', $verified, count($toWrite)));
    }

    private function writeReport(array $lines, string $kind): string
    {
        $relative = self::OUTPUT_DIR . '/report-' . $kind . '-' . now()->format('Ymd-His') . '.xlsx';
        Excel::store(new MemberImportTampungReport($lines), $relative, 'local');

        return storage_path('app/' . $relative);
    }
}
