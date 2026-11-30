<?php

namespace App\Services\MemberImport;

use App\Models\Company\CompanyModel;
use App\Models\Profiles\ProfileModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: decides what the import would do with each row, by matching
 * email + phone against existing users and the company name against
 * already-verified companies.
 */
class TampungRowClassifier
{
    const NEW            = 'NEW';
    const ACTIVATE       = 'ACTIVATE';
    const ALREADY_ACTIVE = 'ALREADY_ACTIVE';
    const PHONE_MATCH    = 'PHONE_MATCH';
    const REVIEW         = 'REVIEW';
    const CONFLICT       = 'CONFLICT';
    const DUPLICATE      = 'DUPLICATE';
    const INVALID        = 'INVALID';

    /** Statuses the commit step writes to the database. */
    const PROCESSED = [self::NEW, self::ACTIVATE];

    /** Members an admin deliberately turned away — never re-activated by an import. */
    const BLOCKED_MEMBER_STATUSES = ['declined', 'deactivated'];

    /** Verified-company fields copied onto a member's company row. */
    const COMPANY_TEMPLATE_FIELDS = [
        'prefix', 'company_website', 'company_category', 'company_other', 'address', 'city',
        'portal_code', 'prefix_office_number', 'office_number', 'full_office_number', 'country',
    ];

    /** @var array<string, User[]> */
    private $usersByEmail = [];

    /** @var array<string, int[]> */
    private $userIdsByPhone = [];

    /** @var array<string, CompanyModel> */
    private $verifiedCompanies = [];

    /** @var array<string, string> lowercase name => official active master category name */
    private $masterCategories = [];

    public function classify(array $rows): array
    {
        $this->loadUsersByEmail($rows);
        $this->loadUsersByPhone($rows);
        $this->loadVerifiedCompanies($rows);
        $this->loadMasterCategories();

        $seenEmails = [];
        $seenPhones = [];

        foreach ($rows as &$row) {
            $row['email_user'] = null;
            $row['company_template'] = $this->verifiedCompanies[self::companyKey($row['company_name'])] ?? null;
            // File category is used only when it is exactly an active master category.
            $row['category_master'] = $this->masterCategories[self::companyKey($row['category_company'])] ?? null;

            [$row['status'], $note] = $this->decide($row, $seenEmails, $seenPhones);
            if ($note) {
                array_unshift($row['notes'], $note);
            }

            if ($row['email_valid']) {
                $seenEmails[$row['email']] = $row['row'];
            }
            if ($row['phone']) {
                $seenPhones[$row['phone']['fullphone']] = $row['email'];
            }
        }
        unset($row);

        return $rows;
    }

