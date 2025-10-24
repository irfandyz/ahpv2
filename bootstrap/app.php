<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\CheckExpeditionAccess;
use App\Http\Middleware\CheckMasterDataAccess;
use App\Http\Middleware\CheckMasterDataCrudAccess;
use App\Http\Middleware\CheckAnalyticsAccess;
use App\Http\Middleware\CheckContentManagementAccess;
use App\Http\Middleware\CheckFinanceAccess;
use App\Http\Middleware\CheckInvoiceAccess;
use App\Http\Middleware\CheckPriceListAccess;
use App\Http\Middleware\CheckOrderViewAccess;
use App\Http\Middleware\CheckPriceListViewAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Register custom middleware aliases
        $middleware->alias([
            'expedition.access' => CheckExpeditionAccess::class,
            'masterdata.access' => CheckMasterDataAccess::class,
            'masterdata.crud' => CheckMasterDataCrudAccess::class,
            'analytics.access' => CheckAnalyticsAccess::class,
            'content.management' => CheckContentManagementAccess::class,
            'finance.access' => CheckFinanceAccess::class,
            'invoice.access' => CheckInvoiceAccess::class,
            'price-list.access' => CheckPriceListAccess::class,
            'order.view' => CheckOrderViewAccess::class,
            'price-list.view' => CheckPriceListViewAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
