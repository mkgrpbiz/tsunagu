<?php

use App\Http\Controllers\Admin\AdminManagerController;
use App\Http\Controllers\Admin\AgencyController;
use App\Http\Controllers\Admin\AppIconController;
use App\Http\Controllers\Admin\BimoniSharePoyLinkController;
use App\Http\Controllers\Admin\BimoniTsunaguLinkController;
use App\Http\Controllers\Admin\AggregateResultController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CollaborationPartnerApplicationController as AdminCollaborationPartnerApplicationController;
use App\Http\Controllers\Admin\CollaborationPartnerController;
use App\Http\Controllers\Admin\CollaborationRewardController;
use App\Http\Controllers\Admin\CompanyProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomeBlockController;
use App\Http\Controllers\Admin\HomePageContentController;
use App\Http\Controllers\Admin\IndustryController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\InternalAgencyController;
use App\Http\Controllers\Admin\LandingPageContentController;
use App\Http\Controllers\Admin\LegalDocumentController as AdminLegalDocumentController;
use App\Http\Controllers\Admin\MysteryShopperLinkController;
use App\Http\Controllers\Admin\NotificationMessageSettingController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ProductMonitorLinkController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\SalesMaterialController;
use App\Http\Controllers\Admin\SharePoyDepositHistoryController;
use App\Http\Controllers\Admin\SharePoyPointController;
use App\Http\Controllers\Admin\SharePoyUserController;
use App\Http\Controllers\Agency\AdditionalInfoController as AgencyAdditionalInfoController;
use App\Http\Controllers\Agency\AuthController as AgencyAuthController;
use App\Http\Controllers\Agency\CollaborationPartnerApplicationController as AgencyCollaborationPartnerApplicationController;
use App\Http\Controllers\Agency\ContractController as AgencyContractController;
use App\Http\Controllers\Agency\HomeController as AgencyHomeController;
use App\Http\Controllers\Agency\InquiryController as AgencyInquiryController;
use App\Http\Controllers\Agency\LineConnectionController as AgencyLineConnectionController;
use App\Http\Controllers\Agency\ProfileController as AgencyProfileController;
use App\Http\Controllers\Agency\ProjectController as AgencyProjectController;
use App\Http\Controllers\Public\AgencyRegistrationController;
use App\Http\Controllers\Public\ApplyController;
use App\Http\Controllers\Public\CompanyProfileController as PublicCompanyProfileController;
use App\Http\Controllers\Public\DownloadController;
use App\Http\Controllers\Public\LegalDocumentController as PublicLegalDocumentController;
use App\Http\Controllers\Public\LineWebhookController;
use App\Models\NotificationMessageSetting;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/agency/register');

