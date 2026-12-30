<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\CommunicationController;
use App\Http\Controllers\Api\V1\ComplianceController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\FollowUpController;
use App\Http\Controllers\Api\V1\MatchController;
use App\Http\Controllers\Api\V1\MembershipController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\StaffInvitationController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SuccessStoryController;
use App\Http\Controllers\Api\V1\SuperAdminController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TeamController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Health check
    Route::get('health', fn () => ApiResponse::success([
        'status' => 'ok',
        'service' => config('app.name'),
        'version' => 'v1',
        'timestamp' => now()->toIso8601String(),
    ], 'API is healthy.'))->name('health');

    // Public Auth routes
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth-register')->name('register');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth-login')->name('login');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:auth-password')->name('password.forgot');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-password')->name('password.reset');
        Route::post('otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:auth-otp')->name('otp.send');
        Route::post('otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:auth-otp')->name('otp.verify');
        Route::get('verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::post('resend-verification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.resend');
            Route::get('sessions', [AuthController::class, 'sessions'])->name('sessions.index');
            Route::delete('sessions/{tokenId}', [AuthController::class, 'revokeSession'])->name('sessions.revoke');
        });
    });

    // Public SaaS pricing catalog, demo requests, contact form & staff invitations
    Route::get('public/subscription-plans', [SubscriptionController::class, 'plans'])->name('public.plans');
    Route::post('public/demo-requests', [WebhookController::class, 'submitDemoRequest'])->middleware('throttle:10,1')->name('public.demo-requests');
    Route::post('public/contact', [WebhookController::class, 'submitContactInquiry'])->middleware('throttle:10,1')->name('public.contact');
    Route::get('invitations/{token}', [StaffInvitationController::class, 'show'])->middleware('throttle:20,1')->name('invitations.show');
    Route::post('invitations/{token}/accept', [StaffInvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitations.accept');

    // Signed private file downloads (signature + short TTL enforced; never public unrestricted URLs)
    Route::prefix('files')->name('files.')->middleware('signed')->group(function (): void {
        Route::get('photos/{photo}', [FileController::class, 'photo'])->name('photo');
        Route::get('documents/{document}', [FileController::class, 'document'])->name('document');
        Route::get('bureaus/{bureau}/logo', [FileController::class, 'bureauLogo'])->name('bureau_logo');
    });

    // Signed external webhooks
    Route::prefix('webhooks')->name('webhooks.')->middleware('throttle:webhooks')->group(function (): void {
        Route::get('whatsapp', [WebhookController::class, 'verifyWhatsAppWebhook'])->name('whatsapp.verify');
        Route::post('whatsapp', [WebhookController::class, 'handleWhatsAppWebhook'])->name('whatsapp.handle');
        Route::post('sms', [WebhookController::class, 'handleSmsWebhook'])->name('sms.handle');
        Route::post('payments/{gateway}', [WebhookController::class, 'handlePaymentWebhook'])->name('payments.handle');
    });

    // Authenticated & tenant-resolved APIs
    Route::middleware(['auth:sanctum', 'tenant', 'throttle:api'])->group(function (): void {
        // Notifications (personal) — accepts both POST and PATCH for client ergonomics
        Route::prefix('notifications')->name('notifications.')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::match(['post', 'patch'], 'read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::match(['post', 'patch'], '{notificationId}/read', [NotificationController::class, 'markRead'])->name('read');
        });

        // Unified secure uploads endpoint
        Route::post('uploads', [UploadController::class, 'store'])->middleware('throttle:uploads')->name('uploads.store');

        // Dashboard & Reports
        Route::prefix('reports')->name('reports.')->group(function (): void {
            Route::get('dashboard', [ReportController::class, 'dashboard'])->name('dashboard');
            Route::get('staff-dashboard', [ReportController::class, 'staffDashboard'])->name('staff-dashboard');
            Route::get('activities', [ReportController::class, 'activities'])->name('activities');
        });

        // Clients
        Route::get('clients/export', [ClientController::class, 'export'])->middleware('permission:clients.export')->name('clients.export');
        Route::apiResource('clients', ClientController::class);
        Route::prefix('clients/{client}')->name('clients.')->group(function (): void {
            Route::get('history', [ClientController::class, 'history'])->name('history');
            Route::post('notes', [ClientController::class, 'addNote'])->name('notes.store');
            Route::post('photos', [ClientController::class, 'uploadPhoto'])->middleware('throttle:uploads')->name('photos.store');
            Route::delete('photos/{photo}', [ClientController::class, 'deletePhoto'])->name('photos.destroy');
            Route::post('documents', [ClientController::class, 'uploadDocument'])->middleware('throttle:uploads')->name('documents.store');
            Route::delete('documents/{document}', [ClientController::class, 'deleteDocument'])->name('documents.destroy');
            Route::delete('files/{fileId}', [UploadController::class, 'destroyClientFile'])->name('files.destroy');
            Route::get('matches', [MatchController::class, 'forClient'])->middleware('permission:matches.view')->name('matches.for-client');
        });

        // Matchmaking Engine
        Route::middleware('permission:matches.view')->group(function (): void {
            Route::get('matches/criteria', [MatchController::class, 'criteria'])->name('matches.criteria.index');
            Route::put('matches/criteria', [MatchController::class, 'updateCriteria'])->middleware('permission:matches.criteria.manage')->name('matches.criteria.update');
            Route::post('matches/automatic', [MatchController::class, 'runAutomatic'])->middleware('permission:matches.run')->name('matches.automatic');
            Route::post('matches/manual', [MatchController::class, 'storeManual'])->middleware('permission:matches.manage')->name('matches.manual');
            Route::get('matches/shortlists', [MatchController::class, 'shortlists'])->name('matches.shortlists.index');
            Route::post('matches/shortlists', [MatchController::class, 'shortlist'])->middleware('permission:matches.manage')->name('matches.shortlists.store');
            Route::get('matches/meetings', [MatchController::class, 'meetings'])->name('matches.meetings.index');
            Route::patch('matches/meetings/{meeting}', [MatchController::class, 'updateMeeting'])->middleware('permission:meetings.manage')->name('matches.meetings.update');
            Route::get('matches', [MatchController::class, 'index'])->name('matches.index');
            Route::get('matches/{match}', [MatchController::class, 'show'])->name('matches.show');
            Route::post('matches/{match}/meetings', [MatchController::class, 'scheduleMeeting'])->middleware('permission:meetings.manage')->name('matches.meetings.store');

            Route::get('match-proposals', [MatchController::class, 'proposals'])->name('match-proposals.index');
            Route::post('match-proposals', [MatchController::class, 'storeProposal'])->middleware('permission:proposals.manage')->name('match-proposals.store');
            Route::patch('match-proposals/{proposal}', [MatchController::class, 'updateProposal'])->middleware('permission:proposals.manage')->name('match-proposals.update');
            Route::post('match-proposals/{proposal}/respond', [MatchController::class, 'respondProposal'])->middleware('permission:proposals.manage')->name('match-proposals.respond');
        });

        // Tasks & Follow-ups
        Route::apiResource('tasks', TaskController::class);
        Route::post('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
        Route::post('tasks/{task}/comments', [TaskController::class, 'addComment'])->name('tasks.comments.store');
        Route::apiResource('follow-ups', FollowUpController::class)->parameters(['follow-ups' => 'followUp']);

        // Attendance & Leaves
        Route::prefix('attendance')->name('attendance.')->group(function (): void {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::post('check-in', [AttendanceController::class, 'checkIn'])->middleware('permission:attendance.checkin')->name('check-in');
            Route::post('check-out', [AttendanceController::class, 'checkOut'])->middleware('permission:attendance.checkin')->name('check-out');
            Route::get('summary', [AttendanceController::class, 'monthlySummary'])->name('summary');
            Route::get('leaves', [AttendanceController::class, 'leaves'])->name('leaves.index');
            Route::post('leaves', [AttendanceController::class, 'applyLeave'])->middleware('permission:attendance.checkin')->name('leaves.store');
            Route::post('leaves/{leave}/decide', [AttendanceController::class, 'decideLeave'])->middleware('permission:attendance.manage')->name('leaves.decide');
            Route::patch('{attendance}', [AttendanceController::class, 'update'])->middleware('permission:attendance.manage')->name('update');
        });

        // Communication (WhatsApp, SMS, Email)
        Route::middleware('permission:messages.view')->group(function (): void {
            Route::get('messages', [CommunicationController::class, 'messages'])->name('messages.index');
            Route::post('messages', [CommunicationController::class, 'sendMessage'])->middleware('permission:messages.send')->name('messages.store');
            Route::get('conversations', [CommunicationController::class, 'conversations'])->name('conversations.index');
            Route::post('conversations/{conversation}/reply', [CommunicationController::class, 'replyConversation'])->middleware('permission:messages.send')->name('conversations.reply');
            Route::patch('conversations/{conversation}/read', [CommunicationController::class, 'markConversationRead'])->name('conversations.read');
            Route::get('communication-logs', [CommunicationController::class, 'logs'])->name('communication-logs.index');

            Route::get('message-templates', [CommunicationController::class, 'templates'])->name('message-templates.index');
            Route::post('message-templates', [CommunicationController::class, 'storeTemplate'])->middleware('permission:templates.manage')->name('message-templates.store');
            Route::patch('message-templates/{messageTemplate}', [CommunicationController::class, 'updateTemplate'])->middleware('permission:templates.manage')->name('message-templates.update');
            Route::delete('message-templates/{messageTemplate}', [CommunicationController::class, 'destroyTemplate'])->middleware('permission:templates.manage')->name('message-templates.destroy');
        });

        // Client Memberships (separate from SaaS subscriptions)
        Route::middleware('permission:memberships.view')->group(function (): void {
            Route::get('membership-plans', [MembershipController::class, 'plans'])->name('membership-plans.index');
            Route::post('membership-plans', [MembershipController::class, 'storePlan'])->middleware('permission:membership_plans.manage')->name('membership-plans.store');
            Route::patch('membership-plans/{membershipPlan}', [MembershipController::class, 'updatePlan'])->middleware('permission:membership_plans.manage')->name('membership-plans.update');

            Route::get('memberships', [MembershipController::class, 'index'])->name('memberships.index');
            Route::post('memberships', [MembershipController::class, 'store'])->middleware('permission:memberships.manage')->name('memberships.store');
            Route::get('memberships/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
            Route::post('memberships/{membership}/renew', [MembershipController::class, 'renew'])->middleware('permission:memberships.manage')->name('memberships.renew');
            Route::post('memberships/{membership}/upgrade', [MembershipController::class, 'upgrade'])->middleware('permission:memberships.manage')->name('memberships.upgrade');
            Route::post('memberships/{membership}/downgrade', [MembershipController::class, 'downgrade'])->middleware('permission:memberships.manage')->name('memberships.downgrade');
        });

        // Client Invoices & Payments
        Route::get('payment-methods', [BillingController::class, 'paymentMethods'])->middleware('permission:payments.view')->name('payment-methods.index');
        Route::get('invoices', [BillingController::class, 'invoices'])->middleware('permission:invoices.view')->name('invoices.index');
        Route::post('invoices', [BillingController::class, 'storeInvoice'])->middleware('permission:invoices.manage')->name('invoices.store');
        Route::get('invoices/{invoice}', [BillingController::class, 'showInvoice'])->middleware('permission:invoices.view')->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [BillingController::class, 'downloadInvoicePdf'])->middleware('permission:invoices.view')->name('invoices.pdf');

        Route::get('payments', [BillingController::class, 'payments'])->middleware('permission:payments.view')->name('payments.index');
        Route::post('payments', [BillingController::class, 'storePayment'])->middleware('permission:payments.create')->name('payments.store');
        Route::get('payments/{payment}', [BillingController::class, 'showPayment'])->middleware('permission:payments.view')->name('payments.show');
        Route::patch('payments/{payment}', [BillingController::class, 'updatePayment'])->middleware('permission:payments.create')->name('payments.update');
        Route::delete('payments/{payment}', [BillingController::class, 'destroyPayment'])->middleware('permission:payments.create')->name('payments.destroy');
        Route::post('payments/{payment}/refund', [BillingController::class, 'refundPayment'])->middleware('permission:payments.refund')->name('payments.refund');

        // Team, Invitations, Roles, Permissions
        Route::get('team/activity', [TeamController::class, 'activity'])->middleware('permission:team.view')->name('team.activity');
        Route::post('team/invite', [StaffInvitationController::class, 'invite'])->middleware('permission:team.manage')->name('team.invite');
        Route::get('team', [TeamController::class, 'index'])->middleware('permission:team.view')->name('team.index');
        Route::post('team', [TeamController::class, 'store'])->middleware('permission:team.manage')->name('team.store');
        Route::patch('team/{member}', [TeamController::class, 'update'])->middleware('permission:team.manage')->name('team.update');
        Route::delete('team/{member}', [TeamController::class, 'destroy'])->middleware('permission:team.manage')->name('team.destroy');

        // Compliance: Verifications & References
        Route::get('verifications', [ComplianceController::class, 'verifications'])->middleware('permission:clients.view')->name('verifications.index');
        Route::patch('verifications/{document}', [ComplianceController::class, 'updateVerification'])->middleware('permission:clients.documents.manage')->name('verifications.update');
        Route::get('references', [ComplianceController::class, 'references'])->middleware('permission:clients.view')->name('references.index');
        Route::post('references', [ComplianceController::class, 'storeReference'])->middleware('permission:clients.update')->name('references.store');
        Route::patch('references/{reference}', [ComplianceController::class, 'updateReference'])->middleware('permission:clients.update')->name('references.update');

        // Success Stories
        Route::get('success-stories', [SuccessStoryController::class, 'index'])->middleware('permission:clients.view')->name('success-stories.index');
        Route::post('success-stories', [SuccessStoryController::class, 'store'])->middleware('permission:clients.update')->name('success-stories.store');
        Route::patch('success-stories/{successStory}', [SuccessStoryController::class, 'update'])->middleware('permission:clients.update')->name('success-stories.update');
        Route::delete('success-stories/{successStory}', [SuccessStoryController::class, 'destroy'])->middleware('permission:clients.delete')->name('success-stories.destroy');

        Route::get('roles', [TeamController::class, 'roles'])->middleware('permission:roles.view')->name('roles.index');
        Route::post('roles', [TeamController::class, 'storeRole'])->middleware('permission:roles.manage')->name('roles.store');
        Route::get('permissions', [TeamController::class, 'permissions'])->middleware('permission:roles.view')->name('permissions.index');

        // Bureau Settings, Audit Logs, Support Tickets
        Route::get('settings', [SettingsController::class, 'show'])->middleware('permission:settings.view')->name('settings.show');
        Route::put('settings', [SettingsController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');
        Route::post('settings/logo', [SettingsController::class, 'uploadLogo'])->middleware(['permission:settings.manage', 'throttle:uploads'])->name('settings.logo');
        Route::get('audit-logs', [SettingsController::class, 'auditLogs'])->middleware('permission:audit_logs.view')->name('audit-logs.index');
        Route::get('support-tickets', [SettingsController::class, 'supportTickets'])->middleware('permission:support.manage')->name('support-tickets.index');
        Route::post('support-tickets', [SettingsController::class, 'storeSupportTicket'])->middleware('permission:support.manage')->name('support-tickets.store');

        // Bureau Owner SaaS Subscription Management
        Route::prefix('subscription')->name('subscription.')->middleware('permission:subscription.view')->group(function (): void {
            Route::get('/', [SubscriptionController::class, 'current'])->name('current');
            Route::get('plans', [SubscriptionController::class, 'plans'])->name('plans');
            Route::post('upgrade', [SubscriptionController::class, 'upgrade'])->middleware('permission:subscription.manage')->name('upgrade');
            Route::post('renew', [SubscriptionController::class, 'renew'])->middleware('permission:subscription.manage')->name('renew');
            Route::get('invoices', [SubscriptionController::class, 'invoices'])->name('invoices');
            Route::get('payments', [SubscriptionController::class, 'payments'])->name('payments');
        });

        // SaaS Super Admin Platform APIs
        Route::prefix('super-admin')->name('super-admin.')->middleware('super.admin')->group(function (): void {
            Route::get('overview', [SuperAdminController::class, 'overview'])->name('overview');
            Route::get('dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
            Route::get('settings', [SuperAdminController::class, 'settings'])->name('settings.show');
            Route::put('settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
            Route::get('bureaus', [SuperAdminController::class, 'bureaus'])->name('bureaus.index');
            Route::patch('bureaus/{bureau}/status', [SuperAdminController::class, 'updateBureauStatus'])->name('bureaus.status');
            Route::post('bureaus/{bureau}/subscription', [SuperAdminController::class, 'assignSubscription'])->name('bureaus.subscription');

            Route::get('plans', [SuperAdminController::class, 'plans'])->name('plans.index');
            Route::post('plans', [SuperAdminController::class, 'storePlan'])->name('plans.store');
            Route::patch('plans/{plan}', [SuperAdminController::class, 'updatePlan'])->name('plans.update');

            Route::get('subscriptions', [SuperAdminController::class, 'subscriptions'])->name('subscriptions.index');
            Route::get('payments', [SuperAdminController::class, 'payments'])->name('payments.index');
            Route::post('invoices/{invoice}/payments', [SuperAdminController::class, 'recordPayment'])->name('invoices.payments.store');

            Route::get('demo-requests', [SuperAdminController::class, 'demoRequests'])->name('demo-requests.index');
            Route::patch('demo-requests/{demoRequest}', [SuperAdminController::class, 'updateDemoRequest'])->name('demo-requests.update');
        });
    });
});
