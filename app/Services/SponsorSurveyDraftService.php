<?php

namespace App\Services;

use App\Models\DmcSponsorSurvey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

/**
 * Anonymous autosave for the sponsor survey.
 *
 * Each respondent gets a random token in a cookie (no login). While they fill
 * the form, changes are saved to one dmc_sponsor_surveys row (status
 * in_progress) keyed by that token, so a half-filled survey is backed up in the
 * database. Submitting turns that same row into status completed.
 *
 * Q4 (benefits_used) and Q7 (renewal_reason) need the 2026_12_22 migration;
 * until it runs they are left out (kept in localStorage only) so saving and
 * submitting keep working.
 */
class SponsorSurveyDraftService
{
    public const COOKIE = 'dmc_sponsor_survey_draft';
    private const COOKIE_MINUTES = 60 * 24 * 60; // 60 days

    private const SHORT_TEXT = ['email', 'name', 'company', 'program_familiarity', 'branding_value', 'brand_visibility', 'team_support', 'renewal_interest'];
    private const LONG_TEXT = ['improvement_suggestion', 'renewal_reason'];
    private const NEW_COLUMNS = ['benefits_used', 'renewal_reason'];

    private static $enabled = null;
    private static $newColumns = null;

    /**
     * Autosave needs the columns from the 2026_12_14 migration. Until it runs,
     * drafts are skipped and submit works exactly as before.
     */
    public function enabled(): bool
    {
        if (self::$enabled === null) {
            self::$enabled = Schema::hasColumn('dmc_sponsor_surveys', 'draft_token');
        }

        return self::$enabled;
    }

    /**
     * Q4/Q7 columns exist (2026_12_22 migration has run).
     */
    public function storesNewAnswers(): bool
    {
        if (self::$newColumns === null) {
            self::$newColumns = Schema::hasColumns('dmc_sponsor_surveys', self::NEW_COLUMNS);
        }

        return self::$newColumns;
    }

    /**
     * Drop answers whose column does not exist yet.
     */
    public function storable(array $data): array
    {
        return $this->storesNewAnswers() ? $data : array_diff_key($data, array_flip(self::NEW_COLUMNS));
    }

    public function resolveToken(Request $request): string
    {
        $token = $this->tokenFrom($request) ?: Str::random(40);
        Cookie::queue(self::COOKIE, $token, self::COOKIE_MINUTES);

        return $token;
    }

    public function tokenFrom(Request $request): ?string
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) && preg_match('/^[A-Za-z0-9]{40}$/', $token) ? $token : null;
    }

    public function forgetToken(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    public function find(?string $token): ?DmcSponsorSurvey
    {
        if (!$token || !$this->enabled()) {
            return null;
        }

        return DmcSponsorSurvey::inProgress()->where('draft_token', $token)->first();
    }

    /**
     * Lenient rules: nothing is required, values are only length-checked.
     */
    public function rules(): array
    {
        $rules = ['last_step' => 'nullable|integer|min:1|max:' . DmcSponsorSurvey::TOTAL_STEPS];

        foreach (self::SHORT_TEXT as $field) {
            $rules[$field] = 'nullable|string|max:255';
        }
        foreach (self::LONG_TEXT as $field) {
            $rules[$field] = 'nullable|string|max:5000';
        }
        $rules['benefits_used'] = 'nullable|array';
        $rules['benefits_used.*'] = ['string', Rule::in(DmcSponsorSurvey::BENEFIT_OPTIONS)];

        return $rules;
    }

    /**
     * Create or update the respondent's in-progress row.
     * Returns null when there is nothing worth saving yet (empty form), or the
     * token already belongs to a submitted survey.
     */
    public function save(string $token, array $input): ?DmcSponsorSurvey
    {
        if (!$this->enabled()) {
            return null;
        }

        $data = $this->normalize($input);
        $draft = $this->find($token);

        if (!$draft) {
            // Don't create empty rows for people who only opened the page
            if (!$this->hasAnswers($data) || DmcSponsorSurvey::where('draft_token', $token)->exists()) {
                return null;
            }
            $draft = new DmcSponsorSurvey();
            $draft->draft_token = $token;
            $draft->status = DmcSponsorSurvey::STATUS_IN_PROGRESS;
        }

        $draft->fill($this->storable($data));
        $draft->last_step = max((int) $draft->last_step, (int) ($input['last_step'] ?? 1));
        $draft->save();

        return $draft;
    }

    /**
     * Turn the respondent's draft (if any) into the submitted survey.
     */
    public function complete(?string $token, array $data): DmcSponsorSurvey
    {
        $data = $this->storable($data);

        if (!$this->enabled()) {
            return DmcSponsorSurvey::create($data);
        }

        $survey = $this->find($token) ?: new DmcSponsorSurvey();

        $survey->fill($data);
        $survey->status = DmcSponsorSurvey::STATUS_COMPLETED;
        $survey->last_step = DmcSponsorSurvey::TOTAL_STEPS;
        $survey->completed_at = now();
        $survey->save();

        return $survey;
    }

    /**
     * Field values in the shape the page uses to restore the form.
     */
    public function toFormState(DmcSponsorSurvey $draft): array
    {
        $fields = [];
        foreach (array_merge(self::SHORT_TEXT, self::LONG_TEXT) as $field) {
            $fields[$field] = (string) $draft->{$field};
        }
        $fields['benefits_used'] = array_values((array) $draft->benefits_used);

        return ['fields' => $fields, 'last_step' => (int) $draft->last_step ?: 1];
    }

    /**
     * The original answer columns are NOT NULL, so an unanswered field is stored
     * as ''. Q4 is a list of selected options (empty list = nothing selected).
     */
    private function normalize(array $input): array
    {
        $data = [];
        foreach (array_merge(self::SHORT_TEXT, self::LONG_TEXT) as $field) {
            $data[$field] = trim((string) ($input[$field] ?? ''));
        }
        $data['benefits_used'] = array_values(array_filter((array) ($input['benefits_used'] ?? []), 'strlen'));

        return $data;
    }

    private function hasAnswers(array $data): bool
    {
        foreach ($data as $value) {
            if (is_array($value) ? count($value) : strlen($value)) {
                return true;
            }
        }

        return false;
    }
}