// public/manifest.json(静的ファイル)だとXserverのnginx設定でCache-Control: max-age=604800(1週間)が
// 付いてしまい、PWAのstart_url変更などがなかなか端末に反映されない問題があったため、動的ルートにして
// no-cacheを明示する
Route::get('manifest.json', function () {
    return response()->json([
        'name' => 'TSUNAGU Partner Network',
        'short_name' => 'TSUNAGU',
        'start_url' => '/agency',
        'display' => 'standalone',
        'background_color' => '#ffffff',
        'theme_color' => '#2563eb',
        'icons' => [
            ['src' => '/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ],
    ])->header('Cache-Control', 'no-cache, must-revalidate');
})->name('manifest');

Route::view('line/login-complete', 'public.line_login_complete')->name('line.login-complete');

Route::get('apply/oauth-callback', [ApplyController::class, 'oauthCallback'])->name('apply.oauth-callback');

Route::get('apply/{inviteLink:token}', [ApplyController::class, 'show'])->name('apply.show');
Route::post('apply/{inviteLink:token}', [ApplyController::class, 'store'])->name('apply.store');
Route::post('apply/{inviteLink:token}/redirect-to-line', [ApplyController::class, 'redirectToLine'])->name('apply.redirect-to-line');

Route::post('line/webhook', [LineWebhookController::class, 'handle'])->name('line.webhook');

Route::pattern('type', 'terms|privacy|partner_agreement');

Route::get('legal/{type}', [PublicLegalDocumentController::class, 'show'])->name('legal.show');

Route::get('company-profile', [PublicCompanyProfileController::class, 'show'])->name('company-profile.show');

Route::get('sales-materials/{salesMaterial}/download/{filename}', [DownloadController::class, 'salesMaterial'])->name('sales-materials.download')->where('filename', '.*');
Route::get('projects/{project}/sales-material/download/{filename}', [DownloadController::class, 'projectSalesMaterial'])->name('projects.sales-material.download')->where('filename', '.*');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/projects');

        Route::get('profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [AdminProfileController::class, 'update'])->name('profile.update');

        Route::middleware('admin.password_changed')->group(function () {
            Route::resource('admins', AdminManagerController::class)->except('show');
            Route::post('admins/{admin}/reset-password', [AdminManagerController::class, 'resetPassword'])->name('admins.reset-password');

            Route::middleware('menu:dashboard')->group(function () {
                Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
            });

            Route::middleware('menu:categories')->group(function () {
                Route::post('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
                Route::resource('categories', CategoryController::class)->except('show');
            });

            Route::middleware('menu:industries')->group(function () {
                Route::post('industries/reorder', [IndustryController::class, 'reorder'])->name('industries.reorder');
                Route::resource('industries', IndustryController::class)->except('show');
            });

            Route::middleware('menu:projects')->group(function () {
                Route::post('projects/reorder', [ProjectController::class, 'reorder'])->name('projects.reorder');
                Route::post('projects/{project}/duplicate', [ProjectController::class, 'duplicate'])->name('projects.duplicate');
                Route::patch('projects/{project}/status', [ProjectController::class, 'updateStatus'])->name('projects.update-status');
                Route::resource('projects', ProjectController::class)->except('show');
            });

            Route::middleware('menu:agencies')->group(function () {
                Route::patch('agencies/{agency}/status', [AgencyController::class, 'updateStatus'])->name('agencies.update-status');
                Route::patch('agencies/{agency}/collaboration-partner', [AgencyController::class, 'toggleCollaborationPartner'])->name('agencies.toggle-collaboration-partner');
                Route::post('agencies/{agency}/impersonate', [AgencyController::class, 'impersonate'])->name('agencies.impersonate');
                Route::post('agencies/{agency}/reset-password', [AgencyController::class, 'resetPassword'])->name('agencies.reset-password');
                Route::post('agencies-bulk-preview', [AgencyController::class, 'bulkPreview'])->name('agencies.bulk-preview');
                Route::post('agencies-bulk-store', [AgencyController::class, 'bulkStore'])->name('agencies.bulk-store');

                Route::get('agencies-notification-settings', [NotificationMessageSettingController::class, 'edit'])
                    ->name('notification-message-settings.agencies.edit')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_AGENCY_REVIEW);
                Route::put('agencies-notification-settings', [NotificationMessageSettingController::class, 'update'])
                    ->name('notification-message-settings.agencies.update')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_AGENCY_REVIEW);

                Route::get('agencies-line-connected-settings', [NotificationMessageSettingController::class, 'edit'])
                    ->name('notification-message-settings.line-connected.edit')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_LINE_CONNECTED);
                Route::put('agencies-line-connected-settings', [NotificationMessageSettingController::class, 'update'])
                    ->name('notification-message-settings.line-connected.update')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_LINE_CONNECTED);

                Route::resource('agencies', AgencyController::class);
            });

            Route::middleware('menu:collaboration_partners')->group(function () {
                Route::get('collaboration-partners', [CollaborationPartnerController::class, 'index'])->name('collaboration-partners.index');
            });

            Route::middleware('menu:internal_agencies')->group(function () {
                Route::get('internal-agencies', [InternalAgencyController::class, 'index'])->name('internal-agencies.index');
                Route::get('internal-agencies/create', [InternalAgencyController::class, 'create'])->name('internal-agencies.create');
                Route::post('internal-agencies', [InternalAgencyController::class, 'store'])->name('internal-agencies.store');
                Route::get('internal-agencies/{agency}', [InternalAgencyController::class, 'show'])->name('internal-agencies.show');
                Route::patch('internal-agencies/{agency}/toggle', [InternalAgencyController::class, 'toggle'])->name('internal-agencies.toggle');
            });

            Route::middleware('menu:inquiries')->group(function () {
                Route::get('inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
                Route::get('inquiries/deposit-history', [InquiryController::class, 'depositHistory'])->name('inquiries.deposit-history');
                Route::patch('inquiries/deposit-history/{contract}', [InquiryController::class, 'updateDeposit'])->name('inquiries.deposit-history.update');
                Route::delete('inquiries/deposit-history/{contract}', [InquiryController::class, 'destroyDeposit'])->name('inquiries.deposit-history.destroy');
                Route::patch('inquiries/{inquiry}/resend-guidance', [InquiryController::class, 'resendGuidance'])->name('inquiries.resend-guidance');
                Route::post('inquiries/bulk-preview', [InquiryController::class, 'bulkPreview'])->name('inquiries.bulk-preview');
                Route::post('inquiries/bulk-store', [InquiryController::class, 'bulkStore'])->name('inquiries.bulk-store');
                Route::post('inquiries/link-bulk-preview', [InquiryController::class, 'linkBulkPreview'])->name('inquiries.link-bulk-preview');
                Route::post('inquiries/link-bulk-store', [InquiryController::class, 'linkBulkStore'])->name('inquiries.link-bulk-store');
                Route::post('inquiries/no-referral', [InquiryController::class, 'storeNoReferral'])->name('inquiries.no-referral');
                Route::post('inquiries/{inquiry}/link', [InquiryController::class, 'link'])->name('inquiries.link');
            });

            Route::middleware('menu:sharepoy_users')->group(function () {
                Route::get('sharepoy-users', [SharePoyUserController::class, 'index'])->name('sharepoy-users.index');
                Route::get('sharepoy-users/{sharepoyUser}', [SharePoyUserController::class, 'show'])->name('sharepoy-users.show');
                Route::post('sharepoy-users/bulk-preview', [SharePoyUserController::class, 'bulkPreview'])->name('sharepoy-users.bulk-preview');
                Route::post('sharepoy-users/bulk-store', [SharePoyUserController::class, 'bulkStore'])->name('sharepoy-users.bulk-store');
            });

            Route::middleware('menu:bimoni_tsunagu_links')->group(function () {
                Route::get('bimoni-tsunagu-links', [BimoniTsunaguLinkController::class, 'index'])->name('bimoni-tsunagu-links.index');
                Route::post('bimoni-tsunagu-links/bulk-preview', [BimoniTsunaguLinkController::class, 'bulkPreview'])->name('bimoni-tsunagu-links.bulk-preview');
                Route::post('bimoni-tsunagu-links/bulk-store', [BimoniTsunaguLinkController::class, 'bulkStore'])->name('bimoni-tsunagu-links.bulk-store');
            });

            Route::middleware('menu:bimoni_sharepoy_links')->group(function () {
                Route::get('bimoni-sharepoy-links', [BimoniSharePoyLinkController::class, 'index'])->name('bimoni-sharepoy-links.index');
                Route::get('bimoni-sharepoy-links/logs', [BimoniSharePoyLinkController::class, 'logs'])->name('bimoni-sharepoy-links.logs');
                Route::post('bimoni-sharepoy-links/history-confirm', [BimoniSharePoyLinkController::class, 'historyConfirm'])->name('bimoni-sharepoy-links.history-confirm');
                Route::post('bimoni-sharepoy-links/history-execute', [BimoniSharePoyLinkController::class, 'historyExecute'])->name('bimoni-sharepoy-links.history-execute');
                Route::post('bimoni-sharepoy-links/link-confirm', [BimoniSharePoyLinkController::class, 'linkConfirm'])->name('bimoni-sharepoy-links.link-confirm');
                Route::post('bimoni-sharepoy-links/link-execute', [BimoniSharePoyLinkController::class, 'linkExecute'])->name('bimoni-sharepoy-links.link-execute');
            });

            Route::middleware('menu:product_monitor_links')->group(function () {
                Route::get('product-monitor-links', [ProductMonitorLinkController::class, 'index'])->name('product-monitor-links.index');
                Route::post('product-monitor-links/bulk-preview', [ProductMonitorLinkController::class, 'bulkPreview'])->name('product-monitor-links.bulk-preview');
                Route::post('product-monitor-links/bulk-store', [ProductMonitorLinkController::class, 'bulkStore'])->name('product-monitor-links.bulk-store');
            });

            Route::middleware('menu:mystery_shopper_links')->group(function () {
                Route::get('mystery-shopper-links', [MysteryShopperLinkController::class, 'index'])->name('mystery-shopper-links.index');
                Route::post('mystery-shopper-links/bulk-preview', [MysteryShopperLinkController::class, 'bulkPreview'])->name('mystery-shopper-links.bulk-preview');
                Route::post('mystery-shopper-links/bulk-store', [MysteryShopperLinkController::class, 'bulkStore'])->name('mystery-shopper-links.bulk-store');
            });

            Route::middleware('menu:sharepoy_points')->group(function () {
                Route::get('sharepoy-points', [SharePoyPointController::class, 'index'])->name('sharepoy-points.index');
                Route::post('sharepoy-points/store-product-monitor', [SharePoyPointController::class, 'storeProductMonitor'])->name('sharepoy-points.store-product-monitor');
                Route::post('sharepoy-points/store-mystery-shopper', [SharePoyPointController::class, 'storeMysteryShopper'])->name('sharepoy-points.store-mystery-shopper');
            });

            Route::middleware('menu:sharepoy_deposit_history')->group(function () {
                Route::get('sharepoy-deposit-history', [SharePoyDepositHistoryController::class, 'index'])->name('sharepoy-deposit-history.index');
                Route::post('sharepoy-deposit-history/preview', [SharePoyDepositHistoryController::class, 'preview'])->name('sharepoy-deposit-history.preview');
                Route::post('sharepoy-deposit-history/store', [SharePoyDepositHistoryController::class, 'store'])->name('sharepoy-deposit-history.store');
                Route::post('sharepoy-deposit-history/store-history-only', [SharePoyDepositHistoryController::class, 'storeHistoryOnly'])->name('sharepoy-deposit-history.store-history-only');
            });

            Route::middleware('menu:aggregate_results')->group(function () {
                Route::get('aggregate-results', [AggregateResultController::class, 'index'])->name('aggregate-results.index');
                Route::post('aggregate-results/{agency}', [AggregateResultController::class, 'store'])->name('aggregate-results.store');
            });

            Route::middleware('menu:payments')->group(function () {
                Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
                Route::get('payments-export-csv', [PaymentController::class, 'exportCsv'])->name('payments.export-csv');
                Route::patch('payments-reserve-all', [PaymentController::class, 'reserveAllAgencies'])->name('payments.reserve-all-agencies');
                Route::patch('payments-pay-all', [PaymentController::class, 'payAllAgencies'])->name('payments.pay-all-agencies');
                Route::get('payments/{agency}', [PaymentController::class, 'show'])->name('payments.show');
                Route::patch('payments/{agency}/pay-all', [PaymentController::class, 'payAll'])->name('payments.pay-all');
                Route::patch('payments/{agency}/revert-all', [PaymentController::class, 'revertAll'])->name('payments.revert-all');
                Route::patch('payments/{contract}', [PaymentController::class, 'update'])->name('payments.update');
                Route::patch('payments/{contract}/revert', [PaymentController::class, 'revert'])->name('payments.revert');
                Route::patch('payments/referral-commissions/{referralCommission}', [PaymentController::class, 'updateReferralCommission'])->name('payments.referral-commissions.update');
                Route::patch('payments/referral-commissions/{referralCommission}/revert', [PaymentController::class, 'revertReferralCommission'])->name('payments.referral-commissions.revert');
                Route::patch('payments/collaboration-rewards/{collaborationReward}', [PaymentController::class, 'updateCollaborationReward'])->name('payments.collaboration-rewards.update');
                Route::patch('payments/collaboration-rewards/{collaborationReward}/revert', [PaymentController::class, 'revertCollaborationReward'])->name('payments.collaboration-rewards.revert');

                Route::get('payments-notification-settings', [NotificationMessageSettingController::class, 'edit'])
                    ->name('notification-message-settings.payments.edit')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_PAYMENT_COMPLETED);
                Route::put('payments-notification-settings', [NotificationMessageSettingController::class, 'update'])
                    ->name('notification-message-settings.payments.update')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_PAYMENT_COMPLETED);
            });

            Route::middleware('menu:announcements')->group(function () {
                Route::resource('announcements', AnnouncementController::class)->except('show');
            });

            Route::middleware('menu:collaboration_partner_applications')->group(function () {
                Route::get('collaboration-partner-applications', [AdminCollaborationPartnerApplicationController::class, 'index'])->name('collaboration-partner-applications.index');
                Route::get('collaboration-partner-applications/{collaborationPartnerApplication}', [AdminCollaborationPartnerApplicationController::class, 'show'])->name('collaboration-partner-applications.show');
                Route::patch('collaboration-partner-applications/{collaborationPartnerApplication}/status', [AdminCollaborationPartnerApplicationController::class, 'updateStatus'])->name('collaboration-partner-applications.update-status');

                Route::get('collaboration-partner-applications-notification-settings', [NotificationMessageSettingController::class, 'edit'])
                    ->name('notification-message-settings.collaboration-partner-applications.edit')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_COLLABORATION_PARTNER_APPLICATION);
                Route::put('collaboration-partner-applications-notification-settings', [NotificationMessageSettingController::class, 'update'])
                    ->name('notification-message-settings.collaboration-partner-applications.update')
                    ->defaults('feature', NotificationMessageSetting::FEATURE_COLLABORATION_PARTNER_APPLICATION);
            });

            Route::middleware('menu:collaboration_rewards')->group(function () {
                Route::get('collaboration-rewards', [CollaborationRewardController::class, 'index'])->name('collaboration-rewards.index');
                Route::get('collaboration-rewards/{clientName}', [CollaborationRewardController::class, 'show'])->name('collaboration-rewards.show');
                Route::put('collaboration-rewards/{collaborationReward}', [CollaborationRewardController::class, 'update'])->name('collaboration-rewards.update');
            });

            Route::middleware('menu:home')->group(function () {
                Route::post('home-blocks/reorder', [HomeBlockController::class, 'reorder'])->name('home-blocks.reorder');
                Route::resource('home-blocks', HomeBlockController::class)->except('show');

                Route::resource('sales-materials', SalesMaterialController::class)->except('show');

                Route::get('home-content', [HomePageContentController::class, 'edit'])->name('home-content.edit');
                Route::put('home-content', [HomePageContentController::class, 'update'])->name('home-content.update');
            });

            Route::middleware('menu:landing_page_content')->group(function () {
                Route::get('landing-page-content', [LandingPageContentController::class, 'edit'])->name('landing-page-content.edit');
                Route::put('landing-page-content', [LandingPageContentController::class, 'update'])->name('landing-page-content.update');
            });

            Route::middleware('menu:legal_documents')->group(function () {
                Route::get('legal-documents', [AdminLegalDocumentController::class, 'index'])->name('legal-documents.index');
                Route::get('legal-documents/{type}/edit', [AdminLegalDocumentController::class, 'edit'])->name('legal-documents.edit');
                Route::put('legal-documents/{type}', [AdminLegalDocumentController::class, 'update'])->name('legal-documents.update');
                Route::get('legal-documents/{type}/history', [AdminLegalDocumentController::class, 'history'])->name('legal-documents.history');
            });

            Route::middleware('menu:company_profile')->group(function () {
                Route::get('company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
                Route::put('company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');
            });

            Route::middleware('menu:app_icon')->group(function () {
                Route::get('app-icon', [AppIconController::class, 'edit'])->name('app-icon.edit');
                Route::put('app-icon', [AppIconController::class, 'update'])->name('app-icon.update');
            });
        });
    });
});

