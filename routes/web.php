<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/currency/switch', [\App\Http\Controllers\CurrencyController::class, 'switch'])->name('currency.switch');

Route::get('/dashboard', function () {
    $user = request()->user();
    
    $ownerId = $user->getOwnerId();
    $cacheKey = 'client.dashboard.' . $ownerId;
    
    $stats = \Illuminate\Support\Facades\Cache::remember($cacheKey . '.stats', 300, function() use ($ownerId) {
        return [
            'activeServicesCount' => \App\Models\ClientService::where('user_id', $ownerId)->where('status', 'active')->count(),
            'unpaidInvoicesSum' => \App\Models\Invoice::where('user_id', $ownerId)->where('status', 'unpaid')->sum('total'),
            'unpaidInvoicesCount' => \App\Models\Invoice::where('user_id', $ownerId)->where('status', 'unpaid')->count(),
            'openTicketsCount' => \App\Models\Ticket::where('user_id', $ownerId)->where('status', 'open')->count(),
            'availableBalance' => \App\Models\User::find($ownerId)->balance ?? 0.00,
        ];
    });
    
    $recentServices = \App\Models\ClientService::with('product')->where('user_id', $ownerId)->orderBy('created_at', 'desc')->take(3)->get();
    
    $monitors = \App\Models\UptimeMonitor::whereIn('client_service_id', \App\Models\ClientService::where('user_id', $ownerId)->pluck('id'))->get();
    
    // Fetch recent announcements (published knowledgebase articles in an Announcements category or just latest articles)
    $recentNews = \App\Models\KnowledgebaseArticle::where('is_published', true)->orderBy('created_at', 'desc')->take(3)->get();
    
    extract($stats);

    return view('dashboard', compact(
        'activeServicesCount', 
        'unpaidInvoicesSum', 
        'unpaidInvoicesCount', 
        'openTicketsCount', 
        'availableBalance',
        'recentServices',
        'monitors',
        'recentNews'
    ));
})->middleware(['auth', 'verified', '2fa'])->name('dashboard');

Route::get('/guest/invoices/{invoice}', function (\App\Models\Invoice $invoice) {
    $invoice->load(['items', 'transactions']);
    return view('client.invoices.guest', compact('invoice'));
})->name('client.invoices.guest')->middleware('signed');

Route::match(['get', 'post'], '/payment/invoices/{invoice}/{gateway}/callback', [\App\Http\Controllers\Client\PaymentController::class, 'callback'])
    ->whereIn('gateway', ['stripe', 'paypal', 'jazzcash'])
    ->name('client.invoices.callback');

