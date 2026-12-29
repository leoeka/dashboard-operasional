<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\AiWorkspaceController;
use App\Http\Controllers\ClientWebsiteController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\RenewalApprovalController;
use App\Http\Controllers\RenewalCaseController;
use App\Http\Controllers\RenewalController;
use App\Http\Controllers\SeoArticleController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\UptimeController;
use App\Http\Controllers\SeoBacklinkController;
use App\Http\Controllers\SeoContentBriefController;
use App\Http\Controllers\SeoUrlAnalysisController;
use App\Http\Controllers\requestOrderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FinanceSubscriptionController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MockupCandidateController;
use App\Http\Controllers\ClientProposalController;
use App\Http\Controllers\WpBuildController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\InstagramCleanupController;
use App\Http\Controllers\InstagramCommentsController;
use App\Http\Controllers\InstagramCompetitorController;
use App\Http\Controllers\InstagramMessagesController;
use App\Http\Controllers\InstagramConnectController;
use App\Http\Controllers\InstagramPublishController;
use App\Http\Controllers\InstagramQualityController;
use App\Http\Controllers\InstagramStudioController;

/*
|--------------------------------------------------------------------------
| Web Routes - SiteFlow
|--------------------------------------------------------------------------
| Mengikuti struktur sidebar:
| Dashboard, Request Project, Proposal AI, Mockup AI, Website Generator,
| Projects, AI Workspace, QA, Reports, Settings
*/
// Halaman publik (tanpa login): dibutuhkan Google, Meta, dan TikTok untuk verifikasi app.
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');
Route::view('/syarat-layanan', 'legal.terms')->name('legal.terms');

Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');


    // 2. CRM
    // 1. Route Statis & Form (Taruh Paling Atas)
    Route::get('/clients/view', [RequestOrderController::class, 'clients'])->name('pages.crm');
    Route::get('/clients/create', [RequestOrderController::class, 'create'])->name('pages.request');
    Route::post('/clients', [RequestOrderController::class, 'store'])->name('clients.store');

    Route::get('/seo-analysis', [SeoUrlAnalysisController::class, 'create'])->name('pages.seo-analysis');
    Route::post('/seo-analysis', [SeoUrlAnalysisController::class, 'analyze'])->name('pages.seo-analysis.analyze');
    Route::get('/periode', [\App\Http\Controllers\PeriodController::class, 'update'])->name('period.update');
    Route::post('/projects/{project}/pindah-ke-kompetitor', [SeoUrlAnalysisController::class, 'moveToCompetitor'])->name('pages.projects.move-to-competitor');

    // 2. Route Dynamic Parameter (Taruh Paling Bawah)
    Route::get('/clients/{client}', [RequestOrderController::class, 'clientView'])->name('pages.crm-view');


    // 3. Project
    Route::get('/projects', [ProjectController::class, 'index'])->name('pages.projects');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('pages.projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('pages.projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('pages.projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('pages.projects.destroy');
    Route::post('/projects/{project}/files', [ProjectController::class, 'storeFile'])->name('pages.projects.files.store');
    Route::delete('/projects/{project}/files/{file}', [ProjectController::class, 'destroyFile'])->name('pages.projects.files.destroy');
    Route::post('/projects/{project}/design-reference', [ProjectController::class, 'storeReference'])->name('pages.projects.reference.store');

    // 5. AI Workspace
    Route::get('/project-workspace', [AiWorkspaceController::class, 'aiWorkspace'])->name('pages.project-workspace');
    Route::get('/workshop', [AiWorkspaceController::class, 'proposalWorkshop'])->name('pages.workshop');
    Route::post('/projects/{project}/analyze-seo-backlink', [SeoBacklinkController::class, 'analyzeSeoBacklink'])
        ->name('pages.projects.seo-backlink.analyze');
    Route::get('/projects/{project}/analyze-seo-backlink/status', [SeoBacklinkController::class, 'seoBacklinkStatus'])
        ->name('pages.projects.seo-backlink.status');
    Route::post('/seo-backlink/preview/analyze', [SeoBacklinkController::class, 'analyzeSeoBacklinkPreview'])
        ->name('pages.seo-backlink.preview.analyze');
    Route::get('/seo-backlink/preview/status', [SeoBacklinkController::class, 'seoBacklinkPreviewStatus'])
        ->name('pages.seo-backlink.preview.status');
    Route::post('/projects/{project}/pagespeed/analyze', [SeoBacklinkController::class, 'analyzePageSpeed'])
        ->name('pages.projects.pagespeed.analyze');
    Route::get('/projects/{project}/pagespeed/status', [SeoBacklinkController::class, 'pageSpeedStatus'])
        ->name('pages.projects.pagespeed.status');
    Route::post('/projects/{project}/ai-crawler-access/analyze', [SeoBacklinkController::class, 'analyzeAiCrawlerAccess'])
        ->name('pages.projects.ai-crawler-access.analyze');
    Route::get('/projects/{project}/ai-crawler-access/status', [SeoBacklinkController::class, 'aiCrawlerAccessStatus'])
        ->name('pages.projects.ai-crawler-access.status');
    Route::post('/projects/{project}/structured-data/analyze', [SeoBacklinkController::class, 'analyzeStructuredData'])
        ->name('pages.projects.structured-data.analyze');
    Route::get('/projects/{project}/structured-data/status', [SeoBacklinkController::class, 'structuredDataStatus'])
        ->name('pages.projects.structured-data.status');
    Route::post('/projects/{project}/ctr-gap/analyze', [SeoBacklinkController::class, 'analyzeCtrGap'])
        ->name('pages.projects.ctr-gap.analyze');
    Route::get('/projects/{project}/ctr-gap/status', [SeoBacklinkController::class, 'ctrGapStatus'])
        ->name('pages.projects.ctr-gap.status');
    Route::get('/projects/{project}/sxo-scorecard', [SeoBacklinkController::class, 'sxoScorecard'])
        ->name('pages.projects.sxo-scorecard');
    Route::post('/projects/{project}/onpage-audit/analyze', [SeoBacklinkController::class, 'analyzeOnPage'])
        ->name('pages.projects.onpage-audit.analyze');
    Route::get('/projects/{project}/onpage-audit/status', [SeoBacklinkController::class, 'onPageStatus'])
        ->name('pages.projects.onpage-audit.status');
    Route::post('/projects/{project}/technical-seo/analyze', [SeoBacklinkController::class, 'analyzeTechnicalSeo'])
        ->name('pages.projects.technical-seo.analyze');
    Route::get('/projects/{project}/technical-seo/status', [SeoBacklinkController::class, 'technicalSeoStatus'])
        ->name('pages.projects.technical-seo.status');
    Route::post('/projects/{project}/content-extractability/analyze', [SeoBacklinkController::class, 'analyzeContentExtractability'])
        ->name('pages.projects.content-extractability.analyze');
    Route::get('/projects/{project}/content-extractability/status', [SeoBacklinkController::class, 'contentExtractabilityStatus'])
        ->name('pages.projects.content-extractability.status');
    Route::post('/projects/{project}/aeo/analyze', [SeoBacklinkController::class, 'analyzeAeo'])
        ->name('pages.projects.aeo.analyze');
    Route::get('/projects/{project}/aeo/status', [SeoBacklinkController::class, 'aeoStatus'])
        ->name('pages.projects.aeo.status');
    Route::get('/projects/{project}/seo-sxo-geo/report/download', [SeoBacklinkController::class, 'downloadSeoSxoGeoReport'])
        ->name('pages.projects.seo-sxo-geo.report.download');
    Route::post('/projects/{project}/search-console/analyze', [SeoBacklinkController::class, 'analyzeSearchConsole'])
        ->name('pages.projects.search-console.analyze');
    Route::post('/projects/{project}/ga4/analyze', [SeoBacklinkController::class, 'analyzeGoogleAnalytics'])
        ->name('pages.projects.ga4.analyze');
    Route::get('/projects/{project}/seo-backlink/report/download', [SeoBacklinkController::class, 'downloadSeoBacklinkReport'])
        ->name('pages.projects.seo-backlink.report.download');
    Route::get('/projects/{project}/seo-analysis/report/download', [SeoBacklinkController::class, 'downloadSeoAnalysisReport'])
        ->name('pages.projects.seo-analysis.report.download');
    Route::post('/projects/{project}/seo-analysis/semrush', [SeoBacklinkController::class, 'saveSemrushReport'])
        ->name('pages.projects.seo-analysis.semrush.store');
    Route::post('/projects/{project}/competitor-pagespeed/analyze', [SeoBacklinkController::class, 'analyzeCompetitorPageSpeed'])
        ->name('pages.projects.competitor-pagespeed.analyze');
    Route::get('/projects/{project}/competitor-pagespeed/status', [SeoBacklinkController::class, 'competitorPageSpeedStatus'])
        ->name('pages.projects.competitor-pagespeed.status');
    Route::post('/projects/{project}/manual-screenshot', [SeoBacklinkController::class, 'uploadManualScreenshot'])
        ->name('pages.projects.manual-screenshot.store');
    Route::delete('/projects/{project}/manual-screenshot', [SeoBacklinkController::class, 'deleteManualScreenshot'])
        ->name('pages.projects.manual-screenshot.destroy');
    Route::get('/projects/{project}/seo-proposal/download', [SeoBacklinkController::class, 'downloadSeoProposal'])
        ->name('pages.projects.seo-proposal.download');
    Route::post('/projects/{project}/competitors/select', [SeoBacklinkController::class, 'selectCompetitors'])
        ->name('pages.projects.competitors.select');
    Route::post('/projects/{project}/keywords/select', [SeoBacklinkController::class, 'selectKeywords'])
        ->name('pages.projects.keywords.select');

    // Mockup pipeline — gerbang tim di Workspace. Generate berat lewat antrean.
    Route::get('/projects/{project}/mockup-status', [MockupCandidateController::class, 'status'])
        ->name('pages.projects.mockup.status');
    Route::post('/projects/{project}/mockup-candidates', [MockupCandidateController::class, 'store'])
        ->name('pages.projects.mockup.store');
    Route::post('/projects/{project}/mockup-candidates/{candidate}/regenerate', [MockupCandidateController::class, 'regenerate'])
        ->name('pages.projects.mockup.regenerate');
    Route::post('/projects/{project}/mockup-candidates/regenerate-all', [MockupCandidateController::class, 'regenerateAll'])
        ->name('pages.projects.mockup.regenerate-all');
    Route::post('/projects/{project}/mockup-candidates/approve', [MockupCandidateController::class, 'approve'])
        ->name('pages.projects.mockup.approve');
    Route::get('/mockup-candidates/{candidate}/preview.png', [MockupCandidateController::class, 'preview'])
        ->name('pages.projects.mockup.preview');
    Route::get('/mockup-candidates/{candidate}/preview-live', [MockupCandidateController::class, 'previewLive'])
        ->name('pages.projects.mockup.preview-live');
    Route::get('/mockup-candidates/{candidate}/pratinjau', [MockupCandidateController::class, 'previewSite'])
        ->name('pages.projects.mockup.preview-site');

    // Proposal PDF untuk klien — dirakit dari tiga kandidat yang disetujui tim.
    Route::post('/projects/{project}/proposals', [ClientProposalController::class, 'store'])
        ->name('pages.projects.proposals.store');
    Route::get('/projects/{project}/proposals/{proposal}/download', [ClientProposalController::class, 'download'])
        ->name('pages.projects.proposals.download');

    // Pilihan klien (tim mencatat dari PDF yang dikembalikan) + kunci build.
    Route::post('/projects/{project}/proposals/{proposal}/chosen-candidate/{candidate}', [ClientProposalController::class, 'choose'])
        ->name('pages.projects.proposals.choose');
    Route::post('/projects/{project}/builds', [WpBuildController::class, 'store'])
        ->name('pages.projects.builds.store');
    Route::get('/projects/{project}/builds/{build}/download', [WpBuildController::class, 'download'])
        ->name('pages.projects.builds.download');

    // 7. Finance
    // A reminder workspace, not a cash book: payments are settled outside this
    // system. The page reads; the writes are the renewal engine's own reminder
    // retry, the settlement marker below, and the invoice actions.
    // Instagram Studio (tahap 1): profil brand, konten dengan Claude, rencana mingguan.
    Route::prefix('instagram')->name('instagram.')->scopeBindings()->controller(InstagramStudioController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/brands/create', 'createBrand')->name('brands.create');
        Route::post('/brands', 'storeBrand')->name('brands.store');
        Route::get('/brands/{brand}', 'showBrand')->name('brands.show');
        Route::get('/brands/{brand}/edit', 'editBrand')->name('brands.edit');
        Route::put('/brands/{brand}', 'updateBrand')->name('brands.update');

        Route::post('/brands/{brand}/drafts', 'generateDraft')->name('drafts.generate');
        Route::get('/brands/{brand}/drafts/{draft}', 'showDraft')->name('drafts.show');
        Route::put('/brands/{brand}/drafts/{draft}', 'updateDraft')->name('drafts.update');
        Route::post('/brands/{brand}/drafts/{draft}/approve', 'approveDraft')->name('drafts.approve');
        Route::delete('/brands/{brand}/drafts/{draft}', 'destroyDraft')->name('drafts.destroy');

        Route::post('/brands/{brand}/plans', 'generatePlan')->name('plans.generate');
        Route::get('/brands/{brand}/plans/{plan}', 'showPlan')->name('plans.show');
        Route::put('/brands/{brand}/plans/{plan}', 'updatePlan')->name('plans.update');
        Route::post('/brands/{brand}/plans/{plan}/approve', 'approvePlan')->name('plans.approve');
        Route::post('/brands/{brand}/plans/{plan}/regenerate', 'regeneratePlan')->name('plans.regenerate');
        Route::post('/brands/{brand}/plans/{plan}/days/{day}/draft', 'planDayToDraft')->whereNumber('day')->name('plans.day-to-draft');
        Route::post('/brands/{brand}/plans/{plan}/review', 'reviewPlan')->name('plans.review');
    });

    // Instagram Studio (tahap 2): hubungkan akun lewat Meta (Unified login) dan statistik.
    // Path callback harus sama persis dengan META_REDIRECT_URI.
    Route::prefix('instagram')->name('instagram.')->controller(InstagramConnectController::class)->group(function () {
        Route::get('/callback', 'callback')->name('callback');
        // Redirect URI Threads/TikTok/YouTube: /instagram/kanal/{platform}/callback
        Route::get('/kanal/{platform}/callback', [SocialAccountController::class, 'callback'])->whereIn('platform', ['threads', 'tiktok', 'youtube'])->name('channels.callback');
        Route::get('/brands/{brand}/connect', 'connect')->name('connect');
        Route::post('/brands/{brand}/disconnect', 'disconnect')->name('disconnect');
        Route::get('/brands/{brand}/insights', 'insights')->name('insights');
    });

    // Instagram Studio (tahap 2): posting draf yang disetujui dan kelola komentar.
    Route::prefix('instagram')->name('instagram.')->scopeBindings()->group(function () {
        Route::post('/brands/{brand}/drafts/{draft}/publish', [InstagramPublishController::class, 'publish'])->name('drafts.publish');
        Route::post('/brands/{brand}/drafts/{draft}/publish/retry', [InstagramPublishController::class, 'retry'])->name('drafts.publish.retry');
        Route::post('/brands/{brand}/drafts/{draft}/publish/cancel', [InstagramPublishController::class, 'cancelSchedule'])->name('drafts.publish.cancel');

        Route::delete('/brands/{brand}', [InstagramCleanupController::class, 'destroyBrand'])->name('brands.destroy');
        Route::delete('/brands/{brand}/plans/{plan}', [InstagramCleanupController::class, 'destroyPlan'])->name('plans.destroy');

        Route::post('/brands/{brand}/drafts/{draft}/hooks/score', [InstagramQualityController::class, 'scoreHooks'])->name('drafts.hooks.score');
        Route::post('/brands/{brand}/drafts/{draft}/caption/check', [InstagramQualityController::class, 'checkCaption'])->name('drafts.caption.check');
        Route::post('/brands/{brand}/insights/analyze', [InstagramQualityController::class, 'analyzePerformance'])->name('insights.analyze');

        Route::get('/brands/{brand}/competitors', [InstagramCompetitorController::class, 'index'])->name('competitors');
        Route::post('/brands/{brand}/competitors', [InstagramCompetitorController::class, 'store'])->name('competitors.store');
        Route::post('/brands/{brand}/competitors/analyze', [InstagramCompetitorController::class, 'analyze'])->name('competitors.analyze');
        Route::post('/brands/{brand}/competitors/{competitor}/refresh', [InstagramCompetitorController::class, 'refresh'])->name('competitors.refresh');
        Route::delete('/brands/{brand}/competitors/{competitor}', [InstagramCompetitorController::class, 'destroy'])->name('competitors.destroy');

        // Kanal posting lain (Facebook, Threads, TikTok, YouTube).
        Route::get('/brands/{brand}/kanal', [SocialAccountController::class, 'index'])->name('channels');
        Route::post('/brands/{brand}/kanal/facebook/pages', [SocialAccountController::class, 'facebookPages'])->name('channels.facebook.pages');
        Route::post('/brands/{brand}/kanal/facebook', [SocialAccountController::class, 'selectFacebookPage'])->name('channels.facebook.select');
        Route::get('/brands/{brand}/kanal/{platform}/connect', [SocialAccountController::class, 'connect'])->whereIn('platform', ['threads', 'tiktok', 'youtube'])->name('channels.connect');
        Route::put('/brands/{brand}/kanal/{socialAccount}', [SocialAccountController::class, 'toggle'])->name('channels.toggle');
        Route::delete('/brands/{brand}/kanal/{socialAccount}', [SocialAccountController::class, 'disconnect'])->name('channels.disconnect');
        Route::post('/brands/{brand}/drafts/{draft}/crosspost/{crosspost}/retry', [SocialAccountController::class, 'retry'])->name('drafts.crosspost.retry');

        Route::get('/brands/{brand}/messages', [InstagramMessagesController::class, 'index'])->name('messages');
        Route::post('/brands/{brand}/messages/send', [InstagramMessagesController::class, 'send'])->name('messages.send');
        Route::post('/brands/{brand}/messages/suggest', [InstagramMessagesController::class, 'suggest'])->name('messages.suggest');

        Route::get('/brands/{brand}/comments', [InstagramCommentsController::class, 'index'])->name('comments');
        Route::post('/brands/{brand}/comments/reply', [InstagramCommentsController::class, 'reply'])->name('comments.reply');
        Route::post('/brands/{brand}/comments/hide', [InstagramCommentsController::class, 'hide'])->name('comments.hide');
        Route::post('/brands/{brand}/comments/delete', [InstagramCommentsController::class, 'destroy'])->name('comments.destroy');
        Route::post('/brands/{brand}/comments/suggest', [InstagramCommentsController::class, 'suggest'])->name('comments.suggest');
    });

    Route::get('/finance', [FinanceController::class, 'index'])->name('pages.finance');

    // Invoice detail. The one thing an operator records here is that a bill
    // chased off-system was paid: a status and a date, never an amount.
    Route::get('/finance/invoices/{invoice}', [\App\Http\Controllers\FinanceInvoiceController::class, 'show'])->name('pages.finance.invoices.show');
    Route::patch('/finance/{invoice}/paid', [InvoiceController::class, 'markPaid'])->name('pages.finance.invoices.paid');
    Route::patch('/finance/{invoice}/unpaid', [InvoiceController::class, 'markUnpaid'])->name('pages.finance.invoices.unpaid');

    // Recurring subscriptions. Status changes only, because a subscription is
    // deleted, because billed invoices point at it. The renewal date is no
    // longer an operator's job: the billing engine rolls it forward on the
    // calendar, whether or not the money has arrived.
    Route::get('/finance/subscriptions/create', [FinanceSubscriptionController::class, 'create'])->name('pages.finance.subscriptions.create');
    Route::post('/finance/subscriptions', [FinanceSubscriptionController::class, 'store'])->name('pages.finance.subscriptions.store');
    Route::get('/finance/subscriptions/{subscription}/edit', [FinanceSubscriptionController::class, 'edit'])->name('pages.finance.subscriptions.edit');
    Route::put('/finance/subscriptions/{subscription}', [FinanceSubscriptionController::class, 'update'])->name('pages.finance.subscriptions.update');
    Route::patch('/finance/subscriptions/{subscription}/status', [FinanceSubscriptionController::class, 'updateStatus'])->name('pages.finance.subscriptions.status');
    Route::post('/finance/reminders/{reminderLog}/retry', [FinanceController::class, 'retryReminder'])->name('pages.finance.reminders.retry');
    Route::delete('/finance/{invoice}', [InvoiceController::class, 'destroy'])->name('pages.finance.destroy');

    // Article SEO Checker: cek artikel sebelum publish, cek kemiripan, brief & outline, riwayat versi.
    Route::prefix('artikel-seo')->name('articles.')->scopeBindings()->group(function () {
        Route::get('/', [SeoArticleController::class, 'index'])->name('index');
        Route::get('/baru', [SeoArticleController::class, 'create'])->name('create');
        Route::post('/', [SeoArticleController::class, 'store'])->name('store');
        Route::post('/ambil-dari-url', [SeoArticleController::class, 'import'])->name('import');
        Route::post('/saran-meta', [SeoArticleController::class, 'suggestMeta'])->name('suggest-meta');

        Route::get('/brief/baru', [SeoContentBriefController::class, 'create'])->name('briefs.create');
        Route::post('/brief', [SeoContentBriefController::class, 'store'])->name('briefs.store');
        Route::get('/brief/{brief}', [SeoContentBriefController::class, 'show'])->name('briefs.show');
        Route::put('/brief/{brief}', [SeoContentBriefController::class, 'update'])->name('briefs.update');
        Route::post('/brief/{brief}/jadikan-artikel', [SeoContentBriefController::class, 'toArticle'])->name('briefs.to-article');
        Route::delete('/brief/{brief}', [SeoContentBriefController::class, 'destroy'])->name('briefs.destroy');

        Route::get('/{article}', [SeoArticleController::class, 'show'])->name('show');
        Route::get('/{article}/edit', [SeoArticleController::class, 'edit'])->name('edit');
        Route::put('/{article}', [SeoArticleController::class, 'update'])->name('update');
        Route::delete('/{article}', [SeoArticleController::class, 'destroy'])->name('destroy');
        Route::post('/{article}/periksa-ulang', [SeoArticleController::class, 'recheck'])->name('recheck');
        Route::post('/{article}/cek-link', [SeoArticleController::class, 'checkLinks'])->name('check-links');
        Route::post('/{article}/cek-kemiripan', [SeoArticleController::class, 'checkSimilarity'])->name('check-similarity');
        Route::get('/{article}/ekspor', [SeoArticleController::class, 'export'])->name('export');
        Route::get('/{article}/versi', [SeoArticleController::class, 'versions'])->name('versions');
        Route::get('/{article}/versi/{version}', [SeoArticleController::class, 'version'])->name('version');
    });

    // Renewal & Maintenance: jatuh tempo, persetujuan email klien, pipeline, aset website, maintenance, uptime/SSL.
    Route::prefix('renewal')->name('renewal.')->group(function () {
        Route::get('/', [RenewalController::class, 'index'])->name('index');
        Route::get('/notifikasi', [RenewalController::class, 'alerts'])->name('alerts');
        Route::post('/notifikasi/baca', [RenewalController::class, 'readAlerts'])->name('alerts.read');

        Route::get('/persetujuan', [RenewalApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/persetujuan/{log}', [RenewalApprovalController::class, 'show'])->name('approvals.show');
        Route::post('/persetujuan/{log}/kirim', [RenewalApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/persetujuan/{log}/batal', [RenewalApprovalController::class, 'reject'])->name('approvals.reject');
        Route::post('/persetujuan/{log}/invoice', [RenewalApprovalController::class, 'saveInvoice'])->name('approvals.invoice');
        Route::get('/invoice/{invoice}/pdf', [RenewalApprovalController::class, 'invoicePdf'])->name('invoice-pdf');

        Route::get('/pipeline', [RenewalCaseController::class, 'index'])->name('cases.index');
        Route::get('/pipeline/{case}', [RenewalCaseController::class, 'show'])->name('cases.show');
        Route::put('/pipeline/{case}', [RenewalCaseController::class, 'update'])->name('cases.update');
        Route::get('/pipeline/{case}/bukti/{event}', [RenewalCaseController::class, 'attachment'])->whereNumber('event')->name('cases.attachment');

        Route::get('/website', [ClientWebsiteController::class, 'index'])->name('websites.index');
        Route::get('/website/baru', [ClientWebsiteController::class, 'create'])->name('websites.create');
        Route::post('/website', [ClientWebsiteController::class, 'store'])->name('websites.store');
        Route::get('/website/{website}', [ClientWebsiteController::class, 'show'])->name('websites.show');
        Route::get('/website/{website}/edit', [ClientWebsiteController::class, 'edit'])->name('websites.edit');
        Route::put('/website/{website}', [ClientWebsiteController::class, 'update'])->name('websites.update');
        Route::delete('/website/{website}', [ClientWebsiteController::class, 'destroy'])->name('websites.destroy');
        Route::post('/website/{website}/jadwal', [ClientWebsiteController::class, 'storeTask'])->name('websites.tasks.store');
        Route::put('/website/{website}/jadwal/{task}', [ClientWebsiteController::class, 'updateTask'])->name('websites.tasks.update');
        Route::delete('/website/{website}/jadwal/{task}', [ClientWebsiteController::class, 'destroyTask'])->name('websites.tasks.destroy');
        Route::post('/website/{website}/cek-uptime', [UptimeController::class, 'check'])->name('websites.check');

        Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance');
        Route::get('/maintenance/ekspor', [MaintenanceController::class, 'export'])->name('maintenance.export');
        Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
        Route::get('/maintenance/{log}', [MaintenanceController::class, 'show'])->name('maintenance.show');
        Route::put('/maintenance/{log}', [MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::get('/maintenance/{log}/lampiran', [MaintenanceController::class, 'attachment'])->name('maintenance.attachment');

        Route::get('/uptime', [UptimeController::class, 'index'])->name('uptime');
    });

    // 9. Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('pages.reports');
    Route::get('/reports/download', [ReportController::class, 'downloadPdf'])->name('pages.reports.download');
    Route::get('/reports/download-excel', [ReportController::class, 'downloadExcel'])->name('pages.reports.download-excel');
   
    // 10. Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/logout', [ProfileController::class, 'logout'])->name('logout');

});

require __DIR__ . '/auth.php';
