<?php

namespace App\Services\MemberImport;

use App\Models\User;
use App\Services\Membership\MemberVerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Undoes data tampung import entries from the journal — conservatively:
 *
 *  - A user the import CREATED is deleted only if nothing touched it since
 *    (same updated_at on user/profile/company, no password, no reference
 *    in any other table). Otherwise the whole entry is left alone.
 *  - On an EXISTING user, each field goes back to its old value only while
 *    it still holds what the import wrote; anything edited since is kept.
 *  - Mailchimp: archived only if the import put the email there (it was
 *    not in the audience before) and the user's membership was reverted.
 *
 * Whatever is not reverted is reported, never forced.
 */
class TampungImportReverter
{
    /** @var MemberVerificationService */
    private $verification;

    public function __construct(MemberVerificationService $verification)
    {
        $this->verification = $verification;
    }

    /**
     * Read-only: what reverting each entry would do.
     *
     * @return array[] ['entry', 'actions' => string[], 'skips' => string[], 'ops' => callable[], 'after' => callable[]]
     */
    public function plan(array $entries): array
    {
        $createdIds = [];
        foreach ($entries as $entry) {
            if ($entry['created']) {
                $createdIds[] = (int) $entry['user_id'];
            }
        }
        $refs = TampungSnapshot::externalReferences($createdIds);

        $plans = [];
        foreach ($entries as $entry) {
            $plans[] = $entry['created']
                ? $this->planCreated($entry, $refs[(int) $entry['user_id']] ?? [])
                : $this->planExisting($entry);
        }

        return $plans;
    }

