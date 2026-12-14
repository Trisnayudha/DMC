<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DmcSponsorSurvey extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const TOTAL_STEPS = 9; // step 1 = identity, steps 2-9 = questions 1-8

    protected $table = 'dmc_sponsor_surveys';

    protected $fillable = [
        'email',
        'name',
        'company',
        'program_familiarity',
        'branding_value',
        'brand_visibility',
        'team_support',
        'renewal_interest',
        'improvement_suggestion',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }
}
