<?php

namespace App\Services\MemberImport;

use Illuminate\Support\Facades\DB;

/**
 * Raw DB snapshots (no model casts) of the rows the data tampung import
 * touches, so before/after values can be compared exactly at revert time.
 */
class TampungSnapshot
{
    const USER_FIELDS = ['status_member', 'uname', 'verified_at', 'qrcode', 'updated_at'];

    const PROFILE_FIELDS = ['prefix_phone', 'phone', 'fullphone', 'job_title', 'company_id', 'newsletter', 'updated_at'];

    const COMPANY_FIELDS = [
        'company_name', 'prefix', 'company_website', 'company_category', 'company_other', 'address', 'city',
        'portal_code', 'prefix_office_number', 'office_number', 'full_office_number', 'country',
        'is_verified', 'verified_at', 'updated_at',
    ];

    /** Fields never restored field-by-field (bookkeeping only). */
    const NOT_RESTORED = ['updated_at'];

    /** Tables the import itself writes for a user; references elsewhere mean the user is in use. */
    const OWN_TABLES = ['users', 'profiles', 'company', 'model_has_roles', 'model_has_permissions', 'company_subcategory_company'];

    public static function user(int $id): ?array
    {
        $row = DB::table('users')->where('id', $id)
            ->select(array_merge(['id'], self::USER_FIELDS))
            ->selectRaw('password IS NOT NULL AND password <> \'\' AS has_password')
            ->first();

        return $row ? self::normalize((array) $row) : null;
    }

    public static function profile(int $userId): ?array
    {
        $row = DB::table('profiles')->where('users_id', $userId)
            ->orderBy('id')
            ->first(array_merge(['id'], self::PROFILE_FIELDS));

        return $row ? self::normalize((array) $row) : null;
    }

    public static function profileById(int $id): ?array
    {
        $row = DB::table('profiles')->where('id', $id)->first(array_merge(['id', 'users_id'], self::PROFILE_FIELDS));

        return $row ? self::normalize((array) $row) : null;
    }

    public static function company(int $id): ?array
    {
        $row = DB::table('company')->where('id', $id)->first(array_merge(['id', 'users_id'], self::COMPANY_FIELDS));

        return $row ? self::normalize((array) $row) : null;
    }

    public static function pivot(int $companyId): array
    {
        $ids = DB::table('company_subcategory_company')
            ->where('company_id', $companyId)
            ->pluck('company_subcategory_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
        sort($ids);

        return $ids;
    }

    /**
     * Fields whose value differs between two snapshots: [field => [before, after]].
     */
    public static function diff(?array $before, ?array $after, array $fields): array
    {
        $changes = [];
        foreach ($fields as $field) {
            if (in_array($field, self::NOT_RESTORED, true)) {
                continue;
            }
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($old !== $new) {
                $changes[$field] = [$old, $new];
            }
        }

        return $changes;
    }

    /**
     * For each given user id, the tables (outside the import's own tables)
     * that still reference it. Checked in bulk: one query per table.
     *
     * @param int[] $userIds
     * @return array<int, string[]> user id => table names
     */
    public static function externalReferences(array $userIds): array
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        if (!$userIds) {
            return [];
        }

        $columns = DB::table('information_schema.COLUMNS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->whereIn('COLUMN_NAME', ['users_id', 'user_id'])
            ->whereNotIn('TABLE_NAME', self::OWN_TABLES)
            ->get(['TABLE_NAME as t', 'COLUMN_NAME as c']);

        $refs = [];
        foreach ($columns as $column) {
            foreach (array_chunk($userIds, 500) as $chunk) {
                $found = DB::table($column->t)->whereIn($column->c, $chunk)->distinct()->pluck($column->c);
                foreach ($found as $id) {
                    $refs[(int) $id][] = $column->t;
                }
            }
        }

        foreach (['personal_access_tokens' => 'tokenable', 'activity_log' => 'subject'] as $table => $morph) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
                continue;
            }
            foreach (array_chunk($userIds, 500) as $chunk) {
                $found = DB::table($table)
                    ->where($morph . '_type', 'like', '%User')
                    ->whereIn($morph . '_id', $chunk)
                    ->distinct()
                    ->pluck($morph . '_id');
                foreach ($found as $id) {
                    $refs[(int) $id][] = $table;
                }
            }
        }

        return array_map(function ($tables) {
            return array_values(array_unique($tables));
        }, $refs);
    }

    private static function normalize(array $row): array
    {
        foreach ($row as $key => $value) {
            if ($value !== null && !is_string($value)) {
                $row[$key] = (string) $value;
            }
        }
        if (array_key_exists('has_password', $row)) {
            $row['has_password'] = (bool) (int) $row['has_password'];
        }

        return $row;
    }
}
