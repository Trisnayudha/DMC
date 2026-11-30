<?php

namespace App\Services\MemberImport;

use App\Models\Company\CompanyModel;
use App\Models\Profiles\ProfileModel;
use App\Models\User;
use App\Services\Membership\MemberVerificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Writes one classified row: creates or activates the member, links the
 * company (copying an identical verified company when one exists), then
 * subscribes the email to Mailchimp.
 *
 * Deliberately NOT done (unlike a manual Verify): approval email / WA,
 * Lead Follow-Up creation, and verification-time logs — these are existing
 * members being migrated, not new approvals.
 */
class TampungRowImporter
{
    /** Bucketed as 'data_tampung' by UsersController::normalizeSourceKey(). */
    const SOURCE = 'Data Tampung';

    /** @var MemberVerificationService */
    private $verification;

    /** @var array<string,string>|null email => Mailchimp status; null = Mailchimp skipped */
    private $mailchimpStatuses;

    public function __construct(MemberVerificationService $verification, ?array $mailchimpStatuses)
    {
        $this->verification = $verification;
        $this->mailchimpStatuses = $mailchimpStatuses;
    }

    /**
     * @param TampungImportJournal|null $journal where before/after snapshots are recorded for revert
     * @return array{result: string, user_id: int|null, before: array, company: string, mailchimp: string, notes: string[]}
     */
    public function import(array $row, ?TampungImportJournal $journal = null): array
    {
        $outcome = ['result' => '', 'user_id' => null, 'before' => [], 'company' => '', 'mailchimp' => '', 'notes' => []];

        try {
            if ($row['status'] === TampungRowClassifier::NEW || $row['status'] === TampungRowClassifier::ACTIVATE) {
                $existingId = $row['email_user'] ? (int) $row['email_user']->id : null;
                $before = $existingId ? $this->snapshot($existingId, null) : null;
                $companyId = null;

                DB::transaction(function () use ($row, &$outcome, &$companyId) {
                    $user = $row['status'] === TampungRowClassifier::NEW
                        ? $this->createUser($row)
                        : User::lockForUpdate()->findOrFail($row['email_user']->id);

                    $outcome['user_id'] = $user->id;
                    $outcome['before'] = [
                        'status_member' => $user->status_member,
                        'uname'         => $user->uname,
                        'verified_at'   => optional($user->verified_at)->toDateTimeString(),
                    ];

                    $company = $this->linkCompany($user, $row, $outcome);
                    $companyId = $company->id;
                    $this->fillProfile($user, $row, $company, $outcome);
                    $this->activate($user, $row);

                    $outcome['result'] = $row['status'] === TampungRowClassifier::NEW ? 'created' : 'activated';
                });

                // Recorded right after the commit (before Mailchimp) so it is never lost.
                if ($journal) {
                    $journal->appendImport([
                        'row'                => $row['row'],
                        'email'              => $row['email'],
                        'user_id'            => $outcome['user_id'],
                        'created'            => $before === null,
                        'before'             => $before,
                        'after'              => $this->snapshot((int) $outcome['user_id'], (int) $companyId),
                        'mailchimp_previous' => $this->mailchimpStatusFor((int) $outcome['user_id'], $row['email']),
                        'mailchimp_synced'   => $this->mailchimpStatuses !== null,
                    ]);
                }
            } elseif ($row['status'] === TampungRowClassifier::ALREADY_ACTIVE) {
                $outcome['user_id'] = $row['email_user']->id;
                $outcome['result'] = 'unchanged';
            } else {
                $outcome['result'] = 'skipped';

                return $outcome;
            }
        } catch (\Throwable $e) {
            Log::warning('Tampung import row ' . $row['row'] . ' failed: ' . $e->getMessage());
            $outcome['result'] = 'failed';
            $outcome['notes'][] = $e->getMessage();

            return $outcome;
        }

        $outcome['mailchimp'] = $this->subscribe($outcome['user_id'], $row['email']);

        return $outcome;
    }

    /**
     * User, profile, company and subcategory pivot as they are in the DB now.
     * Without $companyId, the company is found the same way linkCompany() does.
     */
    private function snapshot(int $userId, ?int $companyId): array
    {
        if (!$companyId) {
            $companyId = optional(CompanyModel::where('users_id', $userId)->first(['id']))->id;
        }

        return [
            'user'    => TampungSnapshot::user($userId),
            'profile' => TampungSnapshot::profile($userId),
            'company' => $companyId ? TampungSnapshot::company((int) $companyId) : null,
            'pivot'   => $companyId ? TampungSnapshot::pivot((int) $companyId) : [],
        ];
    }

    /** Mailchimp status of the user's primary email before this import (null = not in audience). */
    private function mailchimpStatusFor(int $userId, string $fallbackEmail): ?string
    {
        if ($this->mailchimpStatuses === null) {
            return null;
        }

        $primary = strtolower(trim((string) User::where('id', $userId)->value('email'))) ?: $fallbackEmail;

        return $this->mailchimpStatuses[$primary] ?? null;
    }

