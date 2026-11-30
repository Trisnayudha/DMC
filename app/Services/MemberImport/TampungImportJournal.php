<?php

namespace App\Services\MemberImport;

use Illuminate\Support\Str;

/**
 * Append-only record (JSON Lines) of exactly what the data tampung import
 * changed per row: before/after snapshots of the user, profile and company
 * rows, subcategory pivot, and Mailchimp. TampungImportReverter only ever
 * undoes what is written here.
 *
 * Each import row is appended right after it commits, so a crash mid-run
 * never loses the record of rows that were already written.
 */
class TampungImportJournal
{
    /** @var string */
    private $path;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return is_file($this->path);
    }

    public function appendImport(array $entry): void
    {
        $entry['type'] = 'import';
        $entry['id'] = (string) Str::uuid();
        $entry['at'] = now()->toDateTimeString();
        $this->append($entry);
    }

    public function appendRevert(string $entryId, array $summary): void
    {
        $this->append(['type' => 'revert', 'entry' => $entryId, 'at' => now()->toDateTimeString()] + $summary);
    }

    /**
     * Import entries without a finished revert attempt, oldest first. A
     * partial / skipped revert is final (what was left is reported for a
     * manual check); only a revert that crashed ('failed') can be retried.
     *
     * @return array[]
     */
    public function activeEntries(): array
    {
        $imports = [];
        $reverted = [];

        foreach ($this->lines() as $line) {
            if (($line['type'] ?? '') === 'import') {
                $imports[$line['id']] = $line;
            } elseif (($line['type'] ?? '') === 'revert' && ($line['status'] ?? '') !== 'failed') {
                $reverted[$line['entry']] = true;
            }
        }

        return array_values(array_diff_key($imports, $reverted));
    }

    private function lines(): array
    {
        if (!$this->exists()) {
            return [];
        }

        $lines = [];
        foreach (file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $lines[] = $decoded;
            }
        }

        return $lines;
    }

    private function append(array $line): void
    {
        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($this->path, json_encode($line) . "\n", FILE_APPEND | LOCK_EX);
    }
}
