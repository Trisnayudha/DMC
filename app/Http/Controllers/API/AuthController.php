<?php

namespace App\Http\Controllers\API;

use App\Helpers\EmailSender;
use App\Helpers\WhatsappApi;
use App\Models\Payments\Payment;
use App\Services\Membership\MemberVerificationService;
use App\Http\Controllers\Controller;
use App\Models\Company\CompanyModel;
use App\Models\MemberModel;
use App\Models\MemberSource;
use App\Models\Profiles\Profile;
use App\Models\Profiles\ProfileApi;
use App\Models\Profiles\ProfileModel;
use App\Models\Profiles\ProfileService;
use App\Models\ProfileUsahas\ProfileUsaha;
use App\Models\User;
use App\Models\Users\UserService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Support\QrCode;
use Illuminate\Support\Str;
use Spatie\Newsletter\NewsletterFacade;
use Svg\Tag\Rect;

class AuthController extends Controller
{
    // Shown when someone registers with an email / phone that already belongs
    // to a member — many active members have no password yet, so point them
    // to "Forgot Password" to set one.
    const MSG_EMAIL_REGISTERED = 'This email is already registered as a member. Please log in, or use "Forgot Password" to set your password.';
    const MSG_PHONE_REGISTERED = 'This phone number is already registered as a member. Please log in, or use "Forgot Password" to set your password.';

    private $user;

    public function __construct(UserService $user)
    {
        $this->user = $user;
    }

