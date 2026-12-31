<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\AIAnalyticsController;
use App\Http\Controllers\DashboardAIController;
use App\Http\Controllers\BusinessReportController;
use App\Http\Controllers\SalesExportController;
use App\Http\Controllers\BusinessRecommendationController;
use App\Http\Controllers\SalesForecastController;
use App\Http\Controllers\SalesAnomalyController;
use App\Http\Controllers\CustomerSegmentationController;
use App\Http\Controllers\BusinessComparisonController;
use App\Http\Controllers\ProductPerformanceController;
use App\Http\Controllers\ProductRecommendationController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ActivityLogController;


// =====================================================
// PUBLIC ROUTES
// =====================================================

Route::get('/', function () {
    return redirect()->route('login');
});


// =====================================================
// AUTHENTICATION ROUTES
// =====================================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.submit');

});


// =====================================================
// AUTHENTICATED ROUTES
// =====================================================

Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');


    // =================================================
    // ORGANIZATION MANAGEMENT
    // These routes do not require current.organization.
    // This allows users without an organization to create one.
    // =================================================

    Route::get('/organizations', [OrganizationController::class, 'index'])
        ->name('organizations.index');

    Route::get('/organizations/create', [OrganizationController::class, 'create'])
        ->name('organizations.create');

    Route::post('/organizations', [OrganizationController::class, 'store'])
        ->name('organizations.store');

    Route::post('/organizations/switch', [OrganizationController::class, 'switchOrganization'])
        ->name('organizations.switch');


    // =================================================
    // ORGANIZATION-SCOPED APPLICATION ROUTES
    // =================================================

    Route::middleware('current.organization')->group(function () {


        // ---------------------------------------------
        // DASHBOARD
        // ---------------------------------------------

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');


        // ---------------------------------------------
        // DATASET MANAGEMENT
        // ---------------------------------------------

        Route::get('/datasets', [DatasetController::class, 'index'])
            ->name('datasets.index');

        Route::post('/datasets/upload', [DatasetController::class, 'store'])
            ->name('datasets.store');

        Route::put('/datasets/{dataset}', [DatasetController::class, 'update'])
            ->name('datasets.update');

        Route::delete('/datasets/{dataset}', [DatasetController::class, 'destroy'])
            ->name('datasets.destroy');


        // ---------------------------------------------
        // AI ASSISTANT
        // ---------------------------------------------

        Route::get('/ai-assistant', [AIAnalyticsController::class, 'index'])
            ->name('ai.index');

        Route::post('/ai-assistant/ask', [AIAnalyticsController::class, 'ask'])
            ->name('ai.ask');


        // ---------------------------------------------
        // DASHBOARD AI INSIGHTS
        // ---------------------------------------------

        Route::post('/dashboard/ai-insights', [DashboardAIController::class, 'generate'])
            ->name('dashboard.ai-insights');


        // ---------------------------------------------
        // BUSINESS REPORTS
        // ---------------------------------------------

        Route::get('/business-reports', [BusinessReportController::class, 'index'])
            ->name('business-reports.index');

        Route::post('/business-reports/generate', [BusinessReportController::class, 'generate'])
            ->name('business-reports.generate');

        Route::get('/business-reports/{id}', [BusinessReportController::class, 'show'])
            ->name('business-reports.show');

        Route::get('/business-reports/{id}/download', [BusinessReportController::class, 'downloadPdf'])
            ->name('business-reports.download');

        Route::delete('/business-reports/{id}', [BusinessReportController::class, 'destroy'])
            ->name('business-reports.destroy');


        // ---------------------------------------------
        // SALES CSV EXPORT
        // ---------------------------------------------

        Route::get('/sales/export', [SalesExportController::class, 'export'])
            ->name('sales.export');


        // ---------------------------------------------
        // BUSINESS RECOMMENDATIONS
        // ---------------------------------------------

        Route::post('/business-recommendations/generate', [BusinessRecommendationController::class, 'generate'])
            ->name('business-recommendations.generate');


        // ---------------------------------------------
        // SALES FORECAST
        // ---------------------------------------------

        Route::post('/sales-forecast/generate', [SalesForecastController::class, 'generate'])
            ->name('sales-forecast.generate');


        // ---------------------------------------------
        // SALES ANOMALY DETECTION
        // ---------------------------------------------

        Route::post('/sales-anomalies/detect', [SalesAnomalyController::class, 'detect'])
            ->name('sales-anomalies.detect');


        // ---------------------------------------------
        // CUSTOMER SEGMENTATION
        // ---------------------------------------------

        Route::post('/customer-segmentation/generate', [CustomerSegmentationController::class, 'generate'])
            ->name('customer-segmentation.generate');


        // ---------------------------------------------
        // BUSINESS COMPARISON
        // ---------------------------------------------

        Route::get('/business-comparison', [BusinessComparisonController::class, 'index'])
            ->name('business-comparison.index');


        // ---------------------------------------------
        // PRODUCT PERFORMANCE
        // ---------------------------------------------

        Route::get('/product-performance', [ProductPerformanceController::class, 'index'])
            ->name('product-performance.index');

        Route::get('/product-performance/export', [ProductPerformanceController::class, 'export'])
            ->name('product-performance.export');


        // ---------------------------------------------
        // PRODUCT RECOMMENDATIONS
        // ---------------------------------------------

        Route::post('/product-recommendations/generate', [ProductRecommendationController::class, 'generate'])
            ->name('product-recommendations.generate');


        // =================================================
        // ORGANIZATION ADMIN ONLY
        // =================================================

        Route::middleware('org.role:admin')->group(function () {

            // Team management
            Route::get('/team', [TeamController::class, 'index'])
                ->name('team.index');

            Route::post('/team/add', [TeamController::class, 'store'])
                ->name('team.store');

            Route::put('/team/{user}/role', [TeamController::class, 'updateRole'])
                ->name('team.update-role');

            Route::delete('/team/{user}', [TeamController::class, 'destroy'])
                ->name('team.destroy');


            // Organization activity logs
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');

        });

    });


    // =================================================
    // GLOBAL ADMIN MANAGEMENT
    // =================================================

    Route::middleware('role:admin')->group(function () {

        Route::get('/admin/users', [AdminUserController::class, 'index'])
            ->name('admin.users.index');

        Route::put('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->name('admin.users.update-role');

        Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])
            ->name('admin.users.destroy');

    });

});
