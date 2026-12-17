<?php

use App\Http\Controllers\CmsUserLogController;

use App\Http\Controllers\Admin\AdvertisementController;
use App\Http\Controllers\Admin\DigitalEditionController;
use App\Http\Controllers\Admin\CompanyDatabaseController;
use App\Http\Controllers\Admin\SponsorInterviewScheduleController as AdminSponsorInterviewScheduleController;
use App\Http\Controllers\Admin\EventCategoryController;
use App\Http\Controllers\Admin\ContactInquiryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventRegistrantController;
use App\Http\Controllers\Admin\EventsConferenceController;
use App\Http\Controllers\Admin\EventsDetailController;
use App\Http\Controllers\Admin\EventsDetailParticipantController;
use App\Http\Controllers\Admin\EventsHighlightController;
use App\Http\Controllers\Admin\EventsRundownController;
use App\Http\Controllers\Admin\EventsScheduleController;
use App\Http\Controllers\Admin\EventsSpeakersController;
use App\Http\Controllers\Admin\EventsTicketController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\MarketingAdsController;
use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ScholarshipController as AdminScholarshipController;
use App\Http\Controllers\Admin\SocialMediaEngagementController;
use App\Http\Controllers\Admin\SpecialEventController;
use App\Http\Controllers\Admin\SponsorAddressController;
use App\Http\Controllers\Admin\SponsorAnnualReportController;
use App\Http\Controllers\Admin\SponsorFollowupController;
use App\Http\Controllers\Admin\SponsorLogController;
use App\Http\Controllers\Admin\SponsorAdvertisingController;
use App\Http\Controllers\Admin\SponsorBenefitController;
use App\Http\Controllers\Admin\SponsorContactDirectoryController;
use App\Http\Controllers\Admin\SponsorContractHistoryController;
use App\Http\Controllers\Admin\SponsorController;
use App\Http\Controllers\Admin\SponsorRenewalFormController;
use App\Http\Controllers\Admin\SponsorCountRepresentativeController;
use App\Http\Controllers\Admin\SponsorRepresentativeController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Admin\MemberCompanyFollowUpController;
use App\Http\Controllers\Admin\MemberLeadBulkController;
use App\Http\Controllers\Admin\MemberLeadFollowUpController;
use App\Http\Controllers\Admin\MemberSurveyResponseController;
use App\Http\Controllers\Admin\VideosController;
use App\Http\Controllers\Admin\WhatsappBlastingController;
use App\Http\Controllers\Admin\WhatsappCampaignController;
use App\Http\Controllers\Admin\WhatsappDBController;
use App\Http\Controllers\Admin\WhatsappSenderController;
use App\Http\Controllers\Admin\WhatsappTemplateController;
use App\Http\Controllers\Frontend\EventGalleryController;
use App\Http\Controllers\Frontend\EventsPaymentController;
use App\Http\Controllers\Frontend\EventsRegisterController;
use App\Http\Controllers\Frontend\EventsRegisterSponsorController;
use App\Http\Controllers\Frontend\FormMemberController;
use App\Http\Controllers\Frontend\LuckyDrawController;
use App\Http\Controllers\Frontend\PrintController;
use App\Http\Controllers\Frontend\ScholarshipController;
use App\Http\Controllers\Frontend\SponsorInterviewScheduleController;
use App\Http\Controllers\Admin\SponsorPhotosVideosActivityController;
use App\Http\Controllers\Admin\EmailController;
use App\Http\Controllers\Admin\MembershipTierBannerController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\SponsorExportController;
use App\Http\Controllers\Admin\LuckyDrawItemController;
use App\Http\Controllers\Admin\LuckyDrawEntryController;
use App\Http\Controllers\Admin\PartnershipEventVisitorController;
use App\Http\Controllers\Admin\PartnershipVisitorDatabaseController;
use App\Http\Controllers\Admin\EventConversionController;
use App\Http\Controllers\Admin\MailchimpUnsubscribeController;
use App\Http\Controllers\DmcMemberSurveyController;
use App\Http\Controllers\MemberSurveyDraftController;
use App\Http\Controllers\EditorUploadController;
use App\Http\Controllers\SponsorSurveyController;
use App\Http\Controllers\SponsorSurveyDraftController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|1
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/test/email', [TestController::class, 'testEmail'])->middleware(['cms_auth']);

Route::get('web-view-sponsor', function () {
    return view('maps');
});

Route::get('event-questions/indonesian-energy-market-briefing-2026', [\App\Http\Controllers\EventQuestionController::class, 'create'])->middleware('throttle:30,1')->name('event-questions.create');
Route::post('event-questions/indonesian-energy-market-briefing-2026', [\App\Http\Controllers\EventQuestionController::class, 'store'])->middleware('throttle:10,1')->name('event-questions.store');

Route::get('survey/indonesia-energy-market-briefing-2026', function () {
    // return redirect()->away('https://docs.google.com/forms/d/1QqFD5UTk-PQvoQucvscDZeqwIktAkhNRBivbgIVP8Ig');
    return view('survey.index');
});
Route::get('survey-member', [DmcMemberSurveyController::class, 'show'])->name('survey.member');

Route::get('survey-sponsor', [SponsorSurveyController::class, 'show'])->name('survey.sponsor');

Route::post('/survey/the-71st-djakarta-mining-club-networking-event', [SurveyController::class, 'store'])->name('survey.store');
Route::get('/survey/the-71st-djakarta-mining-club-networking-event', function () {
    return redirect('/survey/indonesia-energy-market-briefing-2026');
});
Route::post('/survey-member', [DmcMemberSurveyController::class, 'store'])->name('survey.member.store');
Route::post('/survey-member/draft', [MemberSurveyDraftController::class, 'store'])->middleware('throttle:60,1')->name('survey.member.draft');
// web.php
Route::post('/survey/sponsor', [SponsorSurveyController::class, 'store'])->name('survey.dmc.store');
Route::post('/survey-sponsor/draft', [SponsorSurveyDraftController::class, 'store'])->middleware('throttle:60,1')->name('survey.sponsor.draft');

Route::get('/business-card', function () {
    return view('business-card');
});
Route::post('/business-card/store', [TestController::class, 'storeBusinessCard']);
Route::get('/apps', function () {
    return view('apps');
});
Route::get('/payment-success', function () {
    return view('success');
});

Route::get('ajax', function () {
    return view('ajax');
});

Route::get('collect', function () {
    return view('collect');
});
// Example route call: /collect-exhibitors?ids=560,561,562
// Route::get('/collect-exhibitors', function (Request $request, TestController $controller) {
//     $ids = explode(',', $request->query('ids'));
//     return $controller->collectAndStoreExhibitorData($ids);
// });

Route::get('/fetch-contacts', [TestController::class, 'fetchAndStoreContactData'])->middleware(['cms_auth']);

Route::get('/save-invoice', [TestController::class, 'saveInvoice'])->middleware(['cms_auth']);
Route::get('/register', function () {
    return view('register_event.register');
});
Route::get('/register/step', function () {
    return view('register_event.step');
});

