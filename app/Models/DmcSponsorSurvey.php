<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DmcSponsorSurvey extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const TOTAL_STEPS = 9; // step 1 = identity, steps 2-9 = questions 1-8

    /**
     * Single-choice questions stored in the table: column => [number, label, options].
     * Rows from the 2025 form may hold older option labels; reports keep them as-is.
     */
    public const CHOICE_QUESTIONS = [
        'program_familiarity' => [1, "Familiarity with DMC's programs and initiatives", ['Very Familiar', 'Somewhat Familiar', 'Not Very Familiar', 'Not Familiar at All']],
        'branding_value' => [2, 'Overall value of the sponsorship', ['Excellent', 'Good', 'Average', 'Poor']],
        'brand_visibility' => [3, 'Satisfaction with brand visibility & promotion', ['Very Satisfied', 'Satisfied', 'Dissatisfied', 'Very Dissatisfied']],
        'team_support' => [5, 'Satisfaction with DMC team communication & support', ['Very Satisfied', 'Satisfied', 'Dissatisfied', 'Very Dissatisfied']],
        'renewal_interest' => [6, 'Interest in renewing next year', ['Yes, Definitely', 'Likely', 'Unsure', 'Unlikely', 'No']],
    ];

    /**
     * Q4 (multi-select): which sponsorship benefits the company used.
     */
    public const BENEFIT_OPTIONS = [
        'Article, Event Promotion, Press Release, or Company Announcement Published in DMC Email Newsletter',
        'Job Vacancy Posting Published in DMC Email Newsletter',
        'Complimentary Tickets for DMC Main Events',
        'Goodie Bag Insertion / Gift or Souvenir Distribution for DMC Main Events & Event Partnerships',
        'Digital Brochure or Product Catalogue Display for DMC Main Events & Event Partnerships',
        'Company Standing Banner for DMC Main Events & Event Partnerships',
    ];

    protected $table = 'dmc_sponsor_surveys';

    protected $fillable = [
        'email',
        'name',
        'company',
        'program_familiarity',
        'branding_value',
        'brand_visibility',
        'benefits_used',
        'team_support',
        'renewal_interest',
        'renewal_reason',
        'improvement_suggestion',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'benefits_used' => 'array',
    ];

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * Rows without a status (before the draft migration) are all real submissions.
     */
    public function isCompleted(): bool
    {
        return $this->status !== self::STATUS_IN_PROGRESS;
    }
}
