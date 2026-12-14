@php
    $title = 'Djakarta Mining Club Sponsor Survey';
@endphp
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>

    <!-- Bootstrap 4 -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>
        /* =====================================================
           DMC THEME TOKENS
        ===================================================== */
        :root {
            --color-primary-default: 241 1 16;
            /* rgb(241,1,16) */
            --color-primary-600: 197 50 39;
            /* #c53227 */
            --color-primary-500: 227 77 50;
            /* #e34d32 */
            --color-primary-400: 240 110 87;
            /* #f06e57 */
        }

        body {
            background: #f5f7fb;
        }

        /* =====================================================
           HEADER (DMC RADIAL GRADIENT)
        ===================================================== */
        .header-ribbon {
            padding: 1rem 1.5rem;
            border-radius: 20px;
            background: radial-gradient(120% 140% at 0% 0%,
                    rgb(var(--color-primary-600)) 0%,
                    rgb(var(--color-primary-500)) 45%,
                    rgb(var(--color-primary-400)) 100%);
            box-shadow: 0 12px 30px rgba(241, 1, 16, .35);
        }

        .header-ribbon img {
            height: 42px;
        }

        /* =====================================================
           CARD
        ===================================================== */
        .card-survey {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 24px rgba(22, 31, 56, .08);
            padding: 2rem;
        }

        /* =====================================================
           SURVEY BANNER
        ===================================================== */
        .survey-banner {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            margin-bottom: 2rem;
        }

        .survey-banner img {
            width: 100%;
            height: auto;
            display: block;
        }

        .survey-banner::after {
            content: '';
            position: absolute;
            inset: 0;
            /* background: linear-gradient(to bottom,
                    rgba(0, 0, 0, .15),
                    rgba(0, 0, 0, .35)); */
        }

        /* =====================================================
           TYPO & FORM
        ===================================================== */
        .section-title {
            font-weight: 700;
            margin-top: 2.5rem;
            margin-bottom: 1rem;
        }

        .form-title {
            font-weight: 600;
        }

        .required {
            color: rgb(var(--color-primary-default));
        }

        .form-control:focus {
            border-color: rgb(var(--color-primary-default));
            box-shadow: 0 0 0 .2rem rgba(241, 1, 16, .25);
        }

        .alert-success-dmc {
            background: linear-gradient(135deg,
                    rgba(40, 167, 69, .08),
                    rgba(40, 167, 69, .02));
            border: 1px solid rgba(40, 167, 69, .35);
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            color: #155724;
        }

        .alert-success-dmc strong {
            font-weight: 700;
        }


        .alert-error-dmc {
            background: #fff5f5;
            border: 1px solid #f1b0b7;
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        /* =====================================================
           STEP WIZARD
        ===================================================== */
        .step-progress .progress {
            height: 8px;
            border-radius: 8px;
            background: #eef0f5;
        }

        .step-progress .progress-bar {
            background: rgb(var(--color-primary-default));
            transition: width .3s ease;
        }

        .survey-step {
            min-height: 220px;
        }

        .option-card {
            display: flex;
            align-items: flex-start;
            border: 1px solid #e6e9f0;
            border-radius: 12px;
            padding: .75rem 1rem;
            margin-bottom: .5rem;
            cursor: pointer;
            font-weight: 400;
            transition: border-color .15s, background .15s;
        }

        .option-card:hover {
            border-color: rgba(241, 1, 16, .4);
        }

        .option-card input {
            margin: .3rem .75rem 0 0;
            accent-color: rgb(var(--color-primary-default));
            flex-shrink: 0;
        }

        .option-card.checked {
            border-color: rgb(var(--color-primary-default));
            background: rgba(241, 1, 16, .05);
        }

        /* =====================================================
           BUTTON
        ===================================================== */
        .btn-primary {
            background: rgb(var(--color-primary-default));
            border-color: rgb(var(--color-primary-default));
            border-radius: 12px;
            font-weight: 700;
            padding: .8rem 1.4rem;
        }

        .btn-nav {
            min-width: 120px;
            border-radius: 12px;
            font-weight: 700;
            padding: .8rem 1.4rem;
        }
    </style>
</head>

<body>
    <div class="container py-4">

        {{-- HEADER --}}
        <div class="header-ribbon mb-4 d-flex align-items-center">
            <img src="https://www.djakarta-miningclub.com/_next/image?url=%2F_next%2Fstatic%2Fmedia%2FLogo-DMC.8bf844a3.png&w=640&q=75"
                alt="Djakarta Mining Club">
        </div>

        <div class="card-survey">

            {{-- BANNER --}}
            <div class="survey-banner">
                <img src="{{ asset('image/survey/banner-sponsor-survey-2026.png') }}"
                    alt="DMC Sponsorship Feedback Survey">
            </div>
            {{-- =======================
             === ADD: SUCCESS ===
        ======================== --}}
            @if (session('ok'))
                <div class="alert-success-dmc">
                    <strong>Thank you for your time and insights!</strong>
                    Your feedback helps us enhance our programs and ensure a more valuable partnership in the future.
                </div>
            @endif

            {{-- =======================
             === ADD: ERROR ===
        ======================== --}}
            @if ($errors->any())
                <div class="alert-error-dmc">
                    <strong>Please check the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $questions = [
                    [
                        'name' => 'program_familiarity',
                        'type' => 'radio',
                        'label' => "How familiar are you with DMC's programs and initiatives, including events, event partnerships, Commodity Maps, Scholarship, and Outstanding Contribution Awards?",
                        'options' => ['Very Familiar', 'Somewhat Familiar', 'Not Very Familiar', 'Not Familiar at All'],
                    ],
                    [
                        'name' => 'branding_value',
                        'type' => 'radio',
                        'label' => 'How would you rate the overall value of your sponsorship with DMC?',
                        'options' => ['Excellent', 'Good', 'Average', 'Poor'],
                    ],
                    [
                        'name' => 'brand_visibility',
                        'type' => 'radio',
                        'label' => 'How satisfied are you with the brand visibility and promotional opportunities provided through your sponsorship?',
                        'options' => ['Very Satisfied', 'Satisfied', 'Dissatisfied', 'Very Dissatisfied'],
                    ],
                    [
                        // PREVIEW: not stored yet, no DB column
                        'name' => 'benefits_used',
                        'type' => 'checkbox',
                        'label' => 'Which of the following sponsorship benefits has your company utilized?',
                        'hint' => 'Select all that apply.',
                        'options' => [
                            'Article, Event Promotion, Press Release, or Company Announcement Published in DMC Email Newsletter',
                            'Job Vacancy Posting Published in DMC Email Newsletter',
                            'Complimentary Tickets for DMC Main Events',
                            'Goodie Bag Insertion / Gift or Souvenir Distribution for DMC Main Events & Event Partnerships',
                            'Digital Brochure or Product Catalogue Display for DMC Main Events & Event Partnerships',
                            'Company Standing Banner for DMC Main Events & Event Partnerships',
                        ],
                    ],
                    [
                        'name' => 'team_support',
                        'type' => 'radio',
                        'label' => 'How satisfied are you with the communication, responsiveness, and support provided by the DMC team?',
                        'options' => ['Very Satisfied', 'Satisfied', 'Dissatisfied', 'Very Dissatisfied'],
                    ],
                    [
                        'name' => 'renewal_interest',
                        'type' => 'radio',
                        'label' => 'Are you interested in renewing your sponsorship with DMC for the next year?',
                        'options' => ['Yes, Definitely', 'Likely', 'Unsure', 'Unlikely', 'No'],
                    ],
                    [
                        // PREVIEW: not stored yet, no DB column
                        'name' => 'renewal_reason',
                        'type' => 'textarea',
                        'label' => 'What are the main reasons influencing your decision to renew or not renew your sponsorship?',
                    ],
                    [
                        'name' => 'improvement_suggestion',
                        'type' => 'textarea',
                        'label' => "Do you have any suggestions for improving DMC's sponsorship benefits, programs, or overall sponsorship experience?",
                    ],
                ];
                $totalSteps = count($questions) + 1;
            @endphp

            @unless (session('ok'))
            <form method="POST" action="{{ route('survey.dmc.store') }}" id="surveyForm" novalidate>
                @csrf

                {{-- PROGRESS --}}
                <div class="step-progress mb-4">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Step <span id="stepCurrent">1</span> of {{ $totalSteps }}</span>
                        <span><span id="saveStatus" class="mr-2"></span><span id="stepPercent">0%</span></span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" id="stepBar" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>

                {{-- STEP 1: intro + identity --}}
                <div class="survey-step" data-fields="email,name,company">
                    <p>Dear Sponsor,</p>
                    <p>
                        Thank you for being a valued partner of Djakarta Mining Club. We truly appreciate your
                        continued support and partnership. Your feedback is important to us and will help us enhance
                        our programs, sponsorship benefits, and overall experience.
                    </p>
                    <p>
                        We would appreciate a few minutes of your time to share your thoughts through this short
                        survey.
                    </p>

                    <div class="form-group mt-4">
                        <label class="form-title" for="email">Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-title" for="name">Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-title" for="company">Company <span class="required">*</span></label>
                        <input type="text" id="company" name="company" class="form-control" value="{{ old('company') }}" required>
                    </div>
                </div>

                {{-- STEPS 2..N: one question per step --}}
                @foreach ($questions as $q)
                    @php
                        $qNo = $loop->iteration;
                        $isRequired = $q['type'] !== 'checkbox';
                    @endphp
                    <div class="survey-step" data-fields="{{ $q['name'] }}">
                        <label class="form-title d-block mb-3">
                            {{ $qNo }}. {{ $q['label'] }}
                            @if ($isRequired)
                                <span class="required">*</span>
                            @endif
                        </label>

                        @if (!empty($q['hint']))
                            <small class="d-block text-muted mb-2">{{ $q['hint'] }}</small>
                        @endif

                        @if ($q['type'] === 'radio')
                            @foreach ($q['options'] as $v)
                                <label class="option-card">
                                    <input type="radio" name="{{ $q['name'] }}" value="{{ $v }}"
                                        {{ old($q['name']) === $v ? 'checked' : '' }} required>
                                    <span>{{ $v }}</span>
                                </label>
                            @endforeach
                        @elseif ($q['type'] === 'checkbox')
                            @foreach ($q['options'] as $v)
                                <label class="option-card">
                                    <input type="checkbox" name="{{ $q['name'] }}[]" value="{{ $v }}"
                                        {{ in_array($v, (array) old($q['name'], []), true) ? 'checked' : '' }}>
                                    <span>{{ $v }}</span>
                                </label>
                            @endforeach
                        @else
                            <textarea name="{{ $q['name'] }}" rows="5" class="form-control" required>{{ old($q['name']) }}</textarea>
                        @endif

                        <div class="step-error text-danger small mt-2 d-none">Please answer this question to continue.</div>
                    </div>
                @endforeach

                {{-- NAV --}}
                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-outline-secondary btn-nav" id="btnBack">Back</button>
                    <button type="button" class="btn btn-primary btn-nav ml-auto" id="btnNext">Next</button>
                    <button type="submit" class="btn btn-primary btn-nav ml-auto d-none" id="btnSubmit">Submit</button>
                </div>
            </form>
            @endunless
        </div>
    </div>

    <script>
        (function() {
            const LOCAL_KEY = 'dmc_sponsor_survey_draft';
            const form = document.getElementById('surveyForm');

            // Thank-you page: the survey is done, drop the browser copy
            if (!form) {
                try { localStorage.removeItem(LOCAL_KEY); } catch (e) {}
                return;
            }

            const steps = Array.from(form.querySelectorAll('.survey-step'));
            const btnBack = document.getElementById('btnBack');
            const btnNext = document.getElementById('btnNext');
            const btnSubmit = document.getElementById('btnSubmit');
            const bar = document.getElementById('stepBar');
            const saveStatus = document.getElementById('saveStatus');
            let current = 0;
            let furthest = 0;

            function syncOptionCards() {
                form.querySelectorAll('.option-card').forEach(function(card) {
                    card.classList.toggle('checked', card.querySelector('input').checked);
                });
            }

            function show(index) {
                current = index;
                if (index > furthest) {
                    furthest = index;
                    queueSave(true);
                }
                steps.forEach(function(step, i) {
                    step.classList.toggle('d-none', i !== index);
                });
                const last = index === steps.length - 1;
                btnBack.classList.toggle('invisible', index === 0);
                btnNext.classList.toggle('d-none', last);
                btnSubmit.classList.toggle('d-none', !last);

                const percent = Math.round((index / (steps.length - 1)) * 100);
                bar.style.width = percent + '%';
                document.getElementById('stepPercent').textContent = percent + '%';
                document.getElementById('stepCurrent').textContent = index + 1;
            }

            function validateStep(index) {
                const step = steps[index];
                const error = step.querySelector('.step-error');
                const fields = Array.from(step.querySelectorAll('input, textarea'));
                const invalid = fields.find(function(el) { return !el.checkValidity(); });

                if (!invalid) {
                    if (error) error.classList.add('d-none');
                    return true;
                }
                if (error) {
                    error.classList.remove('d-none');
                } else {
                    invalid.reportValidity();
                }
                if (invalid.type !== 'radio') invalid.focus();
                return false;
            }

            function scrollToForm() {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            btnNext.addEventListener('click', function() {
                if (!validateStep(current)) return;
                show(current + 1);
                scrollToForm();
            });

            btnBack.addEventListener('click', function() {
                show(current - 1);
                scrollToForm();
            });

            form.addEventListener('change', function(e) {
                syncOptionCards();
                const error = steps[current].querySelector('.step-error');
                if (error && steps[current].querySelector('input:checked, textarea')) {
                    validateStep(current);
                }
                // Auto-advance after choosing a single-choice answer
                if (e.target.type === 'radio' && current < steps.length - 1) {
                    setTimeout(function() { show(current + 1); }, 250);
                }
            });

            /* ---------- Autosave ----------
               Every change goes to localStorage right away (all answers, Q4/Q7 included)
               and is backed up anonymously to the database (status in_progress) via the
               cookie token, so a half-filled survey is never lost. */
            const DRAFT_URL = @json(route('survey.sponsor.draft'));
            const serverDraft = @json($draftState ?? null);
            let isSubmitting = false;
            let saveTimer = null;
            let lastSent = null;

            function collectState() {
                const fields = {};
                Array.prototype.forEach.call(form.elements, function(el) {
                    if (!el.name || el.name === '_token') return;
                    if (el.name.slice(-2) === '[]') {
                        const key = el.name.slice(0, -2);
                        fields[key] = fields[key] || [];
                        if (el.checked) fields[key].push(el.value);
                    } else if (el.type === 'radio') {
                        if (!(el.name in fields)) fields[el.name] = '';
                        if (el.checked) fields[el.name] = el.value;
                    } else {
                        fields[el.name] = el.value;
                    }
                });
                return { fields: fields, last_step: furthest + 1 };
            }

            function hasAnswers(state) {
                return Object.keys(state.fields).some(function(k) {
                    const v = state.fields[k];
                    return Array.isArray(v) ? v.length : String(v).trim() !== '';
                });
            }

            function readLocal() {
                try { return JSON.parse(localStorage.getItem(LOCAL_KEY)); } catch (e) { return null; }
            }

            function writeLocal(state) {
                try { localStorage.setItem(LOCAL_KEY, JSON.stringify(state)); } catch (e) {}
            }

            function setStatus(text) {
                if (saveStatus) saveStatus.textContent = text;
            }

            function saveToServer(useBeacon) {
                clearTimeout(saveTimer);
                saveTimer = null;
                if (isSubmitting) return;

                const state = collectState();
                const signature = JSON.stringify(state);
                // Skip empty forms and payloads identical to the last one sent
                if (!hasAnswers(state) || signature === lastSent) return;

                const payload = new FormData(form);
                payload.set('last_step', state.last_step);

                if (useBeacon && navigator.sendBeacon) {
                    if (navigator.sendBeacon(DRAFT_URL, payload)) lastSent = signature;
                    return;
                }
                setStatus('Saving...');
                fetch(DRAFT_URL, {
                    method: 'POST',
                    body: payload,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function(res) {
                    if (!res.ok) throw new Error(res.status);
                    return res.json();
                }).then(function(data) {
                    lastSent = signature;
                    setStatus(data && data.saved ? 'Progress saved' : 'Saved on this device');
                }).catch(function() {
                    setStatus('Saved on this device');
                });
            }

            function queueSave(immediate) {
                if (isSubmitting) return;
                const state = collectState();
                if (!hasAnswers(state)) return;
                writeLocal(state);
                setStatus('Saved on this device');
                clearTimeout(saveTimer);
                saveTimer = setTimeout(function() { saveToServer(false); }, immediate ? 0 : 1500);
            }

            form.addEventListener('input', function() { queueSave(false); });
            form.addEventListener('change', function() { queueSave(false); });

            // Leaving / switching tab: flush whatever has not reached the server yet
            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'hidden') saveToServer(true);
            });
            window.addEventListener('pagehide', function() { saveToServer(true); });

            // Put saved answers back into the form; returns the step index to reopen
            function applyState(state) {
                if (!state || !state.fields) return 0;
                Object.keys(state.fields).forEach(function(name) {
                    const value = state.fields[name];
                    if (Array.isArray(value)) {
                        form.querySelectorAll('input[name="' + name + '[]"]').forEach(function(input) {
                            input.checked = value.indexOf(input.value) !== -1;
                        });
                        return;
                    }
                    const inputs = form.querySelectorAll('[name="' + name + '"]');
                    inputs.forEach(function(input) {
                        if (input.type === 'radio') {
                            input.checked = input.value === value;
                        } else if (input.type !== 'hidden' && value !== null) {
                            input.value = value;
                        }
                    });
                });
                const step = parseInt(state.last_step, 10) || 1;
                return Math.min(Math.max(step, 1), steps.length) - 1;
            }

            // Enter key must not submit the form before the last step
            form.addEventListener('submit', function(e) {
                if (current < steps.length - 1) {
                    e.preventDefault();
                    btnNext.click();
                    return;
                }
                for (let i = 0; i < steps.length; i++) {
                    if (!validateStep(i)) {
                        e.preventDefault();
                        show(i);
                        validateStep(i);
                        return;
                    }
                }
                isSubmitting = true;
                clearTimeout(saveTimer);
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Submitting...';
            });

            // Start on the first step with a server-side error, otherwise step 1
            const errorFields = @json(array_keys($errors->getMessages()));
            let start = 0;
            if (errorFields.length) {
                const found = steps.findIndex(function(step) {
                    return step.dataset.fields.split(',').some(function(f) {
                        return errorFields.some(function(e) { return e === f || e.indexOf(f + '.') === 0; });
                    });
                });
                if (found >= 0) start = found;
            } else {
                // No validation errors: resume an unfinished survey (this browser first, then the database backup)
                const saved = readLocal() || serverDraft;
                if (saved) {
                    start = applyState(saved);
                    lastSent = null;
                }
            }

            syncOptionCards();
            furthest = start;
            show(start);
        })();

        @if (session('ok') || $errors->any())
            window.scrollTo({ top: 0, behavior: 'smooth' });
        @endif
    </script>
</body>

</html>