    public static function companyKey(?string $name): string
    {
        return mb_strtolower(trim((string) $name));
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function decide(array &$row, array $seenEmails, array $seenPhones): array
    {
        if (!$row['email_valid']) {
            return [self::INVALID, 'Email "' . $row['raw_email'] . '" is not a valid address.'];
        }
        if ($row['name'] === '' || $row['company_name'] === '') {
            return [self::INVALID, 'Name and Company Name are required.'];
        }
        if (isset($seenEmails[$row['email']])) {
            return [self::DUPLICATE, 'Same email as row ' . $seenEmails[$row['email']] . ' in this file.'];
        }

        $fullphone = $row['phone']['fullphone'] ?? null;
        if ($fullphone && isset($seenPhones[$fullphone])) {
            return [self::CONFLICT, 'Same phone as ' . $seenPhones[$fullphone] . ' in this file.'];
        }

        $emailUsers = $this->usersByEmail[$row['email']] ?? [];
        $phoneUserIds = $fullphone ? ($this->userIdsByPhone[$fullphone] ?? []) : [];

        if (count($emailUsers) > 1) {
            return [self::CONFLICT, 'Email matches several users: #' . implode(', #', array_map(function ($u) {
                return $u->id;
            }, $emailUsers)) . '.'];
        }

        if (count($emailUsers) === 1) {
            $user = $emailUsers[0];
            $row['email_user'] = $user;

            if ($phoneUserIds && !in_array($user->id, $phoneUserIds, true)) {
                return [self::CONFLICT, 'Email belongs to user #' . $user->id . ' but the phone belongs to user #' . implode(', #', $phoneUserIds) . '.'];
            }
            if ($user->status_member === 'active') {
                return [self::ALREADY_ACTIVE, null];
            }
            if (in_array($user->status_member, self::BLOCKED_MEMBER_STATUSES, true)) {
                return [self::REVIEW, 'User #' . $user->id . ' was ' . $user->status_member . ' by an admin; not re-activated.'];
            }

            return [self::ACTIVATE, null];
        }

        if ($phoneUserIds) {
            return [self::PHONE_MATCH, 'Email not found, but the phone belongs to user #' . implode(', #', $phoneUserIds) . ' (possibly the same person with another email).'];
        }

        return [self::NEW, null];
    }

    private function loadMasterCategories(): void
    {
        $this->masterCategories = [];
        foreach (DB::table('company_categories')->where('is_active', true)->pluck('name') as $name) {
            $this->masterCategories[self::companyKey($name)] = $name;
        }
    }

    private function loadUsersByEmail(array $rows): void
    {
        $emails = array_values(array_unique(array_filter(array_column($rows, 'email'))));

        foreach (array_chunk($emails, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $users = User::query()
                ->whereRaw("LOWER(TRIM(email)) IN ($placeholders)", $chunk)
                ->orWhereRaw("LOWER(TRIM(alternative_email)) IN ($placeholders)", $chunk)
                ->get(['id', 'name', 'email', 'alternative_email', 'status_member', 'uname', 'verified_at']);

            foreach ($users as $user) {
                foreach ([$user->email, $user->alternative_email] as $address) {
                    $key = strtolower(trim((string) $address));
                    if ($key !== '' && !isset($this->usersByEmail[$key][$user->id])) {
                        $this->usersByEmail[$key][$user->id] = $user;
                    }
                }
            }
        }

        foreach ($this->usersByEmail as $key => $users) {
            $this->usersByEmail[$key] = array_values($users);
        }
    }

    private function loadUsersByPhone(array $rows): void
    {
        $variantToFull = [];
        foreach ($rows as $row) {
            if (!$row['phone']) {
                continue;
            }
            foreach (PhoneNormalizer::variants($row['phone']) as $variant) {
                $variantToFull[$variant] = $row['phone']['fullphone'];
            }
        }

        foreach (array_chunk(array_keys($variantToFull), 500) as $chunk) {
            $profiles = ProfileModel::query()
                ->join('users', 'users.id', '=', 'profiles.users_id')
                ->where(function ($q) use ($chunk) {
                    $q->whereIn('profiles.fullphone', $chunk)->orWhereIn('profiles.phone', $chunk);
                })
                ->get(['profiles.users_id', 'profiles.phone', 'profiles.fullphone', 'profiles.prefix_phone']);

            foreach ($profiles as $profile) {
                $keys = [];
                foreach ([$profile->fullphone, $profile->phone] as $stored) {
                    if (isset($variantToFull[(string) $stored])) {
                        $keys[] = $variantToFull[(string) $stored];
                    }
                }
                foreach (array_unique($keys) as $full) {
                    $id = (int) $profile->users_id;
                    if (!in_array($id, $this->userIdsByPhone[$full] ?? [], true)) {
                        $this->userIdsByPhone[$full][] = $id;
                    }
                }
            }
        }
    }

    /**
     * Same rule as Company Follow-Up's lookupVerifiedCompany(): exact name
     * (case/space-insensitive), most recently verified record wins.
     */
    private function loadVerifiedCompanies(array $rows): void
    {
        $names = array_values(array_unique(array_filter(array_map(function ($row) {
            return self::companyKey($row['company_name']);
        }, $rows))));

        foreach (array_chunk($names, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $companies = CompanyModel::query()
                ->where('is_verified', true)
                ->whereRaw("LOWER(TRIM(company_name)) IN ($placeholders)", $chunk)
                ->orderBy('verified_at', 'desc')
                ->orderBy('id', 'desc')
                ->get(array_merge(['id', 'company_name', 'verified_at'], self::COMPANY_TEMPLATE_FIELDS));

            foreach ($companies as $company) {
                $key = self::companyKey($company->company_name);
                if (!isset($this->verifiedCompanies[$key])) {
                    $this->verifiedCompanies[$key] = $company;
                }
            }
        }
    }
}