    private function createUser(array $row): User
    {
        $user = User::create([
            'name'          => $row['name'],
            'email'         => $row['email'],
            'password'      => null,
            'isStatus'      => 'Active',
            'status_member' => 'pending',
            'source'        => self::SOURCE,
        ]);

        try {
            $user->assignRole('guest');
        } catch (\Throwable $e) {
            Log::warning('Tampung import: assignRole failed for user ' . $user->id . ': ' . $e->getMessage());
        }

        $registeredAt = $row['registered_at'];
        if ($registeredAt) {
            DB::table('users')->where('id', $user->id)->update(['created_at' => $registeredAt]);
        }
        if (User::hasMemberRegisteredAtColumn()) {
            DB::table('users')->where('id', $user->id)->update(['member_registered_at' => $registeredAt ?: now()]);
        }

        return $user;
    }

    /**
     * New users get their own company row (company rows are per user). An
     * existing company row is only touched when it carries the same name.
     */
    private function linkCompany(User $user, array $row, array &$outcome): CompanyModel
    {
        $template = $row['company_template'];
        $company = CompanyModel::where('users_id', $user->id)->first();

        if ($company && trim((string) $company->company_name) !== ''
            && TampungRowClassifier::companyKey($company->company_name) !== TampungRowClassifier::companyKey($row['company_name'])) {
            $outcome['company'] = 'kept existing';
            $outcome['notes'][] = 'Existing company "' . $company->company_name . '" kept (file says "' . $row['company_name'] . '").';

            return $company;
        }

        if (!$company) {
            $company = new CompanyModel(['users_id' => $user->id]);
        }

        if ($template) {
            foreach (TampungRowClassifier::COMPANY_TEMPLATE_FIELDS as $field) {
                $company->{$field} = $template->{$field};
            }
            $company->company_name = $template->company_name;
            $company->is_verified = true;
            $company->verified_at = now();
            $company->save();
            $this->copySubcategories($template, $company);
            $outcome['company'] = 'verified match';

            return $company;
        }

        $company->company_name = $row['company_name'];
        $hasCategory = trim((string) $company->company_category) !== '';
        if (!$hasCategory && !empty($row['category_master'])) {
            // Exactly an active master category: preselected when the company is verified.
            $company->company_category = $row['category_master'];
        } elseif (!$hasCategory && $row['category_company'] !== '' && trim((string) $company->company_other) === '') {
            // Free-text category not in the master: kept only as a hint for whoever verifies the company.
            $company->company_other = $row['category_company'];
        }
        $company->save();
        $outcome['company'] = 'new (unverified)';

        return $company;
    }

    private function copySubcategories(CompanyModel $template, CompanyModel $company): void
    {
        $ids = DB::table('company_subcategory_company')
            ->where('company_id', $template->id)
            ->pluck('company_subcategory_id');

        if ($ids->isEmpty()) {
            return;
        }

        $now = now();
        DB::table('company_subcategory_company')->where('company_id', $company->id)->delete();
        DB::table('company_subcategory_company')->insert($ids->map(function ($id) use ($company, $now) {
            return [
                'company_id'             => $company->id,
                'company_subcategory_id' => $id,
                'created_at'             => $now,
                'updated_at'             => $now,
            ];
        })->all());
    }

    /** Fill-blank only: never overwrites what an existing profile already has. */
    private function fillProfile(User $user, array $row, CompanyModel $company, array &$outcome): void
    {
        $profile = ProfileModel::firstOrNew(['users_id' => $user->id]);

        $phone = $row['phone'];
        if ($phone && trim((string) $profile->fullphone) === '' && trim((string) $profile->phone) === '') {
            $profile->prefix_phone = $phone['prefix'];
            $profile->phone = $phone['phone'];
            $profile->fullphone = $phone['fullphone'];
        } elseif ($phone && $profile->exists && $profile->fullphone !== $phone['fullphone']) {
            $outcome['notes'][] = 'Existing phone kept.';
        }

        if ($row['job_title'] !== '' && trim((string) $profile->job_title) === '') {
            $profile->job_title = $row['job_title'];
        }
        if (!$profile->company_id) {
            $profile->company_id = $company->id;
        }
        if (trim((string) $profile->newsletter) === '') {
            $profile->newsletter = 'agree';
        }

        $profile->save();
    }

    /**
     * Same activation as a manual Verify (status, member ID, QR). verified_at
     * is the original registration date so monthly stats are not skewed.
     */
    private function activate(User $user, array $row): void
    {
        $verifiedAt = $row['registered_at'] instanceof Carbon ? $row['registered_at'] : now();

        $user->verified_at = $verifiedAt;
        $this->verification->activate($user, $verifiedAt);
    }

    private function subscribe(?int $userId, string $email): string
    {
        if ($this->mailchimpStatuses === null || !$userId) {
            return 'not synced';
        }

        $user = User::find($userId);
        if (!$user) {
            return 'failed';
        }

        // The file email may have matched the user's alternative email; Mailchimp uses the primary one.
        $primary = strtolower(trim((string) $user->email)) ?: $email;
        $current = $this->mailchimpStatuses[$primary] ?? null;
        if ($current === 'subscribed') {
            return 'already subscribed';
        }
        if (in_array($current, ['unsubscribed', 'cleaned'], true)) {
            // Re-subscribing someone who opted out is not allowed (consent).
            return 'skipped (' . $current . ' in Mailchimp)';
        }

        return $this->verification->syncToMailchimp($user) ? 'subscribed' : 'failed';
    }
}