    public function signin_phone(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'phone' => ['required', 'exists:profiles,fullphone'],
            ],
            [
                'phone.required' => 'Phone is required',
                'phone.exists' => 'Phone number not found',
            ]
        );

        if ($validate->fails()) {
            $data = [
                'phone' => $validate->errors()->first('phone')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        } else {
            $phone = $request->phone;
            $findUser = ProfileModel::where([['fullphone', '=', $phone], ['users.verify_phone', '=', 'verified']])->join('users', 'users.id', 'profiles.users_id')->first();
            if (!empty($findUser) && $findUser->status_member === 'deactivated') {
                $response['status'] = 403;
                $response['message'] = 'Your account has been deactivated. Please contact admin for further information.';
                $response['payload'] = null;
            } elseif (!empty($findUser)) {
                $otp = rand(10000, 99999);
                Log::info("otp = " . $otp);
                User::where('id', '=', $findUser->users_id)->update(['otp' => $otp]);
                $send = new WhatsappApi();
                $send->phone = $phone;
                $send->message = 'Dear ' . $findUser->name . '
Your verification code (OTP) ' . $otp;
                $send->WhatsappMessage();
                $data = [
                    'phone' => $phone,
                    'whatsapp' => json_decode($send->res),
                ];
                $response['status'] = 200;
                $response['message'] = 'Successfully send OTP to Whatsapp';
                $response['payload'] = $data;
            } else {
                $data = [
                    'phone' => 'Phone number not verified'
                ];
                $response['status'] = 422;
                $response['message'] = 'Invalid phone number';
                $response['payload'] = $data;
            }
        }
        return response()->json($response);
    }

    public function verify_signin_phone(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'phone' => ['required', 'exists:profiles,fullphone'],
            ],
            [
                'phone.required' => 'Phone is required',
                'phone.exists' => 'Phone number not found',
            ]
        );

        if ($validate->fails()) {
            $data = [
                'phone' => $validate->errors()->first('phone')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        } else {
            $phone = $request->phone;
            $otp = $request->otp;
            $findUser = ProfileModel::where([['fullphone', '=', $phone], ['users.otp', '=', $otp]])->join('users', 'users.id', 'profiles.users_id')->first();
            if (!empty($findUser)) {
                User::where('id', '=', $findUser->users_id)->update(['otp' => null]);
                $user = User::where('id', '=', $findUser->id)->first();
                if ($user && $user->status_member === 'deactivated') {
                    $response['status'] = 403;
                    $response['message'] = 'Your account has been deactivated. Please contact admin for further information.';
                    $response['payload'] = null;
                } else {
                    $role = $this->user->checkrole($findUser->id);
                    $data = [
                        'id' => $findUser->id,
                        'name' => $findUser->name,
                        'email' => $findUser->email,
                        'role' => $role[0]->name ?? 'guest',
                        'token' => $user->createToken('token-name')->plainTextToken,
                        'verify_email' => $findUser->verify_email,
                        'verify_phone' => $findUser->verify_phone
                    ];
                    $response['status'] = 200;
                    $response['message'] = 'Successfully Login';
                    $response['payload'] = $data;
                }
            } else {
                $data = [
                    'otp' => 'Invalid OTP'
                ];
                $response['status'] = 422;
                $response['message'] = 'OTP was Wrong';
                $response['payload'] = $data;
            }
        }
        return response()->json($response);
    }

    public function signin_email(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'email' => ['required', 'email', 'exists:users,email'],
            ],
            [
                'email.required' => 'Email is required',
                'email.exists' => 'Email Not Found'
            ]
        );

        if ($validate->fails()) {
            $data = [
                'email' => $validate->errors()->first('email')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        } else if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $user = Auth::user();
            if ($user->status_member === 'deactivated') {
                Auth::logout();
                $response['status'] = 403;
                $response['message'] = 'Your account has been deactivated. Please contact admin for further information.';
                $response['payload'] = null;
            } else {
                $role = $this->user->checkrole($user->id);
                $data = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => isset($role[0]->name) ? $role[0]->name : 'guest',
                    'token' => $user->createToken('token-name')->plainTextToken,
                    'verify_email' => $user->verify_email,
                    'verify_phone' => $user->verify_phone
                ];
                $response['status'] = 200;
                $response['message'] = 'Successfully Login';
                $response['payload'] = $data;
            }
        } else {
            $data = [
                'password' => 'Password was wrong'
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        }
        return response()->json($response);
    }

    public function signin_qr(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'uname' => ['required', 'exists:users,uname'],
            ],
            [
                'uname.required' => 'QR is required',
                'uname.exists' => 'QR Not Found'
            ]
        );

        if ($validate->fails()) {
            $data = [
                'uname' => $validate->errors()->first('uname')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        }
        $uname = $request->uname;
        $findUser = User::where('uname', '=', $uname)->first();
        if (!empty($findUser)) {
            $role = $this->user->checkrole($findUser->id);
            $data = [
                'id' => $findUser->id,
                'name' => $findUser->name,
                'email' => $findUser->email,
                'role' => $role[0]->name,
                'token' => $findUser->createToken('token-name')->plainTextToken,
                'verify_email' => $findUser->verify_email,
                'verify_phone' => $findUser->verify_phone
            ];
            $response['status'] = 200;
            $response['message'] = 'Successfully Login';
            $response['payload'] = $data;
        } else {
            $data = [
                'uname' => 'Uname not found'
            ];
            $response['status'] = 422;
            $response['message'] = 'Uname not found';
            $response['payload'] = $data;
        }
        return response()->json($response);
    }

    public function check(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'email' => ['required', 'string', 'email', 'max:255'],
                'fullphone' => ['required']
            ],
            [
                'fullphone.required' => 'Phone number is required',
                'email.required' => 'Email is required',
            ]
        );

        if ($validate->fails()) {
            $data = [
                'email' => $validate->errors()->first('email'),
                'fullphone' => $validate->errors()->first('fullphone')
            ];
            return response()->json([
                'status' => 422,
                'message' => 'Checking Email & Fullphone was wrong',
                'payload' => $data
            ]);
        }

        $email = $request->email;
        $phone = $request->fullphone;

        // Check if a user with this email already exists
        $user = User::where('email', $email)->first();
        $profile = ProfileModel::where('fullphone', $phone)->first();

        if ($user) {
            // User exists but verify_email is still null → allow to continue
            // (never for an active member — admin approval leaves verify_email null)
            if (!$user->isActiveMember() && is_null($user->verify_email)) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Next (email not yet verified)',
                    'payload' => null
                ]);
            }

            // Already verified / active member
            return response()->json([
                'status' => 422,
                'message' => self::MSG_EMAIL_REGISTERED,
                'payload' => ['email' => self::MSG_EMAIL_REGISTERED, 'fullphone' => '']
            ]);
        }

        if ($profile) {
            // Profile exists but related user has not verified phone yet
            $relatedUser = $profile->user ?? null;
            if ($relatedUser && !$relatedUser->isActiveMember() && is_null($relatedUser->verify_phone)) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Next (phone not yet verified)',
                    'payload' => null
                ]);
            }

            return response()->json([
                'status' => 422,
                'message' => self::MSG_PHONE_REGISTERED,
                'payload' => ['email' => '', 'fullphone' => self::MSG_PHONE_REGISTERED]
            ]);
        }

        // All validations passed
        return response()->json([
            'status' => 200,
            'message' => 'Next',
            'payload' => null
        ]);
    }

    public function signup(Request $request)
    {
        // 1) Validate format (without strict unique check)
        $validate = Validator::make(
            $request->all(),
            [
                'name'     => ['required', 'string', 'max:255'],
                'phone'    => ['required', 'string', 'max:30'],
                'email'    => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:5'],
            ],
            [
                'phone.required'    => 'Phone number is required',
                'password.required' => 'Password is required',
                'email.required'    => 'Email is required',
            ]
        );

        if ($validate->fails()) {
            return response()->json([
                'status'  => 401,
                'message' => $validate->errors()->first(),
                'payload' => null,
            ]);
        }

        // 2) Get input
        $name                  = $request->name;
        $country_phone         = $request->country_phone;
        $phone                 = $request->phone;
        $fullphone             = ($country_phone ?? '') . ($phone ?? '');
        $email                 = $request->email;
        $password              = $request->password;
        $prefix                = $request->prefix;
        $company_name          = $request->company_name;
        $job_title             = $request->job_title;
        $address               = $request->address;
        $country               = $request->country;
        $company_category      = $request->company_category;
        $company_other         = $request->company_other;
        $company_website       = $request->company_website;
        $city                  = $request->city;
        $country_phone_office  = $request->country_phone_office;
        $office_number         = $request->office_number;
        $portal_code           = $request->portal_code;
        $cci                   = $request->cci;
        $explore               = $request->explore;
        // Frontend still submits this under the "source" param name, but it's
        // really the "How did you hear about us?" marketing answer (Website/
        // Linkedin/Instagram/Event/Other) — it must never overwrite the real
        // registration-channel value stored in `source`.
        $hear                  = $request->source;

        $source = $this->resolveWebSource($request);
        // 3) Check existing user (auto-created from event is usually already in users)
        $userByEmail = User::where('email', $email)->first();
        $profileByPhone = ProfileModel::where(function ($q) use ($phone, $fullphone) {
            $q->where('phone', $phone)
                ->orWhere('fullphone', $fullphone);
        })->first();

        // 4) If deactivated → treat as provisional so they can re-register
        if ($userByEmail && $userByEmail->status_member === 'deactivated') {
            $userByEmail->status_member = 'pending';
            $userByEmail->save();
        }

        // If conflict verified → reject
        if ($userByEmail && !$this->isProvisionalUser($userByEmail)) {
            return response()->json([
                'status'  => 422,
                'message' => 'This email is already registered. Please log in or use the "Forgot Password" option.',
                'payload' => ['field' => 'email', 'action' => 'LOGIN_OR_FORGOT'],
            ]);
        }

        if ($this->phoneBelongsToRegisteredUser($profileByPhone)) {
            return response()->json([
                'status'  => 422,
                'message' => 'This phone number is already registered. Please log in or use the "Forgot Password" option.',
                'payload' => ['field' => 'phone', 'action' => 'LOGIN_OR_FORGOT'],
            ]);
        }


        DB::beginTransaction();
        try {
            // 5) CLAIM MODE: userByEmail exists & provisional → update (claim account)
            if ($userByEmail && $this->isProvisionalUser($userByEmail)) {
                // Ensure MemberModel draft exists for OTP flow (create/merge if not)
                $member = MemberModel::firstOrNew(['email' => $email]);
                $member->prefix               = $prefix;
                $member->company_name         = $company_name;
                $member->prefix_phone         = $country_phone;
                $member->phone                = $phone;
                $member->fullphone            = $fullphone;
                $member->email                = $email;
                $member->name                 = $name;
                $member->job_title            = $job_title;
                $member->company_website      = $company_website;
                $member->country              = $country;
                $member->address              = $address;
                $member->city                 = $city;
                $member->prefix_office_number = $country_phone_office;
                $member->office_number        = $office_number;
                $member->full_office_number   = ($country_phone_office ?? '') . ($office_number ?? '');
                $member->portal_code          = $portal_code;
                $member->company_category     = $company_category;
                $member->company_other        = $company_other;
                $member->explore              = $explore;
                $member->cci                  = $cci;
                $member->source                = $source;
                $member->hear                  = $hear;
                $member->password              = Hash::make($password); // temporary; will be moved in verifyOtp
                $member->save();

                // (Optional) Send OTP in next step (requestOtp)
                DB::commit();
                return response()->json([
                    'status'  => 200,
                    'message' => 'Account found from event registration. Please verify (OTP) to claim your account.',
                    'payload' => [
                        'mode'  => 'CLAIM',
                        'email' => $email,
                        'phone' => $fullphone,
                    ],
                ]);
            }

            // 6) CREATE MODE: no userByEmail (new user)
            $member = MemberModel::firstOrNew(['email' => $email]);
            $member->prefix               = $prefix;
            $member->company_name         = $company_name;
            $member->prefix_phone         = $country_phone;
            $member->phone                = $phone;
            $member->fullphone            = $fullphone;
            $member->email                = $email;
            $member->name                 = $name;
            $member->job_title            = $job_title;
            $member->company_website      = $company_website;
            $member->country              = $country;
            $member->address              = $address;
            $member->portal_code          = $portal_code;
            $member->city                 = $city;
            $member->prefix_office_number = $country_phone_office;
            $member->office_number        = $office_number;
            $member->full_office_number   = ($country_phone_office ?? '') . ($office_number ?? '');
            $member->company_category     = $company_category;
            $member->company_other        = $company_other;
            $member->explore              = $explore;
            $member->cci                  = $cci;
            $member->source                = $source;
            $member->hear                  = $hear;
            $member->password              = Hash::make($password);
            $member->save();

            DB::commit();
            return response()->json([
                'status'  => 200,
                'message' => 'Save data Successfully',
                'payload' => [
                    'email' => $email,
                    'phone' => $fullphone,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 500,
                'message' => 'Failed to save data. ' . $e->getMessage(),
                'payload' => null,
            ]);
        }
    }

    /**
     * New web registration flow: no password, no OTP.
     * Directly creates User + Profile + Company with status_member = pending.
     */
    public function registerWeb(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'string', 'email', 'max:255'],
            'phone'      => ['required', 'string', 'max:30'],
            'city'       => ['nullable', 'string', 'max:255'],
            'country'    => ['nullable', 'string', 'max:255'],
            'newsletter' => ['required', 'string'],
        ], [
            'name.required'       => 'Full name is required',
            'email.required'      => 'Email is required',
            'phone.required'      => 'Phone number is required',
            'newsletter.required' => 'Newsletter consent is required',
        ]);

        if ($validate->fails()) {
            return response()->json([
                'status'  => 401,
                'message' => $validate->errors()->first(),
                'payload' => null,
            ]);
        }

        $email    = strtolower(trim($request->email));
        $phone    = $request->phone;
        $fullphone = ($request->country_phone ?? '') . $phone;

        // Check uniqueness
        $userByEmail = User::where('email', $email)->first();
        if ($userByEmail && $userByEmail->status_member === 'deactivated') {
            $userByEmail->status_member = 'pending';
            $userByEmail->save();
        }
        if ($userByEmail && !$this->isProvisionalUser($userByEmail)) {
            return response()->json([
                'status'  => 422,
                'message' => self::MSG_EMAIL_REGISTERED,
                'payload' => ['field' => 'email', 'action' => 'LOGIN_OR_FORGOT'],
            ]);
        }

        $profileByPhone = ProfileModel::where(function ($q) use ($phone, $fullphone) {
            $q->where('phone', $phone)->orWhere('fullphone', $fullphone);
        })->first();
        if ($this->phoneBelongsToRegisteredUser($profileByPhone)) {
            return response()->json([
                'status'  => 422,
                'message' => self::MSG_PHONE_REGISTERED,
                'payload' => ['field' => 'phone', 'action' => 'LOGIN_OR_FORGOT'],
            ]);
        }

        DB::beginTransaction();
        try {
            $resolvedSource = $this->resolveWebSource($request);
            $isHearFallback = in_array($resolvedSource, ['Website', 'Apps'], true);
            $existingHear   = optional($userByEmail)->hear;

            $userData = [
                'name'          => $request->name,
                'isStatus'      => 'Active',
                'status_member' => 'pending',
                'source'        => $resolvedSource,
                'hear'          => $isHearFallback ? ($request->source ?? $existingHear) : $existingHear,
            ];

            if ($userByEmail && $this->isProvisionalUser($userByEmail)) {
                // Email sudah ada tapi provisional → update, jangan create baru
                $user = $userByEmail;
                $user->update($userData);
            } else {
                $user = User::create(array_merge($userData, ['email' => $email, 'password' => null]));
                $user->assignRole('guest');
            }

            // Ambil data company yang lama jika ada untuk mencegah overwrite data menjadi null
            $existingCompany = CompanyModel::where('users_id', $user->id)->first();
            $companyData = [
                'company_name'         => $request->company_name ?? ($existingCompany->company_name ?? null),
                'company_website'      => $request->company_website ?? ($existingCompany->company_website ?? null),
                'company_category'     => $request->company_category ?? ($existingCompany->company_category ?? null),
                'company_other'        => $request->company_other ?? ($existingCompany->company_other ?? null),
                'city'                 => $request->city ?? ($existingCompany->city ?? null),
                'country'              => $request->country ?? ($existingCompany->country ?? null),
                'portal_code'          => $request->portal_code ?? ($existingCompany->portal_code ?? null),
                'prefix_office_number' => $request->country_phone_office ?? ($existingCompany->prefix_office_number ?? null),
                'office_number'        => $request->office_number ?? ($existingCompany->office_number ?? null),
                'full_office_number'   => ($request->country_phone_office || $request->office_number)
                    ? ($request->country_phone_office ?? '') . ($request->office_number ?? '')
                    : ($existingCompany->full_office_number ?? null),
                'explore'              => $request->explore ?? ($existingCompany->explore ?? ''),
            ];

            $company = CompanyModel::updateOrCreate(
                ['users_id' => $user->id],
                $companyData
            );

            // Ambil data profile yang lama jika ada untuk mencegah overwrite data menjadi null
            $existingProfile = ProfileModel::where('users_id', $user->id)->first();
            $profileData = [
                'prefix_phone' => $request->country_phone ?? ($existingProfile->prefix_phone ?? null),
                'phone'        => $phone ?? ($existingProfile->phone ?? null),
                'fullphone'    => $fullphone ?? ($existingProfile->fullphone ?? null),
                'job_title'    => $request->job_title ?? ($existingProfile->job_title ?? null),
                'newsletter'   => $request->newsletter ?? ($existingProfile->newsletter ?? ''),
                'wa_updates'   => $request->wa_updates ?? ($existingProfile->wa_updates ?? ''),
                'company_id'   => $company->id,
            ];

            ProfileModel::updateOrCreate(
                ['users_id' => $user->id],
                $profileData
            );

            DB::commit();

            $user->stampMemberRegistered();

            // Auto-verify khusus pendaftaran dari app scanner saat check-in.
            // PENGAMAN: endpoint ini publik, jadi auto-verify HANYA dilakukan bila
            // kode scan (code_payment) benar-benar ada DAN peserta sudah ditandai
            // sebagai prospek membership oleh tim DMC di admin.
            $autoVerified = false;
            $scanCode = trim((string) $request->code);
            if ($scanCode !== '') {
                $payment = Payment::where('code_payment', $scanCode)->first();
                if ($payment && (int) $payment->is_membership_prospect === 1) {
                    try {
                        app(MemberVerificationService::class)->verifyAndNotify($user);
                        $autoVerified = true;
                    } catch (\Throwable $e) {
                        Log::warning('registerWeb: auto-verify failed for ' . $email . ': ' . $e->getMessage());
                    }
                }
            }

            // Kirim notifikasi WhatsApp ke grup pendaftaran membership
            try {
                $waNotif = new WhatsappApi();
                $waNotif->phone = '120363426220126771';

                $sourceText = $resolvedSource === 'scanner' ? 'Check-in Scanner' : $resolvedSource;

                $waNotif->message = "🚨 *New Membership Registration (" . $sourceText . ")*\n\n" .
                    "• *Name*: " . $user->name . "\n" .
                    "• *Email*: " . $user->email . "\n" .
                    "• *Phone*: " . $fullphone . "\n" .
                    "• *Company*: " . ($company->company_name ?? '-') . "\n" .
                    "• *Job Title*: " . ($profileData['job_title'] ?? '-') . "\n\n" .
                    "Status: *" . ($autoVerified ? 'Auto-Verified (Member ID: ' . $user->uname . ')' : 'Pending Review') . "*";
                $waNotif->WhatsappMessageGroup();
            } catch (\Throwable $e) {
                Log::warning('registerWeb: WhatsApp group notification failed: ' . $e->getMessage());
            }

            // Kalau sudah auto-verified, email approval sudah dikirim oleh
            // MemberVerificationService — jangan kirim email "under review".
            if (!$autoVerified) {
                try {
                    $send = new EmailSender();
                    $send->subject    = 'Thank You for Registering with Djakarta Mining Club – Your Application Is Under Review';
                    $send->template   = 'email.waiting-approval';
                    $send->data       = [
                        'users_name'  => $user->name,
                        'events_name' => 'Djakarta Mining Club Membership',
                    ];
                    $send->name       = $user->name;
                    $send->from       = env('EMAIL_SENDER');
                    $send->name_sender = env('EMAIL_NAME');
                    $send->to         = $email;
                    $send->sendEmail();
                } catch (\Throwable $e) {
                    Log::warning('registerWeb: confirmation email failed for ' . $email . ': ' . $e->getMessage());
                }
            }

            return response()->json([
                'status'  => 200,
                'message' => $autoVerified
                    ? 'Welcome! You are now a verified DMC member. Please check your email for your membership details.'
                    : 'Registration submitted successfully. Your application is under review.',
                'payload' => [
                    'email'         => $email,
                    'phone'         => $fullphone,
                    'auto_verified' => $autoVerified,
                    'member_id'     => $autoVerified ? $user->uname : null,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 500,
                'message' => 'Registration failed. Please try again.',
                'payload' => [
                    'error'   => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                ],
            ]);
        }
    }

    /**
     * Notify membership group when a check-in visitor claims to already be a member.
     * No DB write — just sends a WhatsApp notification for admin to review.
     */
    public function memberClaim(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'scan_name'       => ['nullable', 'string', 'max:255'],
            'scan_email'      => ['nullable', 'string', 'max:255'],
            'scan_phone'      => ['nullable', 'string', 'max:50'],
            'member_name'     => ['required', 'string', 'max:255'],
            'member_email'    => ['nullable', 'string', 'max:255'],
            'member_job_title' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validate->fails()) {
            return response()->json([
                'status'  => 401,
                'message' => $validate->errors()->first(),
            ]);
        }

        try {
            $waNotif = new WhatsappApi();
            $waNotif->phone = '120363426220126771';
            $waNotif->message =
                "ℹ️ *Member Claim – Check-in Scanner*\n\n" .
                "Peserta berikut melakukan check-in dan mengklaim sudah terdaftar sebagai member:\n\n" .
                "*Peserta (dari scan):*\n" .
                "• Nama  : " . ($request->scan_name  ?? '-') . "\n" .
                "• Email : " . ($request->scan_email ?? '-') . "\n" .
                "• Telp  : " . ($request->scan_phone ?? '-') . "\n\n" .
                "*Member yang diklaim:*\n" .
                "• Nama      : " . $request->member_name . "\n" .
                "• Email     : " . ($request->member_email     ?? '-') . "\n" .
                "• Job Title : " . ($request->member_job_title ?? '-') . "\n\n" .
                "Mohon dicek & disesuaikan oleh admin. 🙏";
            $waNotif->WhatsappMessageGroup();
        } catch (\Throwable $e) {
            Log::warning('memberClaim: WhatsApp notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'status'  => 200,
            'message' => 'Claim notification sent.',
        ]);
    }

    public function requestOtp(Request $request)
    {
        $otp = rand(10000, 99999);
        Log::info("otp = " . $otp);
        $email = $request->email;
        $phone = $request->phone;
        if (!empty($email)) {
            $user = MemberModel::where('email', '=', $email)->first();
            $stat = MemberModel::where('email', '=', $email)->update(['otp' => $otp]);
            if (!empty($user)) {
                $send = new EmailSender();
                $send->subject = "OTP Register";
                $wording = 'We received a request to register your account. To register, please use this
                    code:';
                $send->template = "email.tokenverify";
                $send->data = [
                    'name' => $user->name,
                    'wording' => $wording,
                    'otp' => $otp
                ];
                $send->from = env('EMAIL_SENDER');
                $send->name_sender = env('EMAIL_NAME');
                $send->to = $email;
                $send->sendEmail();
                $response['status'] = 200;
                $response['message'] = 'Successfully send OTP to Email';
                $response['payload'] = $send;
            } else {
                $response['status'] = 401;
                $response['message'] = 'Email was Wrong';
                $response['payload'] = null;
            }
        } else {
            $user = MemberModel::where('fullphone', '=', $phone)->first();
            $stat = MemberModel::where('fullphone', '=', $phone)->update(['otp' => $otp]);
            if (!empty($user)) {
                $send = new WhatsappApi();
                $send->phone = $phone;
                $send->message = 'Dear ' . $user->name . '
Your verification code (OTP) ' . $otp;
                $send->WhatsappMessage();
                $data = [
                    'phone' => $phone,
                    'whatsapp' => json_decode($send->res),
                ];
                $response['status'] = 200;
                $response['message'] = 'Successfully send OTP to Whatsapp';
                $response['payload'] = $data;
            } else {
                $response['status'] = 401;
                $response['message'] = 'Phone Number was Wrong';
                $response['payload'] = null;
            }
        }
        return response()->json($response);
    }



    public function verifyOtp(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'email' => ['unique:users'],
                'phone' => ['unique:profiles'],
            ],
            [
                'phone.unique' => 'Phone number is already registered',
                'email.unique' => 'Email is already in use',
            ]
        );

        if ($validate->fails()) {
            return response()->json([
                'status' => 401,
                'message' => 'Something was wrong',
                'payload' => $validate->errors()->first()
            ]);
        }

        $email = $request->email;
        $phone = $request->phone;

        if (!empty($email)) {
            $findUser = MemberModel::where([
                ['email', '=', $email],
                ['otp', '=', $request->otp]
            ])->first();
        } else {
            $findUser = MemberModel::where([
                ['fullphone', '=', $phone],
                ['otp', '=', $request->otp]
            ])->first();
        }

        if (!$findUser) {
            return response()->json([
                'status' => 401,
                'message' => 'OTP Invalid',
                'payload' => null
            ]);
        }

        DB::beginTransaction();

        try {
            $userData = [
                'name' => $findUser->name,
                'email' => $findUser->email,
                'password' => $findUser->password,
                'isStatus' => 'Active',
                'status_member' => 'pending',
                'source' => $findUser->source,
                'hear' => $findUser->hear,
            ];

            if (!empty($email)) {
                $userData['verify_email'] = 'verified';
            } else {
                $userData['verify_phone'] = 'verified';
            }

            $user = User::create($userData);
            $memberId = $this->generateMemberIdFromUser($user);

            $image = QrCode::format('png')
                ->size(300)
                ->errorCorrection('H')
                ->generate($memberId);

            $fileName = 'img-' . time() . '.png';
            $outputFile = '/public/uploads/qr-code/' . $fileName;
            $db = '/storage/uploads/qr-code/' . $fileName;

            Storage::disk('local')->put($outputFile, $image);

            $user->uname = $memberId;
            $user->qrcode = $db;
            $user->save();

            $user->assignRole('guest');

            $company = CompanyModel::create([
                'prefix' => $findUser->prefix,
                'company_name' => $findUser->company_name,
                'company_website' => $findUser->company_website,
                'company_category' => $findUser->company_category,
                'company_other' => $findUser->company_other,
                'address' => $findUser->address,
                'city' => $findUser->city,
                'portal_code' => $findUser->portal_code,
                'prefix_office_number' => $findUser->prefix_office_number,
                'office_number' => $findUser->office_number,
                'full_office_number' => $findUser->full_office_number,
                'country' => $findUser->country,
                'cci' => $findUser->cci,
                'explore' => $findUser->explore,
                'users_id' => $user->id
            ]);

            ProfileModel::create([
                'prefix_phone' => $findUser->prefix_phone,
                'phone' => $findUser->phone,
                'fullphone' => $findUser->fullphone,
                'job_title' => $findUser->job_title,
                'users_id' => $user->id,
                'company_id' => $company->id
            ]);

            // $mergeFields = array_filter([
            //     'FNAME'    => $user->name ?? '',
            //     'MMERGE4'  => $phone ?? '',
            //     'MMERGE5'  => $findUser->company_name ?? '',
            //     'MMERGE6'  => $findUser->company_category ?? '',
            //     'MMERGE8'  => $findUser->job_title ?? '',
            //     'MMERGE10' => now()->format('Y-m-d H:i:s'),
            //     'MMERGE11' => $findUser->office_number ?? '',
            //     'MMERGE12' => $findUser->explore ?: $findUser->cci,
            // ], function ($value) {
            //     return $value !== null && $value !== '';
            // });

            // $news = NewsletterFacade::subscribeOrUpdate($findUser->email, $mergeFields);

            // enable after subscribe succeeds
            // $this->mcAddTags($findUser->email, ['Backend Membership']);

            auth()->login($user, true);

            $role = $this->user->checkrole($user->id);
            $accessToken = auth()->user()->createToken('token-name')->plainTextToken;

            $data = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role[0]->name,
                'token' => $accessToken,
                'verify_email' => $user->verify_email,
                'verify_phone' => $user->verify_phone,
                'status_member' => $user->status_member ?? 'pending'
            ];

            MemberModel::where('id', $findUser->id)->delete();

            DB::commit();

            $send = new EmailSender();
            $send->subject = "Thank You for Registering – Your Membership Application Is Under Review";
            $send->template = "email.waiting-approval";
            $send->data = [
                'users_name' => $user->name,
                'events_name' => 'Djakarta Mining Club Membership',
            ];
            $send->name = $user->name;
            $send->from = env('EMAIL_SENDER');
            $send->name_sender = env('EMAIL_NAME');
            $send->to = $user->email;
            $send->sendEmail();

            return response()->json([
                'status' => 200,
                'message' => 'Successfully Register. Your membership is pending approval.',
                'payload' => $data
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'message' => 'Registration failed. Please try again.',
                'payload' => $e->getMessage()
            ]);
        }
    }

    protected function isTruthy($val): bool
    {
        if (is_bool($val)) return $val;
        if (is_numeric($val)) return (int)$val !== 0;
        $s = strtolower(trim((string)$val));
        return !in_array($s, ['', '0', 'false', 'no', 'off', 'null', 'undefined'], true);
    }

    private function generateMemberIdFromUser(User $user): string
    {
        $datePart = Carbon::parse($user->created_at ?? now())->format('Ymd');
        $idPart = str_pad((string) $user->id, 6, '0', STR_PAD_LEFT);
        $memberId = $datePart . $idPart;

        $isTakenByOtherUser = User::where('uname', $memberId)
            ->where('id', '!=', $user->id)
            ->exists();

        if (!$isTakenByOtherUser) {
            return $memberId;
        }

        return $memberId . strtoupper(Str::random(2));
    }

    protected function mcAddTags(string $email, array $tags): void
    {
        try {
            $apiKey = config('newsletter.apiKey') ?: env('MAILCHIMP_APIKEY');
            $listId = config('newsletter.lists.subscribers.id') ?: env('MAILCHIMP_LIST_ID');
            if (!$apiKey || !$listId) return;

            $server = config('newsletter.server') ?: (explode('-', $apiKey)[1] ?? null);
            if (!$server) return;

            $subscriberHash = md5(strtolower($email));
            Http::withBasicAuth('anystring', $apiKey)->post(
                "https://{$server}.api.mailchimp.com/3.0/lists/{$listId}/members/{$subscriberHash}/tags",
                ['tags' => collect($tags)->filter()->values()->map(fn($t) => ['name' => $t, 'status' => 'active'])->all()]
            );
        } catch (\Throwable $e) {
            Log::error('Mailchimp tagging failed: ' . $e->getMessage());
        }
    }


    public function logout(Request $request)
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out'
        ], 200);
    }

    public function forgot(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'email' => ['required', 'email', 'exists:users,email'],
            ],
            [
                'email.required' => 'Email is required',
                'email.exists' => 'Email Not Found'
            ]
        );

        if ($validate->fails()) {
            $data = [
                'email' => $validate->errors()->first('email')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        } else {
            $otp = rand(10000, 99999);
            Log::info("otp = " . $otp);
            User::where('email', '=', $request->email)->update(['otp' => $otp,  'verify_email' => 'verified',]);
            $send = new EmailSender();
            $send->subject = "OTP Forgot Password";
            $wording = 'We received a request to reset the password for your account. To reset the password, please use this
            code:';
            $send->template = "email.tokenverify";
            $send->data = [
                'name' => 'Mr/Mrs',
                'wording' => $wording,
                'otp' => $otp
            ];
            $send->from = env('EMAIL_SENDER');
            $send->name_sender = env('EMAIL_NAME');
            $send->to = $request->email;
            $send->sendEmail();
            $response['status'] = 200;
            $response['message'] = 'Email Found';
            $response['payload'] = $send;
        }
        return response()->json($response);
    }

    public function verify_forgot(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'email' => ['required', 'email', 'exists:users,email'],
                'otp' => ['required']
            ],
            [
                'email.required' => 'Email is required',
                'email.exists' => 'Email Not Found'
            ]
        );
        if ($validate->fails()) {
            $data = [
                'email' => $validate->errors()->first('email')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        } else {
            $email = $request->email;
            $otp = $request->otp;
            $user = User::where([['email', '=', $email], ['otp', '=', $otp]])->first();
            if (!empty($user)) {
                $response['status'] = 200;
                $response['message'] = 'OTP verified successfully';
                $response['payload'] = null;
            } else {
                $data = [
                    'otp' => 'OTP not sync'
                ];
                $response['status'] = 422;
                $response['message'] = 'Something was Wrong';
                $response['payload'] = $data;
            }
        }
        return response()->json($response);
    }

    public function resetpassword(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'email' => ['required', 'email', 'exists:users,email'],
                'password' => ['required']
            ],
            [
                'email.required' => 'Email is required',
                'email.exists' => 'Email Not Found'
            ]
        );

        if ($validate->fails()) {
            $data = [
                'email' => $validate->errors()->first('email')
            ];
            $response['status'] = 422;
            $response['message'] = 'Invalid data';
            $response['payload'] = $data;
        } else {
            $email = $request->email;
            $password = Hash::make($request->password);
            $otp = $request->otp;
            $user = User::where([['email', '=', $email], ['otp', '=', $otp]])->first();
            if (!empty($user)) {
                User::where('id', '=', $user->id)->update(['otp' => null]);
                User::where('email', '=', $email)->update(['password' => $password]);
                $response['status'] = 200;
                $response['message'] = 'Successfully change password';
                $response['payload'] = null;
            } else {
                $data = [
                    'otp' => 'OTP not sync'
                ];
                $response['status'] = 422;
                $response['message'] = 'Something was wrong';
                $response['payload'] = $data;
            }
        }
        return response()->json($response);
    }

    protected function isProvisionalUser(\App\Models\User $u): bool
    {
        // An active member is never provisional, whatever the OTP flags say
        // (admin approval leaves verify_email / verify_phone null).
        if ($u->isActiveMember()) {
            return false;
        }

        // Otherwise provisional if password is not set OR no verification of any kind exists
        return (empty($u->password) || is_null($u->verify_email) || is_null($u->verify_phone));
    }

    /**
     * Phone number already belongs to an account that must not be taken over:
     * an active member, or an account that verified this phone via OTP.
     */
    protected function phoneBelongsToRegisteredUser(?ProfileModel $profile): bool
    {
        $owner = optional($profile)->user;

        return $owner && ($owner->isActiveMember() || !is_null($owner->verify_phone));
    }

    /**
     * Used by both registerWeb() and signup() — registerWeb() is called by BOTH
     * the website AND the mobile app (dmc-apps-v2 hits the same /api/register-web
     * endpoint), and both clients still reuse the `source` param for their "How
     * did you hear about us?" dropdown (Website/Linkedin/Instagram/Event/Other —
     * not a real channel). Real channel values that DO arrive in `source` —
     * 'scanner' from the check-in tool, and 'CATEGORY/CODE' from the Event
     * Partnership/LinkedIn registration-link screen (validated against
     * member_sources) — are trusted as-is and never go through User-Agent
     * sniffing. Everything else is "hear" junk from either client, so we fall
     * back to guessing the real channel from the User-Agent: browser-like UA →
     * 'Website', anything else (Dio/Flutter's non-browser default UA) → 'Apps'.
     * Heuristic, not a guarantee — a WebView-wrapped request or an API testing
     * tool would be misread — but it's the only signal available without a
     * client-side header change.
     */
    private function resolveWebSource(Request $request): string
    {
        $value = trim((string) $request->source);

        if (strtolower($value) === 'scanner') {
            return 'scanner';
        }

        if (preg_match('/^([A-Za-z]+)\/([A-Za-z0-9]+)$/', $value, $matches)) {
            $isValidMemberSource = MemberSource::where('category', $matches[1])
                ->where('code', $matches[2])
                ->where('is_active', true)
                ->exists();
            if ($isValidMemberSource) {
                return $value;
            }
        }

        return $this->looksLikeBrowserUserAgent($request->userAgent()) ? 'Website' : 'Apps';
    }

    private function looksLikeBrowserUserAgent(?string $userAgent): bool
    {
        if (!$userAgent) {
            return false;
        }

        return (bool) preg_match('/Mozilla|Chrome|Safari|Firefox|Edg|OPR|Trident|MSIE/i', $userAgent);
    }
}