Route::get('/scan', [PrintController::class, 'scan']);
Route::get('/scan/print', [PrintController::class, 'index']);
Route::post('/scan/request', [PrintController::class, 'request']);
Route::get('/', [FormMemberController::class, 'index']);
Route::post('/membership', [FormMemberController::class, 'store']);
Route::get('/test', [TestController::class, 'test']);
Route::get('/mining-indo', [TestController::class, 'miningIndoData'])->middleware(['cms_auth']);
Route::post('/exhibitors/import', [TestController::class, 'importExhibitor'])->middleware(['cms_auth']);
Route::post('/exhibitors/import-batch', [TestController::class, 'importExhibitorBatch'])->middleware(['cms_auth']);
Route::get('/test/data', [TestController::class, 'getData'])->middleware(['cms_auth']);
Route::post('/test/upload', [TestController::class, 'upload'])->middleware(['cms_auth']);
Route::get('/privacy', function () {
    return view('privacy-policy');
});

Route::get('/term', function () {
    return view('term-condition');
});

Route::get('/share/news/{slug}', function ($slug) {
    $news = DB::table('news')->where('slug', $slug)->first();
    $data = [
        'news' => $news
    ];
    return view('admin.news.news-share', $data);
});
Route::get('/share/events/{slug}', function ($slug) {
    $event = DB::table('events')->where('slug', $slug)->first();
    $data = [
        'event' => $event
    ];
    return view('admin.events.event-share', $data);
});
// SEO-friendly share link: /events-{tahun}-{nomor urut tahun ini}-{slug_topic}
// contoh: /events-2026-2-ambition-to-action. Tahun & nomor bersifat kosmetik,
// event di-resolve berdasarkan slug_topic (fallback ke slug), jadi link lama tetap jalan.
Route::get('/events/{year}/{number}/{topic}', function ($year, $number, $topic) {
    $event = DB::table('events')
        ->where('slug_topic', $topic)
        ->orWhere('slug', $topic)
        ->first();
    $data = [
        'event' => $event
    ];
    return view('admin.events.event-share', $data);
})->where(['year' => '[0-9]{4}', 'number' => '[0-9]+', 'topic' => '[A-Za-z0-9\-]+']);

Route::get('/event-gallery/{slug}', [EventGalleryController::class, 'show']);

Route::get('/visit/{slug?}', [FormMemberController::class, 'visit'])->name('booth.visit');
Route::post('/visit/{slug?}', [FormMemberController::class, 'visitStore'])->name('booth.visit.store');

Route::get('/lucky-draw', [LuckyDrawController::class, 'index']);
Route::get('/lucky-draw/ping', [LuckyDrawController::class, 'ping']);
Route::post('/lucky-draw', [LuckyDrawController::class, 'store']);
Route::post('/lucky-draw/business-card', [LuckyDrawController::class, 'uploadBusinessCard']);
Route::post('/lucky-draw/sync-offline', [LuckyDrawController::class, 'syncOffline']);
Route::post('/lucky-draw/items/{id}/deactivate', [LuckyDrawController::class, 'deactivateItem']);
// Route::get('/register-event', [EventController::class, 'view2']);
// Route::get('/register-event/multiple', [EventController::class, 'view']);
// Route::get('/special-event/free', [SpecialEventController::class, 'free']);
// Route::post('regis-special-event', [SpecialEventController::class, 'store']);


Route::get('/anniversary/exclusive-registration', function () {
    return redirect('/the-13th-anniversary-of-djakarta-mining-club/exclusive-invitation', 301);
});
Route::get('/{slug}/exclusive-invitation', [EventsRegisterController::class, 'single']);
Route::get('/{slug}/invitation/{type}', [EventsRegisterController::class, 'sponsor']);
Route::post('/payment-personal', [EventsPaymentController::class, 'payment_personal']);
Route::get('/api/company-suggest', function (\Illuminate\Http\Request $request) {
    $q = trim((string) $request->query('q', ''));
    if (strlen($q) < 2) {
        return response()->json([]);
    }
    $results = \App\Models\Company\CompanyModel::query()
        ->select(['company_name', 'address'])
        ->where('is_verified', true)
        ->whereNotNull('company_name')
        ->whereRaw("TRIM(company_name) <> ''")
        ->where('company_name', 'like', '%' . $q . '%')
        ->orderBy('company_name')
        ->limit(10)
        ->get();
    $seen = [];
    $companies = [];
    foreach ($results as $row) {
        $key = strtolower(trim($row->company_name));
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $companies[] = ['company_name' => $row->company_name, 'address' => $row->address];
    }
    return response()->json($companies);
});

Route::get('/{slug}/register-event', [EventsRegisterController::class, 'multiple']);
Route::post('/payment-multiple', [EventsPaymentController::class, 'payment_multiple']);

Route::get('/{slug}/register-event/sponsor', [SponsorController::class, 'sponsor']);
Route::get('/interview-schedule/sponsor', [SponsorInterviewScheduleController::class, 'create'])->name('sponsor.interview-schedule.create');
Route::get('/interview-schedule/sponsor/booked-slots', [SponsorInterviewScheduleController::class, 'bookedSlots'])->name('sponsor.interview-schedule.booked-slots');
Route::post('/interview-schedule/sponsor', [SponsorInterviewScheduleController::class, 'store'])->name('sponsor.interview-schedule.store');
Route::post('/regis-sponsor', [SponsorController::class, 'register_sponsor']);
Route::get('/sponsor/{id}', [SponsorController::class, 'show_sponsor']);

// Route::post('/regis-multiple', [EventController::class, 'register_multiple']);
// Route::post('/register/email', [FormMemberController::class, 'check_email']);

Route::get('imc-scholarship-form', [ScholarshipController::class, 'index']);
Route::post('imc-scholarship-form', [ScholarshipController::class, 'store'])->name('scholarship.store');

Route::post('checkMember/{email}', [UsersController::class, 'checkMember'])->withoutMiddleware('auth');

Auth::routes([
    'login'    => false, // Disabled — admin login via /admin/login
    'register' => false,
    'reset' => true,
    'verify' => false,
]);

Route::get('login', function () {
    return redirect()->route('cms.login');
})->name('login');

// CMS Login (separate from user login)
Route::get('admin/login', [\App\Http\Controllers\Auth\CmsLoginController::class, 'showLoginForm'])->name('cms.login');
Route::post('admin/login', [\App\Http\Controllers\Auth\CmsLoginController::class, 'login'])->name('cms.login.submit');
Route::get('admin/login/otp', [\App\Http\Controllers\Auth\CmsLoginController::class, 'showOtp'])->name('cms.login.otp');
Route::post('admin/login/otp', [\App\Http\Controllers\Auth\CmsLoginController::class, 'verifyOtp'])->name('cms.login.otp.verify');
Route::post('admin/login/otp/resend', [\App\Http\Controllers\Auth\CmsLoginController::class, 'resendOtp'])->name('cms.login.otp.resend');
Route::post('admin/logout', [\App\Http\Controllers\Auth\CmsLoginController::class, 'logout'])->name('cms.logout');

