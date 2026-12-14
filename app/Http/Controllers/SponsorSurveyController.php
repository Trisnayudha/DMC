<?php

namespace App\Http\Controllers;

use App\Services\SponsorSurveyDraftService;
use Illuminate\Http\Request;

class SponsorSurveyController extends Controller
{
    /**
     * Sponsor survey form. Restores the respondent's autosaved draft (via cookie)
     * unless we are showing the thank-you message or re-rendering validation errors.
     */
    public function show(Request $request, SponsorSurveyDraftService $drafts)
    {
        $token = $drafts->resolveToken($request);
        $draft = session('ok') || $request->session()->hasOldInput() ? null : $drafts->find($token);

        return view('survey.sponsor', [
            'draftState' => $draft ? $drafts->toFormState($draft) : null,
        ]);
    }

    public function store(Request $request, SponsorSurveyDraftService $drafts)
    {
        $validated = $request->validate([
            // === Basic Identity ===
            'email'    => 'required|email',
            'name'     => 'required|string|max:255',
            'company'  => 'required|string|max:255',

            // === Feedback Questions ===
            'program_familiarity'    => 'required|string',
            'branding_value'         => 'required|string',
            'brand_visibility'       => 'required|string',
            'team_support'           => 'required|string',
            'renewal_interest'       => 'required|string',
            'improvement_suggestion' => 'required|string',
        ]);

        // Completes the respondent's autosaved draft row, or creates a new one
        $drafts->complete($drafts->tokenFrom($request), $validated);
        $drafts->forgetToken();

        return back()->with('ok', true);
    }
}
