<?php

namespace App\Http\Controllers;

use App\Services\SponsorSurveyDraftService;
use Illuminate\Http\Request;

/**
 * Autosave endpoint for the sponsor survey: backs up an unfinished survey
 * to the database while the respondent is still filling it.
 */
class SponsorSurveyDraftController extends Controller
{
    public function store(Request $request, SponsorSurveyDraftService $drafts)
    {
        $token = $drafts->tokenFrom($request);
        if (!$token) {
            return response()->noContent();
        }

        $draft = $drafts->save($token, $request->validate($drafts->rules()));

        return response()->json([
            'saved' => (bool) $draft,
            'last_step' => $draft ? $draft->last_step : null,
        ]);
    }
}