Route::prefix('admin')->middleware(['cms_auth'])->group(function () {
    Route::prefix('users_log')->name('users_log.')
        ->where(['admin' => '[0-9]+', 'menu' => '[a-zA-Z0-9_-]+'])->group(function () {
            Route::get('/', [CmsUserLogController::class, 'index'])->name('index');
            Route::get('/export', [CmsUserLogController::class, 'export'])->name('export');
            Route::get('/{admin}/{menu}', [CmsUserLogController::class, 'show'])->name('show');
            Route::get('/{admin}/{menu}/export', [CmsUserLogController::class, 'export'])->name('detail.export');
        });

    Route::get('event-questions', [\App\Http\Controllers\Admin\EventQuestionController::class, 'index'])->name('admin.event-questions.index');
    Route::get('member-surveys', [MemberSurveyResponseController::class, 'index'])->name('admin.member-surveys.index');
    Route::get('member-surveys/{memberSurvey}', [MemberSurveyResponseController::class, 'show'])->name('admin.member-surveys.show');
    Route::get('sponsor-surveys', [\App\Http\Controllers\Admin\SponsorSurveyResponseController::class, 'index'])->name('admin.sponsor-surveys.index');
    Route::get('sponsor-surveys/{sponsorSurvey}', [\App\Http\Controllers\Admin\SponsorSurveyResponseController::class, 'show'])->whereNumber('sponsorSurvey')->name('admin.sponsor-surveys.show');
    Route::get('event-surveys', [\App\Http\Controllers\Admin\EventSurveyResponseController::class, 'index'])->name('admin.event-surveys.index');
    Route::get('event-surveys/export', [\App\Http\Controllers\Admin\EventSurveyResponseController::class, 'export'])->name('admin.event-surveys.export');
    Route::get('event-surveys/{eventSurvey}', [\App\Http\Controllers\Admin\EventSurveyResponseController::class, 'show'])->whereNumber('eventSurvey')->name('admin.event-surveys.show');
    // Website Analytics (GA4 report of djakarta-miningclub.com, read-only).
    Route::get('website-analytics', [\App\Http\Controllers\Admin\WebsiteAnalyticsController::class, 'index'])->name('admin.website-analytics.index');

    //Notification
    Route::get('notification', [NotificationController::class, 'index'])->name('notification');
    Route::post('notification/add', [NotificationController::class, 'store']);
    Route::post('notification/edit', [NotificationController::class, 'edit']);
    Route::post('notification/delete', [NotificationController::class, 'destroy']);
    Route::get('notification/users', [NotificationController::class, 'users']);

    Route::get('/email-management', [EmailController::class, 'index'])->name('email.index');
    Route::post('/email/send', [EmailController::class, 'sendEmail'])->name('email.send');
    Route::get('/email/detailAjax/{messageId}', [EmailController::class, 'detailAjax'])->name('email.detailAjax');
    Route::get('email/refresh', [EmailController::class, 'refreshInbox'])->name('email.refresh');
    Route::post('/email/delete', [EmailController::class, 'deleteEmails'])->name('email.delete');


    Route::get('/special-event', [SpecialEventController::class, 'index'])->name('special-event');
    Route::post('/special-event', [SpecialEventController::class, 'request']);
    Route::get('sponsors/download-annual-report', [SponsorAnnualReportController::class, 'download'])
        ->name('sponsors.downloadAnnualReport');
    Route::get('sponsors/annual-report', [SponsorAnnualReportController::class, 'index'])
        ->name('sponsors.annual-report');
    Route::get('sponsors/nearing-contract', [SponsorController::class, 'nearingContract'])
        ->name('sponsors.nearing-contract');
    Route::get('sponsors/contact-directory', [SponsorContactDirectoryController::class, 'index'])
        ->name('sponsors.contact-directory');
    Route::get('sponsors/contact-directory/export', [SponsorContactDirectoryController::class, 'export'])
        ->name('sponsors.contact-directory.export');
    Route::post('sponsors/contact-directory', [SponsorContactDirectoryController::class, 'store'])->name('sponsors.contact-directory.store');
    Route::delete('sponsors/contact-directory', [SponsorContactDirectoryController::class, 'destroy'])->name('sponsors.contact-directory.destroy');
    Route::post('sponsors/contact-directory/roles', [SponsorContactDirectoryController::class, 'addRoles'])->name('sponsors.contact-directory.roles');
    Route::post('sponsors/contact-directory/update', [SponsorContactDirectoryController::class, 'update'])
        ->name('sponsors.contact-directory.update');
    Route::get('sponsors/kmk-rate', [SponsorController::class, 'getKmkRate'])
        ->name('sponsors.kmk-rate');
    Route::get('sponsors/next-quotation-number', [SponsorController::class, 'getNextQuotationNumber'])
        ->name('sponsors.next-quotation-number');
    Route::get('sponsors/next-form-number', [SponsorRenewalFormController::class, 'getNextFormNumber'])
        ->name('sponsors.next-form-number');
    Route::get('sponsors/renewal-form-options', [SponsorRenewalFormController::class, 'sponsorOptions'])
        ->name('sponsors.renewal-form.options');
    Route::get('sponsors/export-renewals', [SponsorController::class, 'exportRenewals'])
        ->name('sponsors.exportRenewals');
    Route::get('sponsors/{sponsor}/renewal-form/latest', [SponsorRenewalFormController::class, 'latest'])
        ->name('sponsors.renewal-form.latest');
    Route::post('sponsors/{sponsor}/renewal-form/draft-preview', [SponsorRenewalFormController::class, 'draftPreview'])
        ->name('sponsors.renewal-form.draft-preview');
    Route::get('sponsors/{sponsor}/renewal-form/preview', [SponsorRenewalFormController::class, 'preview'])
        ->name('sponsors.renewal-form.preview');
    Route::get('sponsors/{sponsor}/renewal-form', [SponsorRenewalFormController::class, 'generate'])
        ->name('sponsors.renewal-form');
    Route::post('sponsors/{sponsor}/renewal-form', [SponsorRenewalFormController::class, 'store'])
        ->name('sponsors.renewal-form.store');
    Route::get('sponsors/logs', [SponsorLogController::class, 'index'])
        ->name('sponsors.logs');
    Route::get('sponsors/contract-history', [SponsorContractHistoryController::class, 'index'])
        ->name('sponsors.contract-history');
    Route::patch('sponsors/contract-history/{renewal}', [SponsorContractHistoryController::class, 'update'])
        ->name('sponsors.contract-history.update');
    Route::resource('sponsors', SponsorController::class);
    Route::get('admin/sponsors/export', [SponsorExportController::class, 'export'])->name('sponsors.export');
    Route::get('sponsors-representative-count', [SponsorCountRepresentativeController::class, 'index'])->name('sponsors.representative.index');
    Route::post('sponsors-representative-count/add-to-event', [SponsorCountRepresentativeController::class, 'addMemberToEvent'])->name('sponsors.representative.add_to_event');
    Route::post('sponsors-representative-count/add-new-person', [SponsorCountRepresentativeController::class, 'addNewPersonToEvent'])->name('sponsors.representative.add_new_person');
    Route::post('sponsors-representative-count/{paymentId}/resend-ticket', [SponsorCountRepresentativeController::class, 'resendTicket'])->name('sponsors.representative.resend_ticket');
    Route::resource('advertisement', AdvertisementController::class);
    Route::post('sponsors/update-status/{id}', [SponsorController::class, 'updateStatus']);
    Route::get('sponsors/{sponsor}/edit-contract', [SponsorController::class, 'editContract'])
        ->name('sponsors.edit-contract');
    Route::get('sponsors/{sponsor}/followups', [SponsorFollowupController::class, 'index'])
        ->name('sponsors.followups.index');
    Route::post('sponsors/{sponsor}/followups', [SponsorFollowupController::class, 'store'])
        ->name('sponsors.followups.store');
    Route::post('sponsors/{sponsor}/update-contract', [SponsorController::class, 'updateContract'])
        ->name('sponsors.update-contract');
    Route::post('sponsors/{sponsor}/mark-not-renewed', [SponsorController::class, 'markNotRenewed'])
        ->name('sponsors.markNotRenewed');


    Route::get('sponsor-engagement', [SocialMediaEngagementController::class, 'index'])
        ->name('sponsor-engagement.index');
    Route::get('sponsor-engagement/create', [SocialMediaEngagementController::class, 'create'])
        ->name('sponsor-engagement.create');
    Route::post('sponsor-engagement', [SocialMediaEngagementController::class, 'store'])
        ->name('sponsor-engagement.store');

    Route::get('sponsor/benefits', [SponsorBenefitController::class, 'index'])
        ->name('sponsors.benefit.index');

    Route::get('sponsors/{sponsor}/benefits', [SponsorBenefitController::class, 'detail'])
        ->name('sponsors.benefit.detail');

    Route::post('admin/sponsors/benefits/{benefitUsage}/mark-used', [SponsorBenefitController::class, 'markUsed'])
        ->name('sponsors.benefit.markUsed');
    Route::post('sponsors/benefits/{usageId}/marks', [SponsorBenefitController::class, 'addMark'])
        ->name('sponsors.benefit.addMark');
    Route::delete('sponsors/benefits/marks/{markId}', [SponsorBenefitController::class, 'removeMark'])
        ->name('sponsors.benefit.removeMark');

    Route::post('sponsors-address/geocode', [SponsorAddressController::class, 'geocode'])->name('sponsors-address.geocode');
    Route::resource('sponsors-address', SponsorAddressController::class);
    Route::get('sponsors-representative/{$id}', [SponsorRepresentativeController::class, 'show'])->name('sponsors-representative.show');
    // 1) Tampilkan daftar sponsor representative berdasarkan sponsor_id
    Route::get('sponsors-representative/{sponsor_id}', [SponsorRepresentativeController::class, 'show'])
        ->name('sponsorRepresentative.showBySponsor');

    // 2) Simpan data baru (Create)
    Route::post('sponsors-representative', [SponsorRepresentativeController::class, 'store'])
        ->name('sponsorRepresentative.store');

    // 3) Tampilkan form edit data tertentu (berdasarkan id)
    Route::get('sponsors-representative/{id}/edit', [SponsorRepresentativeController::class, 'edit'])
        ->name('sponsorRepresentative.edit');

    // 4) Update data tertentu (berdasarkan id)
    Route::put('sponsors-representative/{id}', [SponsorRepresentativeController::class, 'update'])
        ->name('sponsorRepresentative.update');

    // 5) Hapus data tertentu (berdasarkan id)
    Route::delete('sponsors-representative/{id}', [SponsorRepresentativeController::class, 'destroy'])
        ->name('sponsorRepresentative.destroy');
    Route::resource('sponsors-advertising', SponsorAdvertisingController::class);
    Route::resource('photos-videos-activity', SponsorPhotosVideosActivityController::class);

    Route::resource('digital-edition', DigitalEditionController::class);

    Route::get('home', [App\Http\Controllers\Admin\HomeController::class, 'index'])->name('home');

    Route::get('payment', [PaymentController::class, 'index'])->name('payment');

    Route::get('/events-sementara', [EventController::class, 'sementara'])->name('events-sementara');

    // Events List
    Route::get('/events', [EventController::class, 'index'])->name('events');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::get('/events/edit/{id}', [EventController::class, 'edit'])->name('events.edit');
    Route::post('/events/update', [EventController::class, 'update'])->name('events.update');
    Route::post('events/store', [EventController::class, 'store'])->name('events.store');
    Route::post('/events/delete', [EventController::class, 'destroy']);
    // Events Detail
    Route::get('/events/{slug}/detail', [EventsDetailController::class, 'detail'])->name('events-details');
    Route::get('/events/{slug}/detail/export', [EventsDetailController::class, 'exportExcel'])->name('events-details-export');
    Route::post('/events/addUser', [EventsDetailController::class, 'add_user'])->name('events.add.user');
    Route::post('/events/addInvitation', [EventsDetailController::class, 'add_invitation'])->name('events.add.invitation');
    Route::post('/events/action', [EventsDetailController::class, 'action']);
    Route::post('/events/invoice', [EventsDetailController::class, 'invoice']);
    Route::post('/events/ticket', [EventsDetailController::class, 'ticket']);
    Route::get('/edit/user/{id}', [UsersController::class, 'editUserEvent']); //Edit user yg di dalam event
    Route::post('remove-participant', [EventsDetailController::class, 'removeParticipant']);
    Route::post('renewal-payment', [PaymentController::class, 'renewal']);
    Route::post('/events/update/user', [EventsDetailController::class, 'editPeserta']);
    Route::post('/events/assign-sponsor', [EventsDetailController::class, 'assignSponsorRepresentative']);
    Route::post('/events/toggle-mining', [EventsDetailController::class, 'toggleMining']);
    Route::post('/events/toggle-membership-prospect', [EventsDetailController::class, 'toggleMembershipProspect']);
    Route::get('/company/lookup', [EventsDetailController::class, 'companyLookup'])->name('company.lookup');


    // Events Detail participant
    Route::get('/events/{slug}/detail-participant', [EventsDetailParticipantController::class, 'detail_participant'])->name('events-details-participant');
    Route::post('/events/confirmation', [EventsDetailParticipantController::class, 'sendParticipant'])->name('events-send-participant');
    // routes/web.php
    Route::post('/events/wa-template', [EventsDetailParticipantController::class, 'generateWaTemplate'])
        ->name('events-generate-wa-template');

    Route::get('financial-reports', [\App\Http\Controllers\Admin\FinancialReportController::class, 'events'])->name('admin.financial_reports.index');
    // Menu Finance "Financial Reports": invoice sponsor + tiket event, Unpaid / Paid per periode.
    Route::get('finance-reports', [\App\Http\Controllers\Admin\FinanceReportController::class, 'index'])->name('admin.finance_reports.index');

    // Invoice Finance — dibayar lewat VA Mandiri (Xendit)
    Route::get('finance-invoices', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'index'])->name('admin.finance_invoices.index');
    Route::get('finance-invoices/create', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'create'])->name('admin.finance_invoices.create');
    Route::post('finance-invoices', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'store'])->name('admin.finance_invoices.store');
    Route::get('finance-invoices/sponsors/{id}', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'sponsorData'])->name('admin.finance_invoices.sponsor_data');
    Route::get('finance-invoices/events/{id}/tickets', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'eventTickets'])->name('admin.finance_invoices.event_tickets');
    Route::get('finance-invoices/{id}', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'show'])->name('admin.finance_invoices.show');
    Route::get('finance-invoices/{id}/pdf', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'pdf'])->name('admin.finance_invoices.pdf');
    Route::post('finance-invoices/{id}/send-email', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'sendEmail'])->name('admin.finance_invoices.send_email');
    Route::post('finance-invoices/{id}/regenerate-va', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'regenerateVa'])->name('admin.finance_invoices.regenerate_va');
    Route::post('finance-invoices/{id}/cancel', [\App\Http\Controllers\Admin\FinanceInvoiceController::class, 'cancel'])->name('admin.finance_invoices.cancel');

    Route::get('/events/{slug}/financial-report', [\App\Http\Controllers\Admin\FinancialReportController::class, 'index'])
        ->name('events-financial-report');

    Route::get('/events/{slug}/financial-report/excel', [\App\Http\Controllers\Admin\FinancialReportController::class, 'exportExcel'])
        ->name('events-financial-report-excel');

    Route::get('/events/{slug}/financial-report/pdf', [\App\Http\Controllers\Admin\FinancialReportController::class, 'exportPdf'])
        ->name('events-financial-report-pdf');

    //Events Category
    Route::get('/events/category', [EventCategoryController::class, 'index'])->name('events.category');
    Route::post('/events/addcategory', [EventCategoryController::class, 'store']);
    Route::post('/events/editcategory', [EventCategoryController::class, 'edit']);
    Route::post('/events/deletecategory', [EventCategoryController::class, 'destroy']);

    //Events tickets
    Route::get('/events/tickets', [EventsTicketController::class, 'index'])->name('events.tickets');
    Route::post('/events-tickets/addcategory', [EventsTicketController::class, 'store']);
    Route::post('/events-tickets/editcategory', [EventsTicketController::class, 'edit']);
    Route::post('/events-tickets/deletecategory', [EventsTicketController::class, 'destroy']);

    Route::get('/events/sponsor', [EventsRegisterSponsorController::class, 'index'])->name('events.sponsor');
    Route::post('/events-sponsor/addeventsponsor', [EventsRegisterSponsorController::class, 'store']);
    Route::post('/events-sponsor/editeventsponsor', [EventsRegisterSponsorController::class, 'edit']);
    Route::post('/events-sponsor/deleteeventsponsor', [EventsRegisterSponsorController::class, 'destroy']);

    //Events Conference
    Route::get('/events/conference', [EventsConferenceController::class, 'index'])->name('events.conference');
    Route::get('/events/conference/create', [EventsConferenceController::class, 'create'])->name('events.conference.create');
    Route::post('/events-conference/addcategory', [EventsConferenceController::class, 'store']);
    Route::post('/events-conference/editcategory', [EventsConferenceController::class, 'edit']);
    Route::post('/events-conference/deletecategory', [EventsConferenceController::class, 'destroy']);


    //Events Highlight
    Route::get('/events/highlight', [EventsHighlightController::class, 'index'])->name('events.highlight');
    Route::post('/events-highlight/addcategory', [EventsHighlightController::class, 'store']);
    Route::post('/events-highlight/editcategory', [EventsHighlightController::class, 'edit']);
    Route::post('/events-highlight/deletecategory', [EventsHighlightController::class, 'destroy']);
    Route::post('/events-highlight/update-sort', [EventsHighlightController::class, 'updateSort']);

    //Events Schedule
    Route::get('/events/schedule', [EventsScheduleController::class, 'index'])->name('events.schedule');
    Route::post('/events-schedule/addcategory', [EventsScheduleController::class, 'store']);
    Route::post('/events-schedule/editcategory', [EventsScheduleController::class, 'edit']);
    Route::post('/events-schedule/deletecategory', [EventsScheduleController::class, 'destroy']);
    Route::post('/events/schedule/movesort', [EventsScheduleController::class, 'moveSort'])->name('events.moveSort');

    //Events Speakers
    Route::resource('events/speakers', EventsSpeakersController::class);

    //Events Rundown
    Route::resource('events/rundown', EventsRundownController::class);

    Route::post('/events-import', [EventController::class, 'import'])->name('events.import');

    Route::get('/news', [NewsController::class, 'index'])->name('news');
    Route::get('/news/create', [NewsController::class, 'create'])->name('news.create');
    Route::post('/news/store', [NewsController::class, 'store'])->name('news.store');
    Route::get('news/{id}/edit', [NewsController::class, 'edit'])->name('news.edit');
    Route::patch('/news/update/{id}', [NewsController::class, 'update'])->name('news.update');
    Route::delete('/news/destroy/{id}', [NewsController::class, 'destroy'])->name('news.destroy');
    // routes/web.php
    Route::post('/ajax/upload-image', [\App\Http\Controllers\Ajax\UploadController::class, 'image'])
        ->name('ajax.image.upload')->middleware('auth');
    Route::post(
        'news-partners/ajax-store',
        [\App\Http\Controllers\Admin\NewsPartnerController::class, 'ajaxStore']
    )->name('news.partners.ajaxStore');
    Route::post(
        'ajax/image-upload',
        [\App\Http\Controllers\Admin\ImageUploadController::class, 'upload']
    )->name('ajax.image.upload');


    Route::post('/editor/upload', [EditorUploadController::class, 'upload'])->name('editor.upload');
    Route::post('/editor/delete', [EditorUploadController::class, 'delete'])->name('editor.delete'); // opsional

    //news Category
    Route::get('news/category', [NewsCategoryController::class, 'index'])->name('news.category');
    Route::post('news/addcategory', [NewsCategoryController::class, 'store']);
    Route::post('news/editcategory', [NewsCategoryController::class, 'edit']);
    Route::post('news/deletecategory', [NewsCategoryController::class, 'destroy']);

    //Videos Highlight
    Route::get('videos', [VideosController::class, 'index'])->name('videos');
    Route::post('videos/addcategory', [VideosController::class, 'store']);
    Route::post('videos/editcategory', [VideosController::class, 'edit']);
    Route::post('videos/deletecategory', [VideosController::class, 'destroy']);

    //Marketing Adds
    Route::get('marketing-ads', [MarketingAdsController::class, 'index'])->name('marketing.ads');
    Route::post('marketing-ads/add', [MarketingAdsController::class, 'store']);
    Route::post('marketing-ads/edit', [MarketingAdsController::class, 'edit']);
    Route::post('marketing-ads/delete', [MarketingAdsController::class, 'destroy']);
    Route::get('marketing-ads/event', [MarketingAdsController::class, 'event']);
    Route::get('marketing-ads/news', [MarketingAdsController::class, 'news']);

    Route::get('program', [ProgramController::class, 'index'])->name('admin.program');
    Route::post('program/store', [ProgramController::class, 'store']);
    Route::post('program/edit', [ProgramController::class, 'edit']);
    Route::post('program/delete', [ProgramController::class, 'destroy']);

    // media
    Route::post('program/upload-images', [ProgramController::class, 'uploadImages']);
    Route::post('program/media/update-sort', [ProgramController::class, 'updateImageSort']);
    Route::post('program/media/delete', [ProgramController::class, 'deleteMedia']);

    // video
    Route::post('program/video', [ProgramController::class, 'upsertVideo']);


    Route::get('users', [UsersController::class, 'index'])->name('users');
    Route::get('users/export', [UsersController::class, 'exportExcel'])->name('users.export.excel');
    Route::post('users', [UsersController::class, 'store'])->name('users.store');
    // routes/web.php (tambahin)
    Route::post('users/{id}/tier', [UsersController::class, 'updateTier'])
        ->name('users.update.tier');
    Route::post('users/{id}/job-tier', [UsersController::class, 'updateJobTier'])
        ->name('users.update.job_tier');
    Route::post('/users-import', [UsersController::class, 'import'])->name('users.import');
    Route::post('/import-mailchimp', [UsersController::class, 'importToMailchimp'])->name('users.import.mailchimp');
    Route::post('users/{id}/verify', [UsersController::class, 'verifyMember'])->name('users.verify');
    Route::post('users/{id}/decline', [UsersController::class, 'declineMember'])->name('users.decline');
    Route::post('users/{id}/deactivate', [UsersController::class, 'deactivateMember'])->name('users.deactivate');
    Route::post('users/{id}/reactivate', [UsersController::class, 'reactivateMember'])->name('users.reactivate');
    Route::post('users/{id}/toggle-two-step', [UsersController::class, 'toggleTwoStep'])->name('users.toggle_two_step');
    Route::get('users/bulk-two-step-import/template', [UsersController::class, 'bulkTwoStepImportTemplate'])->name('users.bulk_two_step_import.template');
    Route::post('users/bulk-two-step-import', [UsersController::class, 'bulkTwoStepImport'])->name('users.bulk_two_step_import');
    // One-off: Import from Data Tampung (upload → preview → chunked commit)
    Route::get('users/tampung-import/template', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'template'])->name('users.tampung_import.template');
    Route::post('users/tampung-import', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'upload'])->name('users.tampung_import.upload');
    Route::get('users/tampung-import/{token}', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'preview'])->where('token', '[0-9a-f\-]{36}')->name('users.tampung_import.preview');
    Route::post('users/tampung-import/{token}/commit', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'commit'])->where('token', '[0-9a-f\-]{36}')->name('users.tampung_import.commit');
    Route::get('users/tampung-import/{token}/report', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'report'])->where('token', '[0-9a-f\-]{36}')->name('users.tampung_import.report');
    Route::get('users/tampung-import/{token}/revert', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'revert'])->where('token', '[0-9a-f\-]{36}')->name('users.tampung_import.revert');
    Route::get('users/tampung-import/{token}/revert/plan', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'revertPlan'])->where('token', '[0-9a-f\-]{36}')->name('users.tampung_import.revert_plan');
    Route::post('users/tampung-import/{token}/revert', [App\Http\Controllers\Admin\MemberTampungImportController::class, 'revertRun'])->where('token', '[0-9a-f\-]{36}')->name('users.tampung_import.revert_run');
    Route::get('users/edit-logs', [UsersController::class, 'editLogs'])->name('admin.user_edit_logs');
    Route::get('users/mailchimp-count', [UsersController::class, 'mailchimpContactCount'])->name('users.mailchimp.count');
    Route::get('users/data', [UsersController::class, 'usersData'])->name('users.data');
    Route::get('users/registration-source-breakdown', [UsersController::class, 'registrationSourceBreakdown'])->name('users.registration_source_breakdown');
    Route::get('users/stats', [UsersController::class, 'stats'])->name('users.stats');
    Route::get('users/company-options', [App\Http\Controllers\Admin\MemberCompanyFilterController::class, 'options'])->name('users.company_options');
    Route::get('users/job-tier-detail',[App\Http\Controllers\Admin\JobTierDetailController::class, 'show'])->name('users.job_tier_detail');
    Route::post('users/{id}/verification/start', [UsersController::class, 'startVerification'])->name('users.verification.start');

    Route::get('company-follow-ups', [MemberCompanyFollowUpController::class, 'index'])->name('admin.member_follow_ups.index');
    Route::post('company-follow-ups', [MemberCompanyFollowUpController::class, 'store'])->name('admin.member_follow_ups.store');
    Route::post('company-follow-ups/{id}/update', [MemberCompanyFollowUpController::class, 'update'])->name('admin.member_follow_ups.update');
    Route::get('company-follow-ups/verified-company', [MemberCompanyFollowUpController::class, 'lookupVerifiedCompany'])->name('admin.member_follow_ups.verified_company');

    Route::get('event-registrants', [EventRegistrantController::class, 'index'])->name('admin.event_registrants.index');
    Route::get('inquiry-database', [ContactInquiryController::class, 'index'])->name('admin.inquiries.index');

    Route::get('leads', [MemberLeadFollowUpController::class, 'index'])->name('admin.member_leads.index');
    Route::post('leads/bulk/follow-up', [MemberLeadBulkController::class, 'followUp'])->name('admin.member_leads.bulk_follow_up');
    Route::post('leads/bulk/temperature', [MemberLeadBulkController::class, 'temperature'])->name('admin.member_leads.bulk_temperature');
    Route::get('leads/export', [MemberLeadFollowUpController::class, 'export'])->name('admin.member_leads.export');
    Route::get('leads/search-members', [MemberLeadFollowUpController::class, 'searchMembers'])->name('admin.member_leads.search_members');
    Route::post('leads', [MemberLeadFollowUpController::class, 'store'])->name('admin.member_leads.store');
    Route::post('leads/{id}/follow-up', [MemberLeadFollowUpController::class, 'logFollowUp'])->name('admin.member_leads.log_follow_up');
    Route::get('leads/{id}/notes', [MemberLeadFollowUpController::class, 'notes'])->name('admin.member_leads.notes');
    Route::post('leads/{id}/notes', [MemberLeadFollowUpController::class, 'storeNote'])->name('admin.member_leads.store_note');
    Route::get('leads/{id}/temperature', [MemberLeadFollowUpController::class, 'temperature'])->name('admin.member_leads.temperature');
    Route::post('leads/{id}/temperature', [MemberLeadFollowUpController::class, 'updateTemperature'])->name('admin.member_leads.update_temperature');
    Route::post('leads/{id}/channel', [MemberLeadFollowUpController::class, 'updateChannel'])->name('admin.member_leads.update_channel');
    Route::post('leads/{id}/result', [MemberLeadFollowUpController::class, 'markResult'])->name('admin.member_leads.mark_result');
    Route::post('leads/{id}/do-not-send', [MemberLeadFollowUpController::class, 'markDoNotSend'])->name('admin.member_leads.do_not_send');

    Route::get('lucky-draw/items', [LuckyDrawItemController::class, 'index'])->name('admin.lucky_draw.items.index');
    Route::post('lucky-draw/items', [LuckyDrawItemController::class, 'store'])->name('admin.lucky_draw.items.store');
    Route::post('lucky-draw/items/quick-batch', [LuckyDrawItemController::class, 'quickBatch'])->name('admin.lucky_draw.items.quick_batch');
    Route::post('lucky-draw/items/{id}/update', [LuckyDrawItemController::class, 'update'])->name('admin.lucky_draw.items.update');
    Route::post('lucky-draw/items/{id}/quick-update', [LuckyDrawItemController::class, 'quickUpdate'])->name('admin.lucky_draw.items.quick_update');
    Route::post('lucky-draw/items/{id}/delete', [LuckyDrawItemController::class, 'destroy'])->name('admin.lucky_draw.items.destroy');

    Route::get('lucky-draw/entries', [LuckyDrawEntryController::class, 'index'])->name('admin.lucky_draw.entries.index');

    // Partnership Event Visitors
    Route::get('partnership-visitors', [PartnershipVisitorDatabaseController::class, 'index'])->name('admin.partnership_visitors.index');
    Route::get('partnership-events', [PartnershipEventVisitorController::class, 'index'])->name('admin.partnership_events.index');
    Route::get('partnership-events/import-template', [PartnershipEventVisitorController::class, 'importTemplate'])->name('admin.partnership_events.import_template');
    Route::get('partnership-events/{slug}', [PartnershipEventVisitorController::class, 'show'])->name('admin.partnership_events.show');
    Route::get('partnership-events/{slug}/export', [PartnershipEventVisitorController::class, 'export'])->name('admin.partnership_events.export');
    Route::post('partnership-events/{slug}/visitors', [PartnershipEventVisitorController::class, 'store'])->name('admin.partnership_events.visitors.store');
    Route::post('partnership-events/{slug}/visitors/{id}/update', [PartnershipEventVisitorController::class, 'update'])->name('admin.partnership_events.visitors.update');
    Route::post('partnership-events/{slug}/visitors/{id}/delete', [PartnershipEventVisitorController::class, 'destroy'])->name('admin.partnership_events.visitors.destroy');
    Route::post('partnership-events/{slug}/visitors/{id}/register-as-member', [PartnershipEventVisitorController::class, 'registerAsMember'])->name('admin.partnership_events.visitors.register_as_member');
    Route::post('partnership-events/{slug}/import', [PartnershipEventVisitorController::class, 'import'])->name('admin.partnership_events.import');
    Route::post('partnership-events/{slug}/toggle-giveaway', [PartnershipEventVisitorController::class, 'toggleGiveaway'])->name('admin.partnership_events.toggle_giveaway');

    // Event & Member Conversion Analytics
    Route::get('event-conversions', [EventConversionController::class, 'index'])->name('admin.event_conversions.index');
    Route::get('event-conversions/diagram', [EventConversionController::class, 'diagram'])->name('admin.event_conversions.diagram');
    Route::get('event-conversions/converted-members', [EventConversionController::class, 'convertedMembersSummary'])->name('admin.event_conversions.converted_members');
    Route::get('event-conversions/registrants', [EventConversionController::class, 'registrantSummary'])->name('admin.event_conversions.registrants');
    Route::get('event-conversions/check-ins', [EventConversionController::class, 'checkInSummary'])->name('admin.event_conversions.check_ins');
    Route::get('event-conversions/booth-visitors', [EventConversionController::class, 'boothVisitorSummary'])->name('admin.event_conversions.booth_visitors');
    Route::get('event-conversions/interest', [EventConversionController::class, 'interestSummary'])->name('admin.event_conversions.interest');
    Route::get('event-conversions/{id}/members', [EventConversionController::class, 'convertedMembers'])->name('admin.event_conversions.members');
    Route::get('event-conversions/export', [EventConversionController::class, 'export'])->name('admin.event_conversions.export');

    // Mailchimp Unsubscribes
    Route::get('mailchimp/unsubscribes', [MailchimpUnsubscribeController::class, 'index'])->name('admin.mailchimp_unsubscribes.index');
    Route::post('mailchimp/unsubscribes/sync/run', [MailchimpUnsubscribeController::class, 'runPendingSync'])->name('admin.mailchimp_unsubscribes.sync.run');
    Route::post('mailchimp/unsubscribes/sync', [MailchimpUnsubscribeController::class, 'requestSync'])->name('admin.mailchimp_unsubscribes.sync');
    Route::get('mailchimp/unsubscribes/export', [MailchimpUnsubscribeController::class, 'export'])->name('admin.mailchimp_unsubscribes.export');
    Route::post('mailchimp/unsubscribes/resubscribe', [MailchimpUnsubscribeController::class, 'resubscribe'])->name('admin.mailchimp_unsubscribes.resubscribe');
    Route::get('mailchimp/unsubscribes/{hash}/activity', [MailchimpUnsubscribeController::class, 'memberActivity'])->name('admin.mailchimp_unsubscribes.activity');

    // Quick Search
    Route::get('quick-search', [App\Http\Controllers\Admin\QuickSearchController::class, 'search'])
        ->name('admin.quick_search');

    // Company Categories
    Route::get('company-categories', [App\Http\Controllers\Admin\CompanyCategoryController::class, 'index'])->name('admin.company_categories.index');
    Route::post('company-categories', [App\Http\Controllers\Admin\CompanyCategoryController::class, 'store'])->name('admin.company_categories.store');
    Route::post('company-categories/{id}/update', [App\Http\Controllers\Admin\CompanyCategoryController::class, 'update'])->name('admin.company_categories.update');
    Route::post('company-categories/{id}/toggle', [App\Http\Controllers\Admin\CompanyCategoryController::class, 'toggleActive'])->name('admin.company_categories.toggle');
    Route::post('company-categories/reorder', [App\Http\Controllers\Admin\CompanyCategoryController::class, 'reorder'])->name('admin.company_categories.reorder');

    // Company Subcategories (hierarki di bawah Company Categories)
    Route::get('company-subcategories', [App\Http\Controllers\Admin\CompanySubcategoryController::class, 'index'])->name('admin.company_subcategories.index');
    Route::post('company-subcategories', [App\Http\Controllers\Admin\CompanySubcategoryController::class, 'store'])->name('admin.company_subcategories.store');
    Route::post('company-subcategories/{id}/update', [App\Http\Controllers\Admin\CompanySubcategoryController::class, 'update'])->name('admin.company_subcategories.update');
    Route::post('company-subcategories/{id}/toggle', [App\Http\Controllers\Admin\CompanySubcategoryController::class, 'toggleActive'])->name('admin.company_subcategories.toggle');

    // Member Sources (link pendaftaran member per event/referral)
    Route::get('member-sources', [App\Http\Controllers\Admin\MemberSourceController::class, 'index'])->name('admin.member_sources.index');
    Route::post('member-sources', [App\Http\Controllers\Admin\MemberSourceController::class, 'store'])->name('admin.member_sources.store');
    Route::post('member-sources/{id}/update', [App\Http\Controllers\Admin\MemberSourceController::class, 'update'])->name('admin.member_sources.update');
    Route::post('member-sources/{id}/toggle', [App\Http\Controllers\Admin\MemberSourceController::class, 'toggleActive'])->name('admin.member_sources.toggle');
    Route::post('member-sources/{id}/delete', [App\Http\Controllers\Admin\MemberSourceController::class, 'destroy'])->name('admin.member_sources.destroy');

    // CMS Users
    Route::post('cms-users/permissions', [App\Http\Controllers\Admin\CmsUsersController::class, 'updatePermissions'])->name('admin.cms_users.permissions');
    Route::get('cms-users', [App\Http\Controllers\Admin\CmsUsersController::class, 'index'])->name('admin.cms_users.index');
    Route::post('cms-users', [App\Http\Controllers\Admin\CmsUsersController::class, 'store'])->name('admin.cms_users.store');
    Route::post('cms-users/{id}/update', [App\Http\Controllers\Admin\CmsUsersController::class, 'update'])->name('admin.cms_users.update');
    Route::post('cms-users/{id}/toggle', [App\Http\Controllers\Admin\CmsUsersController::class, 'toggleActive'])->name('admin.cms_users.toggle');
    Route::delete('cms-users/{id}', [App\Http\Controllers\Admin\CmsUsersController::class, 'destroy'])->name('admin.cms_users.destroy');
    Route::post('users/{id}/update', [UsersController::class, 'updateUser'])->name('users.update');
    Route::get('users/{id}/logs', [UsersController::class, 'userLogs'])->name('users.logs');
    Route::get('member', [UsersController::class, 'member'])->name('members');
    Route::post('member/{id}/export', [UsersController::class, 'export'])->name('admin.member.export');
    Route::get('/master-database', [App\Http\Controllers\Admin\MasterDatabaseController::class, 'index'])
        ->name('admin.master_database.index');
    Route::get('/company-database', [CompanyDatabaseController::class, 'index'])
        ->name('admin.company_database.index');
    Route::get('/company-database/export', [CompanyDatabaseController::class, 'export'])
        ->name('admin.company_database.export');
    Route::post('/company-database/import', [CompanyDatabaseController::class, 'import'])
        ->name('admin.company_database.import');
    Route::get('/company-database/import-template', [CompanyDatabaseController::class, 'downloadTemplate'])
        ->name('admin.company_database.import_template');
    Route::post('/company-database/sync', [CompanyDatabaseController::class, 'sync'])
        ->name('admin.company_database.sync');
    Route::post('/company-database/update', [CompanyDatabaseController::class, 'update'])
        ->name('admin.company_database.update');
    Route::post('/company-database/sync-all', [CompanyDatabaseController::class, 'syncAll'])
        ->name('admin.company_database.sync_all');
    Route::get('/company-database/verified-companies', [CompanyDatabaseController::class, 'verifiedCompanies'])
        ->name('admin.company_database.verified_companies');
    Route::get('/company-database/company-users', [CompanyDatabaseController::class, 'companyUsers'])
        ->name('admin.company_database.company_users');
    Route::get('/company-database/chart-data', [CompanyDatabaseController::class, 'chartData'])
        ->name('admin.company_database.chart_data');
    Route::get('/company-database/category-breakdown', [CompanyDatabaseController::class, 'categoryBreakdown'])
        ->name('admin.company_database.category_breakdown');
    Route::get('/company-database/category-detail', [CompanyDatabaseController::class, 'categoryDetail'])
        ->name('admin.company_database.category_detail');
    Route::get('/company-database/incomplete-detail', [CompanyDatabaseController::class, 'incompleteDetail'])
        ->name('admin.company_database.incomplete_detail');
    Route::get('/company-database/logs', [CompanyDatabaseController::class, 'logs'])
        ->name('admin.company_database.logs');
    Route::get('/interview-schedule/sponsor', [AdminSponsorInterviewScheduleController::class, 'index'])
        ->name('admin.interview-schedule.sponsor.index');

    //Invoice
    Route::get('invoice', [InvoiceController::class, 'index']);
    Route::get('invoice-detail', [InvoiceController::class, 'detail']);

    //Scholarship
    Route::get('/scholarship', [AdminScholarshipController::class, 'index']);


    Route::get('/membership-tier-banners', [MembershipTierBannerController::class, 'index'])->name('membership-tier-banners.index');
    Route::post('/membership-tier-banners', [MembershipTierBannerController::class, 'store'])->name('membership-tier-banners.store');
    Route::put('/membership-tier-banners/{id}', [MembershipTierBannerController::class, 'update'])->name('membership-tier-banners.update');
    Route::delete('/membership-tier-banners/{id}', [MembershipTierBannerController::class, 'destroy'])->name('membership-tier-banners.destroy');

    // Ngrok
    Route::get('ngrok', [\App\Http\Controllers\Admin\NgrokController::class, 'index'])->name('admin.ngrok.index');
    Route::post('ngrok', [\App\Http\Controllers\Admin\NgrokController::class, 'store'])->name('admin.ngrok.store');
    Route::put('ngrok/{id}', [\App\Http\Controllers\Admin\NgrokController::class, 'update'])->name('admin.ngrok.update');
    Route::delete('ngrok/{id}', [\App\Http\Controllers\Admin\NgrokController::class, 'destroy'])->name('admin.ngrok.destroy');

    //Whatsapp Group
    Route::prefix('whatsapp')->group(function () {
        Route::resource('blasting', WhatsappBlastingController::class);
        Route::resource('campaign', WhatsappCampaignController::class);
        Route::resource('db', WhatsappDBController::class);
        Route::resource('sender', WhatsappSenderController::class);
        Route::resource('template', WhatsappTemplateController::class);
    });
});
Route::get('blast', [WhatsappBlastingController::class, 'sendWhatsAppMessagesAsync']);

Route::get('/newsletter/subscribe', [\App\Http\Controllers\NewsletterController::class, 'show'])->name('newsletter.show');
Route::post('/newsletter/subscribe', [\App\Http\Controllers\NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