    /**
     * @return array[] per entry: ['entry_id', 'row', 'email', 'user_id', 'status', 'actions', 'skips']
     */
    public function revert(array $entries, TampungImportJournal $journal): array
    {
        $results = [];

        foreach ($this->plan($entries) as $plan) {
            $entry = $plan['entry'];
            $status = !$plan['ops'] ? 'skipped' : ($plan['skips'] ? 'partial' : 'reverted');

            try {
                if ($plan['ops']) {
                    DB::transaction(function () use ($plan) {
                        foreach ($plan['ops'] as $op) {
                            $op();
                        }
                    });
                    foreach ($plan['after'] as $op) {
                        $op();
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Tampung revert of row ' . $entry['row'] . ' failed: ' . $e->getMessage());
                $status = 'failed';
                $plan['skips'][] = 'Error: ' . $e->getMessage();
            }

            $summary = ['status' => $status, 'actions' => $plan['actions'], 'skips' => $plan['skips']];
            $journal->appendRevert($entry['id'], $summary);

            $results[] = [
                'entry_id' => $entry['id'],
                'row'      => $entry['row'],
                'email'    => $entry['email'],
                'user_id'  => $entry['user_id'],
            ] + $summary;
        }

        return $results;
    }

    private function planCreated(array $entry, array $externalRefs): array
    {
        $plan = $this->emptyPlan($entry);
        $userId = (int) $entry['user_id'];
        $after = $entry['after'];

        $user = TampungSnapshot::user($userId);
        if (!$user) {
            $plan['skips'][] = 'User #' . $userId . ' no longer exists; nothing to revert.';

            return $plan;
        }

        $reasons = [];
        if ($user['updated_at'] !== ($after['user']['updated_at'] ?? null)) {
            $reasons[] = 'user was edited after the import';
        }
        if ($user['has_password']) {
            $reasons[] = 'user has set a password';
        }
        if ($externalRefs) {
            $reasons[] = 'user is used in: ' . implode(', ', $externalRefs);
        }

        $profileId = $after['profile']['id'] ?? null;
        $companyId = $after['company']['id'] ?? null;
        if (DB::table('profiles')->where('users_id', $userId)->where('id', '!=', (int) $profileId)->exists()
            || DB::table('company')->where('users_id', $userId)->where('id', '!=', (int) $companyId)->exists()) {
            $reasons[] = 'user has other profile/company records added after the import';
        }

        if ($profileId) {
            $profile = TampungSnapshot::profileById((int) $profileId);
            if ($profile && $profile['updated_at'] !== $after['profile']['updated_at']) {
                $reasons[] = 'profile was edited after the import';
            }
        }

        if ($companyId) {
            $company = TampungSnapshot::company((int) $companyId);
            if ($company && $company['updated_at'] !== $after['company']['updated_at']) {
                $reasons[] = 'company was edited after the import';
            }
            if ($this->companyUsedByOthers((int) $companyId, $userId)) {
                $reasons[] = 'company is linked to another member';
            }
        }

        if ($reasons) {
            $plan['skips'][] = 'Kept user #' . $userId . ': ' . implode('; ', $reasons) . '.';

            return $plan;
        }

        $plan['actions'][] = 'Delete user #' . $userId . ' with its profile' . ($companyId ? ' and company #' . $companyId : '');
        $plan['ops'][] = function () use ($userId, $profileId, $companyId) {
            if ($companyId) {
                DB::table('company_subcategory_company')->where('company_id', $companyId)->delete();
                DB::table('company')->where('id', $companyId)->where('users_id', $userId)->delete();
            }
            if ($profileId) {
                DB::table('profiles')->where('id', $profileId)->where('users_id', $userId)->delete();
            }
            DB::table('model_has_roles')->where('model_id', $userId)->where('model_type', User::class)->delete();
            DB::table('users')->where('id', $userId)->delete();
        };

        $this->planQrCleanup($plan, null, $after['user']['qrcode'] ?? null);
        $this->planMailchimpArchive($plan, $entry, $entry['email']);

        return $plan;
    }

    private function planExisting(array $entry): array
    {
        $plan = $this->emptyPlan($entry);
        $userId = (int) $entry['user_id'];
        $before = $entry['before'];
        $after = $entry['after'];

        $current = TampungSnapshot::user($userId);
        if (!$current) {
            $plan['skips'][] = 'User #' . $userId . ' no longer exists.';

            return $plan;
        }

        // 1. Membership (status, member ID, verified_at, QR)
        $userReverted = false;
        if ($current['status_member'] !== $after['user']['status_member'] || $current['uname'] !== $after['user']['uname']) {
            $plan['skips'][] = 'Membership kept: status / member ID changed after the import (now '
                . ($current['status_member'] ?: 'non-member') . ', ' . ($current['uname'] ?: '-') . ').';
        } else {
            $fields = $this->restorableFields($before['user'], $after['user'], $current, TampungSnapshot::USER_FIELDS, 'user', $plan);
            if ($fields) {
                $userReverted = array_key_exists('status_member', $fields);
                $plan['actions'][] = 'Restore user #' . $userId . ' ' . $this->describe($fields)
                    . ($userReverted ? ' (back to ' . ($fields['status_member'] ?: 'non-member') . ')' : '');
                $plan['ops'][] = function () use ($userId, $fields) {
                    // Eloquent save so User::booted() re-syncs the job tier for the restored status.
                    $user = User::findOrFail($userId);
                    foreach ($fields as $field => $value) {
                        $user->{$field} = $value;
                    }
                    $user->save();
                };
                $this->planQrCleanup($plan, $before['user']['qrcode'] ?? null, $after['user']['qrcode'] ?? null);
            }
        }

        // 2. Profile
        $profileHandled = $this->planProfile($plan, $userId, $before['profile'], $after['profile']);

        // 3. Company + subcategories
        $this->planCompany($plan, $userId, $before, $after, $profileHandled);

        if ($userReverted) {
            $this->planMailchimpArchive($plan, $entry, (string) User::where('id', $userId)->value('email'));
        }

        return $plan;
    }

    /** @return bool whether the profile's company link will be back to its pre-import value */
    private function planProfile(array &$plan, int $userId, ?array $before, ?array $after): bool
    {
        if (!$after) {
            return true;
        }

        $current = TampungSnapshot::profileById((int) $after['id']);
        if (!$current) {
            return true;
        }

        if ($before === null) {
            if ($current['updated_at'] !== $after['updated_at']) {
                $plan['skips'][] = 'Profile #' . $after['id'] . ' kept: edited after the import.';

                return false;
            }
            $plan['actions'][] = 'Delete profile #' . $after['id'] . ' (created by the import)';
            $plan['ops'][] = function () use ($after, $userId) {
                DB::table('profiles')->where('id', $after['id'])->where('users_id', $userId)->delete();
            };

            return true;
        }

        $fields = $this->restorableFields($before, $after, $current, TampungSnapshot::PROFILE_FIELDS, 'profile', $plan);
        if ($fields) {
            $plan['actions'][] = 'Restore profile ' . $this->describe($fields);
            $plan['ops'][] = function () use ($after, $fields) {
                DB::table('profiles')->where('id', $after['id'])->update($fields);
            };
        }

        $linkChanged = ($before['company_id'] ?? null) !== ($after['company_id'] ?? null);

        return !$linkChanged || array_key_exists('company_id', $fields);
    }

    private function planCompany(array &$plan, int $userId, array $before, array $after, bool $profileHandled): void
    {
        $afterCompany = $after['company'];
        if (!$afterCompany) {
            return;
        }

        $companyId = (int) $afterCompany['id'];
        $current = TampungSnapshot::company($companyId);
        if (!$current) {
            return;
        }

        $createdByImport = !$before['company'] || (int) $before['company']['id'] !== $companyId;

        if ($createdByImport) {
            $reasons = [];
            if ($current['updated_at'] !== $afterCompany['updated_at']) {
                $reasons[] = 'edited after the import';
            }
            if ($this->companyUsedByOthers($companyId, $userId)) {
                $reasons[] = 'linked to another member';
            }
            if (!$profileHandled) {
                $reasons[] = 'the profile still points to it';
            }
            if ($reasons) {
                $plan['skips'][] = 'Company #' . $companyId . ' kept: ' . implode('; ', $reasons) . '.';

                return;
            }

            $plan['actions'][] = 'Delete company #' . $companyId . ' (created by the import)';
            $plan['ops'][] = function () use ($companyId, $userId) {
                DB::table('company_subcategory_company')->where('company_id', $companyId)->delete();
                DB::table('company')->where('id', $companyId)->where('users_id', $userId)->delete();
            };

            return;
        }

        $fields = $this->restorableFields($before['company'], $afterCompany, $current, TampungSnapshot::COMPANY_FIELDS, 'company', $plan);
        if ($fields) {
            $plan['actions'][] = 'Restore company #' . $companyId . ' ' . $this->describe($fields);
            $plan['ops'][] = function () use ($companyId, $fields) {
                DB::table('company')->where('id', $companyId)->update($fields);
            };
        }

        $pivotBefore = $before['pivot'] ?? [];
        $pivotAfter = $after['pivot'] ?? [];
        if ($pivotBefore !== $pivotAfter) {
            if (TampungSnapshot::pivot($companyId) !== $pivotAfter) {
                $plan['skips'][] = 'Company #' . $companyId . ' subcategories kept: changed after the import.';
            } else {
                $plan['actions'][] = 'Restore company #' . $companyId . ' subcategories';
                $plan['ops'][] = function () use ($companyId, $pivotBefore) {
                    DB::table('company_subcategory_company')->where('company_id', $companyId)->delete();
                    $now = now();
                    $rows = array_map(function ($id) use ($companyId, $now) {
                        return ['company_id' => $companyId, 'company_subcategory_id' => $id, 'created_at' => $now, 'updated_at' => $now];
                    }, $pivotBefore);
                    if ($rows) {
                        DB::table('company_subcategory_company')->insert($rows);
                    }
                };
            }
        }
    }

    /**
     * Fields the import changed that still hold the imported value → [field => old value].
     * Fields edited since are reported as skipped.
     */
    private function restorableFields(?array $before, array $after, array $current, array $fields, string $label, array &$plan): array
    {
        $restore = [];
        $edited = [];

        foreach (TampungSnapshot::diff($before, $after, $fields) as $field => [$old, $new]) {
            if (($current[$field] ?? null) === $new) {
                $restore[$field] = $old;
            } else {
                $edited[] = $field;
            }
        }

        if ($edited) {
            $plan['skips'][] = ucfirst($label) . ' field(s) kept because they were edited after the import: ' . implode(', ', $edited) . '.';
        }

        return $restore;
    }

    private function companyUsedByOthers(int $companyId, int $userId): bool
    {
        return DB::table('profiles')->where('company_id', $companyId)->where('users_id', '!=', $userId)->exists()
            || DB::table('company')->where('id', $companyId)->where('users_id', '!=', $userId)->exists();
    }

    private function planQrCleanup(array &$plan, ?string $beforePath, ?string $afterPath): void
    {
        if (!$afterPath || $afterPath === $beforePath || strpos($afterPath, '/storage/uploads/qr-code/') !== 0) {
            return;
        }

        $plan['after'][] = function () use ($afterPath) {
            Storage::disk('local')->delete('public/uploads/qr-code/' . basename($afterPath));
        };
    }

    private function planMailchimpArchive(array &$plan, array $entry, string $email): void
    {
        $email = strtolower(trim($email));
        if (empty($entry['mailchimp_synced']) || $entry['mailchimp_previous'] !== null || $email === '') {
            return;
        }

        $plan['actions'][] = 'Remove ' . $email . ' from Mailchimp (added by the import)';
        $userId = $entry['user_id'];
        $plan['after'][] = function () use ($email, $userId) {
            $this->verification->archiveEmailFromMailchimp($email, $userId);
        };
    }

    private function describe(array $fields): string
    {
        return '(' . implode(', ', array_keys($fields)) . ')';
    }

    private function emptyPlan(array $entry): array
    {
        return ['entry' => $entry, 'actions' => [], 'skips' => [], 'ops' => [], 'after' => []];
    }
}