Route::prefix('agency')->name('agency.')->group(function () {
    Route::get('login', [AgencyAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AgencyAuthController::class, 'login'])->name('login.attempt');

    Route::get('register', [AgencyRegistrationController::class, 'landing'])->name('register');
    Route::get('register/form', [AgencyRegistrationController::class, 'form'])->name('register.form');
    Route::post('register/form', [AgencyRegistrationController::class, 'store'])->name('register.store');

    // LINEアプリ内ブラウザ経由だと元のログインセッションが引き継がれないことがあるため、
    // このコールバックはstateに埋め込んだagency_idだけを頼りにパートナーを特定する未ログイン専用エンドポイント
    Route::get('line-connection/oauth-callback', [AgencyLineConnectionController::class, 'oauthCallback'])->name('line-connection.oauth-callback');

    Route::middleware('auth:agency')->group(function () {
        Route::post('logout', [AgencyAuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/agency/home');

        Route::get('profile', [AgencyProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [AgencyProfileController::class, 'update'])->name('profile.update');

        Route::get('line-connection', [AgencyLineConnectionController::class, 'edit'])->name('line-connection.edit');
        Route::put('line-connection/preferences', [AgencyLineConnectionController::class, 'updatePreferences'])->name('line-connection.preferences.update');
        Route::delete('line-connection', [AgencyLineConnectionController::class, 'destroy'])->name('line-connection.destroy');

        Route::middleware('agency.password_changed')->group(function () {
            Route::get('home', [AgencyHomeController::class, 'index'])->name('home');

            Route::get('additional-info', [AgencyAdditionalInfoController::class, 'edit'])->name('additional-info.edit');
            Route::put('additional-info', [AgencyAdditionalInfoController::class, 'update'])->name('additional-info.update');

            Route::middleware(['agency.approved', 'agency.consents_submitted', 'agency.line_connected'])->group(function () {
                Route::get('projects', [AgencyProjectController::class, 'index'])->name('projects.index');
                Route::get('projects/categories/{category}', [AgencyProjectController::class, 'category'])->name('projects.category');
                Route::get('projects/categories/{category}/industries/{industry}', [AgencyProjectController::class, 'industry'])->name('projects.industry');
                Route::get('inquiries', [AgencyInquiryController::class, 'index'])->name('inquiries.index');
                Route::get('contracts', [AgencyContractController::class, 'index'])->name('contracts.index');
                Route::get('contracts/statement', [AgencyContractController::class, 'downloadStatement'])->name('contracts.statement');

                Route::get('collaboration-partner-applications/create', [AgencyCollaborationPartnerApplicationController::class, 'create'])->name('collaboration-partner-applications.create');
                Route::post('collaboration-partner-applications', [AgencyCollaborationPartnerApplicationController::class, 'store'])->name('collaboration-partner-applications.store');
            });
        });
    });
});