Route::post('/payment/webhooks/{gateway}', \App\Http\Controllers\Client\PaymentWebhookController::class)
    ->whereIn('gateway', ['stripe', 'paypal', 'jazzcash'])
    ->name('payment.webhooks');

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Client Area Web Routes
    Route::prefix('client')->name('client.')->group(function () {
        Route::middleware('subaccount.can:manage_services')->group(function () {
            Route::get('/services', [\App\Http\Controllers\Client\ServiceController::class, 'index'])->name('services.index');
            Route::get('/services/create', [\App\Http\Controllers\Client\ServiceController::class, 'create'])->name('services.create');
            Route::post('/services', [\App\Http\Controllers\Client\ServiceController::class, 'order'])->name('services.store');
            Route::get('/services/{id}', [\App\Http\Controllers\Client\ServiceController::class, 'show'])->name('services.show');
            Route::post('/services/{id}/package-change', [\App\Http\Controllers\Client\ServiceController::class, 'requestPackageChange'])->name('services.package-change');
            Route::get('/services/{id}/sso/{app?}', [\App\Http\Controllers\Client\ServiceController::class, 'sso'])->name('services.sso');
            Route::post('/services/{id}/uptime', [\App\Http\Controllers\Client\ServiceController::class, 'addMonitor'])->name('services.uptime.store');
            Route::delete('/services/{id}/uptime/{monitorId}', [\App\Http\Controllers\Client\ServiceController::class, 'deleteMonitor'])->name('services.uptime.destroy');
            Route::post('/services/{id}/cancel', [\App\Http\Controllers\Client\ServiceController::class, 'cancel'])->name('services.cancel');
            Route::post('/services/{id}/whitelist-ip', [\App\Http\Controllers\Client\ServiceController::class, 'whitelistIp'])->name('services.whitelist-ip');
            Route::get('/services/{id}/cphulk', [\App\Http\Controllers\Client\ServiceController::class, 'cphulk'])->name('services.cphulk');
            Route::post('/services/{id}/cphulk', [\App\Http\Controllers\Client\ServiceController::class, 'cphulkAction'])->name('services.cphulk.action');
            Route::get('/cphulk', [\App\Http\Controllers\Client\ServiceController::class, 'cphulkOverview'])->name('cphulk.overview');
            Route::get('/orders', [\App\Http\Controllers\Client\OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [\App\Http\Controllers\Client\OrderController::class, 'show'])->name('orders.show');
            
            // Domains
            Route::get('/domains/search', [\App\Http\Controllers\Client\DomainController::class, 'search'])->name('domains.search');
            Route::get('/domains/transfer', [\App\Http\Controllers\Client\DomainController::class, 'createTransfer'])->name('domains.transfer.create');
            Route::post('/domains/transfer', [\App\Http\Controllers\Client\DomainController::class, 'transfer'])->name('domains.transfer.process');
            Route::resource('domains', \App\Http\Controllers\Client\DomainController::class)->only(['index', 'store', 'show']);
            Route::get('/domains/{domain}/dns', [\App\Http\Controllers\Client\DomainController::class, 'manageDns'])->name('domains.dns');
            Route::put('/domains/{domain}/dns', [\App\Http\Controllers\Client\DomainController::class, 'updateDns'])->name('domains.dns.update');
        });

        Route::middleware('subaccount.can:manage_invoices')->group(function () {
            Route::post('/invoices/bulk-confirm', [\App\Http\Controllers\Client\BulkInvoiceController::class, 'confirm'])->name('invoices.bulk-confirm');
            Route::post('/invoices/bulk-process', [\App\Http\Controllers\Client\BulkInvoiceController::class, 'process'])->name('invoices.bulk-process');
            Route::get('/invoices/bulk-success', [\App\Http\Controllers\Client\BulkInvoiceController::class, 'success'])->name('invoices.bulk-success');

            Route::get('/invoices', [\App\Http\Controllers\Client\InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [\App\Http\Controllers\Client\InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('/invoices/{invoice}/print', [\App\Http\Controllers\Client\InvoiceController::class, 'print'])->name('invoices.print');
            Route::post('/invoices/{invoice}/pay/{gateway?}', [\App\Http\Controllers\Client\PaymentController::class, 'pay'])->name('invoices.pay');
            Route::get('/invoices/{invoice}/download', [\App\Http\Controllers\Client\InvoiceController::class, 'download'])->name('invoices.download');
        });

        Route::middleware('subaccount.can:manage_tickets')->group(function () {
            Route::get('/tickets', [\App\Http\Controllers\Client\TicketController::class, 'index'])->name('tickets.index');
            Route::get('/tickets/create', [\App\Http\Controllers\Client\TicketController::class, 'create'])->name('tickets.create');
            Route::post('/tickets', [\App\Http\Controllers\Client\TicketController::class, 'store'])->name('tickets.store');
            Route::get('/tickets/{ticket}', [\App\Http\Controllers\Client\TicketController::class, 'show'])->name('tickets.show');
            Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\Client\TicketController::class, 'reply'])->name('tickets.reply');
            Route::post('/tickets/{ticket}/close', [\App\Http\Controllers\Client\TicketController::class, 'close'])->name('tickets.close');
            Route::get('/tickets/attachment/{attachment}', [\App\Http\Controllers\Client\TicketController::class, 'downloadAttachment'])->name('tickets.attachment.download');
        });

        Route::post('/two-factor/enable', [\App\Http\Controllers\Client\TwoFactorAuthController::class, 'enable'])->name('two-factor.enable');
        Route::post('/two-factor/confirm', [\App\Http\Controllers\Client\TwoFactorAuthController::class, 'confirm'])->name('two-factor.confirm');
        Route::delete('/two-factor/disable', [\App\Http\Controllers\Client\TwoFactorAuthController::class, 'disable'])->name('two-factor.disable');
        
        Route::get('/two-factor-challenge', [\App\Http\Controllers\Client\TwoFactorAuthController::class, 'challenge'])->name('two-factor.challenge');
        Route::post('/two-factor-challenge', [\App\Http\Controllers\Client\TwoFactorAuthController::class, 'verify'])->name('two-factor.verify');

        Route::middleware('subaccount.can:manage_funds')->group(function () {
            Route::get('/funds', [\App\Http\Controllers\Client\FundController::class, 'index'])->name('funds.index');
            Route::post('/funds', [\App\Http\Controllers\Client\FundController::class, 'store'])->name('funds.store');
            Route::get('/funds/success', [\App\Http\Controllers\Client\FundController::class, 'success'])->name('funds.success');
        });

        // Sub-Accounts Management
        Route::get('/sub-accounts', [\App\Http\Controllers\Client\SubAccountController::class, 'index'])->name('sub-accounts.index');
        Route::post('/sub-accounts', [\App\Http\Controllers\Client\SubAccountController::class, 'store'])->name('sub-accounts.store');
        Route::put('/sub-accounts/{user}', [\App\Http\Controllers\Client\SubAccountController::class, 'update'])->name('sub-accounts.update');
        Route::delete('/sub-accounts/{user}', [\App\Http\Controllers\Client\SubAccountController::class, 'destroy'])->name('sub-accounts.destroy');

        // Affiliate Dashboard
        Route::get('/affiliates', [\App\Http\Controllers\Client\AffiliateController::class, 'index'])->name('affiliates.index');

        // Knowledgebase
        Route::get('/knowledgebase', [\App\Http\Controllers\KnowledgebaseArticleController::class, 'index'])->name('knowledgebase.index');
        Route::get('/knowledgebase/{slug}', [\App\Http\Controllers\KnowledgebaseArticleController::class, 'show'])->name('knowledgebase.show');

        // API Tokens
        Route::get('/api-tokens', [\App\Http\Controllers\Client\ApiTokenController::class, 'index'])->name('api-tokens.index');
        Route::post('/api-tokens', [\App\Http\Controllers\Client\ApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('/api-tokens/{tokenId}', [\App\Http\Controllers\Client\ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
    });
    
    // Admin Area Web Routes
    Route::middleware(['role:super-admin|admin|support-staff'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', function () {
            $stats = \Illuminate\Support\Facades\Cache::remember('admin.dashboard.stats', 300, function () {
                $baseStats = [
                    'total_users' => \App\Models\User::role('client')->count(),
                    'active_clients' => \App\Models\User::role('client')->count(),
                    'active_services' => \App\Models\ClientService::where('status', 'active')->count(),
                    'total_servers' => \App\Models\Server::count(),
                    'pending_services' => \App\Models\ClientService::where('status', 'pending')->count(),
                    'overdue_invoices' => \App\Models\Invoice::where('status', 'unpaid')->where('due_date', '<', now())->count(),
                    'open_tickets' => \App\Models\Ticket::whereIn('status', ['open', 'customer-reply'])->count(),
                    'pending_cancellations' => \App\Models\Cancellation::where('status', 'pending')->count(),
                    'pending_module_actions' => \App\Models\ModuleAction::whereIn('status', ['failed', 'processing'])->count(),
                ];
                
                if (auth()->user()->can('view revenue')) {
                    $revenueForMonth = function (\Illuminate\Support\Carbon $date) {
                        return \App\Models\Invoice::where('status', 'paid')
                            ->whereBetween('created_at', [
                                $date->copy()->startOfMonth(),
                                $date->copy()->endOfMonth(),
                            ])
                            ->sum('total');
                    };

                    $currentMonthRevenue = $revenueForMonth(now());
                    $previousMonthRevenue = $revenueForMonth(now()->subMonthNoOverflow());

                    $baseStats['monthly_revenue'] = $currentMonthRevenue;
                    $baseStats['pending_invoices'] = \App\Models\Invoice::where('status', 'unpaid')->count();
                    $baseStats['revenue_growth'] = $previousMonthRevenue > 0
                        ? round((($currentMonthRevenue - $previousMonthRevenue) / $previousMonthRevenue) * 100, 1)
                        : 0.0;
                }
                
                return $baseStats;
            });

            $revenueData = null;
            if (auth()->user()->can('view revenue')) {
                $revenueData = \Illuminate\Support\Facades\Cache::remember('admin.dashboard.chart', 300, function () {
                    $months = [];
                    $totals = [];
                    for ($i = 5; $i >= 0; $i--) {
                        $date = now()->subMonths($i);
                        $months[] = $date->format('M');
                        $totals[] = \App\Models\Invoice::where('status', 'paid')
                            ->whereYear('created_at', $date->year)
                            ->whereMonth('created_at', $date->month)
                            ->sum('total');
                    }
                    return ['labels' => $months, 'data' => $totals];
                });
            }
            
            $recent_tickets = \App\Models\Ticket::with('user')->orderBy('created_at', 'desc')->take(5)->get();
            $recent_activities = \OwenIt\Auditing\Models\Audit::with('user')->orderBy('created_at', 'desc')->take(5)->get();
            
            return view('admin.dashboard.index', compact('stats', 'recent_tickets', 'revenueData', 'recent_activities'));
        })->name('dashboard');

        Route::middleware('permission:manage_servers')->group(function () {
            Route::post('servers/{server}/sync-accounts', [\App\Http\Controllers\Admin\ServerController::class, 'syncAccounts'])->name('servers.sync-accounts');
            Route::get('servers/{server}/cphulk', [\App\Http\Controllers\Admin\ServerController::class, 'cphulk'])->name('servers.cphulk');
            Route::post('servers/{server}/cphulk', [\App\Http\Controllers\Admin\ServerController::class, 'cphulkAction'])->name('servers.cphulk.action');
            Route::resource('servers', \App\Http\Controllers\Admin\ServerController::class)->except(['show']);
        });
        
        Route::middleware('permission:manage_clients')->group(function () {
            Route::post('/clients/bulk', [\App\Http\Controllers\Admin\ClientController::class, 'bulk'])->name('clients.bulk');
            Route::get('/clients/export', [\App\Http\Controllers\Admin\ClientController::class, 'export'])->name('clients.export');
            Route::get('/clients/{client}/cphulk', [\App\Http\Controllers\Admin\ClientController::class, 'cphulk'])->name('clients.cphulk');
            Route::post('/clients/{client}/cphulk', [\App\Http\Controllers\Admin\ClientController::class, 'cphulkAction'])->name('clients.cphulk.action');
            Route::resource('clients', \App\Http\Controllers\Admin\ClientController::class)->only(['create', 'store', 'edit', 'update']);
            Route::delete('/clients/{client}', [\App\Http\Controllers\Admin\ClientController::class, 'destroy'])->name('clients.destroy');
        });
        Route::resource('clients', \App\Http\Controllers\Admin\ClientController::class)->only(['index', 'show'])->middleware('permission:view_clients');

        Route::middleware('permission:view_orders')->group(function () {
            Route::get('/orders', [\App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [\App\Http\Controllers\Admin\OrderController::class, 'show'])->name('orders.show');
        });
        Route::middleware('permission:manage_orders')->group(function () {
            Route::post('/orders/{order}/approve', [\App\Http\Controllers\Admin\OrderController::class, 'approve'])->name('orders.approve');
            Route::post('/orders/{order}/cancel', [\App\Http\Controllers\Admin\OrderController::class, 'cancel'])->name('orders.cancel');
        });

        Route::middleware('permission:manage_domains')->group(function () {
            Route::get('domains/transfer', [\App\Http\Controllers\Admin\DomainController::class, 'createTransfer'])->name('domains.transfer.create');
            Route::post('domains/transfer', [\App\Http\Controllers\Admin\DomainController::class, 'processTransfer'])->name('domains.transfer.process');
            Route::resource('domains', \App\Http\Controllers\Admin\DomainController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
            Route::post('domains/{domain}/sync', [\App\Http\Controllers\Admin\DomainController::class, 'sync'])->name('domains.sync');
            Route::post('domains/{domain}/epp', [\App\Http\Controllers\Admin\DomainController::class, 'getEpp'])->name('domains.epp');
            Route::post('domains/{domain}/renew', [\App\Http\Controllers\Admin\DomainController::class, 'renew'])->name('domains.renew');
            Route::put('domains/{domain}/nameservers', [\App\Http\Controllers\Admin\DomainController::class, 'updateNameservers'])->name('domains.nameservers.update');
            Route::put('domains/{domain}/dns-records', [\App\Http\Controllers\Admin\DomainController::class, 'updateDnsRecords'])->name('domains.dns.records.update');
            Route::put('domains/{domain}/lock', [\App\Http\Controllers\Admin\DomainController::class, 'toggleLock'])->name('domains.lock.toggle');
            Route::put('domains/{domain}/privacy', [\App\Http\Controllers\Admin\DomainController::class, 'togglePrivacy'])->name('domains.privacy.toggle');
            Route::put('domains/{domain}/premium-dns', [\App\Http\Controllers\Admin\DomainController::class, 'togglePremiumDns'])->name('domains.premium_dns.toggle');
            Route::put('domains/{domain}/contacts', [\App\Http\Controllers\Admin\DomainController::class, 'updateContacts'])->name('domains.contacts.update');
            Route::put('domains/{domain}/email-forwarding', [\App\Http\Controllers\Admin\DomainController::class, 'updateEmailForwarding'])->name('domains.email-forwarding.update');
            Route::post('domains/{domain}/nameservers/register', [\App\Http\Controllers\Admin\DomainController::class, 'registerNameserver'])->name('domains.nameservers.register');
            Route::put('domains/{domain}/nameservers/update', [\App\Http\Controllers\Admin\DomainController::class, 'updateRegisteredNameserver'])->name('domains.nameservers.registered.update');
            Route::delete('domains/{domain}/nameservers/delete', [\App\Http\Controllers\Admin\DomainController::class, 'deleteRegisteredNameserver'])->name('domains.nameservers.delete');
        });
        Route::resource('domains', \App\Http\Controllers\Admin\DomainController::class)->only(['index', 'show'])->middleware('permission:view_domains');

        Route::resource('tld-pricing', \App\Http\Controllers\Admin\TldPricingController::class)->except(['create', 'show', 'edit'])->middleware('permission:manage_domains');

        Route::resource('product-addons', \App\Http\Controllers\Admin\ProductAddonController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:manage_products');
        Route::resource('configurable-option-groups', \App\Http\Controllers\Admin\ConfigurableOptionGroupController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:manage_products');
        Route::middleware('permission:manage_services')->group(function () {
            Route::post('/services/{id}/provision', [\App\Http\Controllers\Admin\ClientServiceController::class, 'provision'])->name('services.provision');
            Route::post('/services/{id}/suspend', [\App\Http\Controllers\Admin\ClientServiceController::class, 'suspend'])->name('services.suspend');
            Route::post('/services/{id}/unsuspend', [\App\Http\Controllers\Admin\ClientServiceController::class, 'unsuspend'])->name('services.unsuspend');
            Route::post('/services/{id}/terminate', [\App\Http\Controllers\Admin\ClientServiceController::class, 'terminate'])->name('services.terminate');
            Route::post('/module-actions/{moduleAction}/retry', [\App\Http\Controllers\Admin\ModuleActionController::class, 'retry'])->name('module-actions.retry');
        });

        Route::get('/cancellations', [\App\Http\Controllers\Admin\CancellationController::class, 'index'])->name('cancellations.index')->middleware('permission:view_services');
        Route::middleware('permission:manage_services')->group(function () {
            Route::delete('/cancellations/{id}', [\App\Http\Controllers\Admin\CancellationController::class, 'destroy'])->name('cancellations.destroy');
            Route::delete('/cancellations/{id}/request', [\App\Http\Controllers\Admin\CancellationController::class, 'deleteRequest'])->name('cancellations.delete_request');
        });

        Route::middleware('permission:view_services')->group(function () {
            Route::get('/services/{id}', [\App\Http\Controllers\Admin\ClientServiceController::class, 'show'])->name('services.show');
            Route::get('/services/{id}/sso/{app?}', [\App\Http\Controllers\Admin\ClientServiceController::class, 'sso'])->name('services.sso');
        });

        Route::middleware('permission:view_tickets')->group(function () {
            Route::get('/tickets/export', [\App\Http\Controllers\Admin\TicketController::class, 'export'])->name('tickets.export');
            Route::post('/tickets/{ticket}/ai/summarize', [\App\Http\Controllers\Admin\TicketController::class, 'aiSummarize'])->name('tickets.ai.summarize');
            Route::resource('tickets', \App\Http\Controllers\Admin\TicketController::class)->only(['index', 'show']);
        });
        Route::middleware('permission:reply_tickets')->group(function () {
            Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\Admin\TicketController::class, 'reply'])->name('tickets.reply');
            Route::post('/tickets/{ticket}/ai/draft', [\App\Http\Controllers\Admin\TicketController::class, 'aiDraft'])->name('tickets.ai.draft');
        });
        Route::middleware('permission:manage_tickets')->group(function () {
            Route::post('/tickets/bulk', [\App\Http\Controllers\Admin\TicketController::class, 'bulk'])->name('tickets.bulk');
            Route::patch('/tickets/{ticket}/status', [\App\Http\Controllers\Admin\TicketController::class, 'updateStatus'])->name('tickets.updateStatus');
            Route::patch('/tickets/{ticket}/workflow', [\App\Http\Controllers\Admin\TicketController::class, 'updateWorkflow'])->name('tickets.workflow.update');
            Route::post('/tickets/{ticket}/escalate', [\App\Http\Controllers\Admin\TicketController::class, 'escalate'])->name('tickets.escalate');
        });

        Route::middleware('permission:view_invoices')->group(function () {
            Route::get('/invoices/export', [\App\Http\Controllers\Admin\InvoiceController::class, 'export'])->name('invoices.export');
            Route::get('/invoices/{invoice}/pdf', [\App\Http\Controllers\Admin\InvoiceController::class, 'pdf'])->name('invoices.pdf');
            Route::resource('invoices', \App\Http\Controllers\Admin\InvoiceController::class)->only(['index', 'show']);
        });
        Route::middleware('permission:manage_invoices')->group(function () {
            Route::post('/invoices/bulk', [\App\Http\Controllers\Admin\InvoiceController::class, 'bulk'])->name('invoices.bulk');
            Route::post('/invoices/{invoice}/share', [\App\Http\Controllers\Admin\InvoiceController::class, 'share'])->name('invoices.share');
            Route::post('/invoices/{invoice}/payments', [\App\Http\Controllers\Admin\InvoiceController::class, 'recordPayment'])->name('invoices.payments.store');
            Route::post('/invoices/{invoice}/payments/{transaction}/reconcile', [\App\Http\Controllers\Admin\InvoiceController::class, 'reconcilePayment'])->name('invoices.payments.reconcile');
            Route::post('/invoices/{invoice}/adjustments', [\App\Http\Controllers\Admin\InvoiceController::class, 'recordAdjustment'])->name('invoices.adjustments.store');
            Route::post('/invoices/{invoice}/void', [\App\Http\Controllers\Admin\InvoiceController::class, 'void'])->name('invoices.void');
            Route::post('/invoices/{invoice}/credit-notes', [\App\Http\Controllers\Admin\InvoiceController::class, 'recordCreditNote'])->name('invoices.credit-notes.store');
            Route::resource('invoices', \App\Http\Controllers\Admin\InvoiceController::class)->only(['update']);
        });
        
        Route::resource('products', \App\Http\Controllers\Admin\ProductController::class)->except(['show'])->middleware('permission:manage_products');
        
        Route::resource('knowledgebase', \App\Http\Controllers\Admin\KnowledgebaseController::class)->except(['show'])->middleware('permission:manage_products');
        
        Route::middleware(['can:manage settings'])->group(function () {
            Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings');
            Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

            Route::get('/module-marketplace', [\App\Http\Controllers\Admin\ModuleMarketplaceController::class, 'index'])->name('module-marketplace.index');
            Route::post('/module-marketplace/install', [\App\Http\Controllers\Admin\ModuleMarketplaceController::class, 'install'])->name('module-marketplace.install');
            Route::post('/module-marketplace/{module}/enable', [\App\Http\Controllers\Admin\ModuleMarketplaceController::class, 'enable'])->name('module-marketplace.enable');
            Route::post('/module-marketplace/{module}/disable', [\App\Http\Controllers\Admin\ModuleMarketplaceController::class, 'disable'])->name('module-marketplace.disable');

            Route::get('/email-templates', [\App\Http\Controllers\EmailTemplateController::class, 'index'])->name('email_templates.index');
            Route::get('/email-templates/{email_template}/edit', [\App\Http\Controllers\EmailTemplateController::class, 'edit'])->name('email_templates.edit');
            Route::post('/email-templates/{email_template}', [\App\Http\Controllers\EmailTemplateController::class, 'update'])->name('email_templates.update');

            Route::get('/ip-access', [\App\Http\Controllers\IpAccessController::class, 'index'])->name('ip_access.index');
            Route::post('/ip-access', [\App\Http\Controllers\IpAccessController::class, 'store'])->name('ip_access.store');
            Route::delete('/ip-access/{ip_access}', [\App\Http\Controllers\IpAccessController::class, 'destroy'])->name('ip_access.destroy');
        });

        Route::middleware('permission:view_reports')->group(function () {
            Route::get('/audits', [\App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('audits.index');
            Route::get('/audits/{audit}', [\App\Http\Controllers\Admin\AuditLogController::class, 'show'])->name('audits.show');
        });
        
        Route::middleware('permission:view_reports')->group(function () {
            Route::post('/reports/settlements/import', [\App\Http\Controllers\Admin\ReportController::class, 'importSettlement'])->name('reports.settlements.import');
            Route::get('/reports/export', [\App\Http\Controllers\Admin\ReportController::class, 'export'])->name('reports.export');
            Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index');
        });
    });
});

require __DIR__.'/auth.php';
