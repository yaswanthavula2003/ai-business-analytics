<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>AI Business Analytics Platform</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary: #2563eb;
            --dark: #172554;
            --background: #f3f6fb;
            --success: #16a34a;
            --border: #e5e7eb;
        }

        body {
            background: var(--background);
            color: #1e293b;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .dashboard-header {
            background: linear-gradient(120deg, #172554, #1d4ed8);
            color: white;
            padding: 28px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(23, 37, 84, .12);
        }

        .dashboard-header h2 {
            font-weight: 750;
            letter-spacing: -.5px;
        }

        .dashboard-header p {
            color: #dbeafe;
        }

        .card {
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .04);
            transition: box-shadow .2s ease;
        }

        .card:hover {
            box-shadow: 0 7px 20px rgba(15, 23, 42, .08);
        }

        .kpi-card {
            min-height: 145px;
            overflow: hidden;
        }

        .kpi-card .card-body {
            padding: 22px;
        }

        .kpi-card h6 {
            font-size: 13px;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .kpi-value {
            font-size: clamp(21px, 2vw, 29px);
            font-weight: 750;
            margin-top: 12px;
            overflow-wrap: anywhere;
        }

        .section-title {
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 18px;
            color: #172554;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .result-box {
            background: #f8fafc;
            border: 1px solid var(--border);
            padding: 18px;
            border-radius: 10px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.7;
        }

        .form-select,
        .form-control {
            border-radius: 8px;
            border-color: #dbe1ea;
            min-height: 40px;
        }

        .form-select:focus,
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .12);
        }

        .btn {
            border-radius: 8px;
            font-weight: 600;
            padding: 8px 14px;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .table {
            vertical-align: middle;
            font-size: 14px;
        }

        .table th {
            white-space: nowrap;
            font-weight: 600;
        }

        .table td {
            padding: 12px;
        }

        .dashboard-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: flex-end;
            align-items: center;
        }

        .dashboard-nav form {
            margin: 0;
        }

        .dashboard-nav .btn {
            white-space: nowrap;
        }

        .ai-section {
            border-left: 4px solid var(--primary);
        }

        .ai-description {
            color: #64748b;
            font-size: 14px;
        }

        .loading-text {
            font-weight: 600;
        }

        footer {
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .container-fluid {
                padding-left: 12px !important;
                padding-right: 12px !important;
            }

            .dashboard-header {
                padding: 20px;
            }

            .dashboard-header .text-lg-end {
                text-align: left !important;
            }

            .dashboard-nav {
                justify-content: flex-start;
            }

            .dashboard-nav form {
                width: 100%;
            }

            .dashboard-nav .btn {
                font-size: 12px;
            }

            .kpi-card {
                min-height: 115px;
            }

            .chart-container {
                height: 260px;
            }
        }

        @media (max-width: 480px) {
            .dashboard-header h2 {
                font-size: 21px;
            }

            .kpi-value {
                font-size: 21px;
            }

            .chart-container {
                height: 230px;
            }
        }
    </style>
</head>

<body>

@php
    $user = auth()->user();
    $organizations = $user->organizations;
    $currentOrganizationId = session('current_organization_id');

    $currentOrganization = $organizations->firstWhere(
        'id',
        $currentOrganizationId
    );

    if (!$currentOrganization && $organizations->isNotEmpty()) {
        $currentOrganization = $organizations->first();
    }

    $currentRole = $currentOrganization
        ? $currentOrganization->pivot->role
        : ($user->role ?? 'analyst');
@endphp

<div class="container-fluid px-4 py-4">

    {{-- DASHBOARD HEADER --}}

    <div class="dashboard-header mb-4">

        <div class="row align-items-center g-4">

            <div class="col-lg-5">

                <h2 class="mb-2">
                    <i class="bi bi-graph-up-arrow"></i>
                    AI Business Analytics
                </h2>

                <p class="mb-3">
                    Monitor business performance using AI and Machine Learning.
                </p>

                @if($currentOrganization)
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="bi bi-building"></i>
                        {{ $currentOrganization->name }}
                    </span>
                @endif

            </div>

            <div class="col-lg-7">

                <div class="text-lg-end">

                    <div class="mb-3">
                        <strong>{{ $user->name }}</strong>

                        <span class="badge bg-info text-dark ms-2">
                            {{ ucfirst($currentRole) }}
                        </span>
                    </div>

                    {{-- ORGANIZATION SWITCHER --}}

                    @if($organizations->count() > 0)

                        <form action="{{ route('organizations.switch') }}"
                              method="POST"
                              class="mb-3 d-inline-block">

                            @csrf

                            <select name="organization_id"
                                    class="form-select form-select-sm"
                                    onchange="this.form.submit()"
                                    aria-label="Switch organization">

                                @foreach($organizations as $organization)

                                    <option value="{{ $organization->id }}"
                                        {{ $currentOrganization && $currentOrganization->id == $organization->id ? 'selected' : '' }}>

                                        {{ $organization->name }}

                                    </option>

                                @endforeach

                            </select>

                        </form>

                    @endif

                    {{-- NAVIGATION --}}

                    <div class="dashboard-nav">

                        <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>

                        <a href="{{ route('datasets.index') }}" class="btn btn-light btn-sm">
                            <i class="bi bi-database"></i> Datasets
                        </a>

                        @if(in_array($currentRole, ['admin', 'manager']))

                            <a href="{{ route('business-reports.index') }}" class="btn btn-warning btn-sm">
                                <i class="bi bi-file-earmark-bar-graph"></i> Reports
                            </a>

                        @endif

                        <a href="{{ route('ai.index') }}" class="btn btn-success btn-sm">
                            <i class="bi bi-robot"></i> AI Assistant
                        </a>

                        <!-- <a href="{{ route('sales.export', request()->query()) }}" class="btn btn-info btn-sm">
                            <i class="bi bi-download"></i> Export CSV
                        </a> -->
                        <a href="{{ route('sales.export', request()->only([
    'dataset_id',
    'period',
    'from_date',
    'to_date'
])) }}" class="btn btn-success">
    <i class="bi bi-file-earmark-spreadsheet"></i>
    Export CSV
</a>

                        <a href="{{ route('organizations.index') }}" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-buildings"></i> Organizations
                        </a>

                        @if($currentRole === 'admin')

    <a href="{{ route('team.index') }}" class="btn btn-light btn-sm">
        <i class="bi bi-people"></i> Manage Team
    </a>

    <a href="{{ route('activity-logs.index') }}" class="btn btn-info btn-sm">
        <i class="bi bi-clock-history"></i> Activity Logs
    </a>

    <a href="{{ route('admin.users.index') }}" class="btn btn-warning btn-sm">
        <i class="bi bi-person-gear"></i> Manage Users
    </a>

@endif

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </button>
                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- SUCCESS MESSAGE --}}

    @if(session('success'))

        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle-fill"></i>
            {{ session('success') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif

    {{-- ERROR MESSAGES --}}

    @if($errors->any())

        <div class="alert alert-danger alert-dismissible fade show">

            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif

    {{-- DASHBOARD FILTERS --}}

    <div class="card mb-4">

        <div class="card-body">

            <h5 class="section-title">
                <i class="bi bi-funnel"></i>
                Dashboard Filters
            </h5>

            <form method="GET" action="{{ route('dashboard') }}">

                <div class="row g-3">

                    <div class="col-md-3">

                        <label class="form-label">Dataset</label>

                        <select name="dataset_id" class="form-select">

                            <option value="">All Datasets</option>

                            @foreach($datasets as $dataset)

                                <option value="{{ $dataset->id }}"
                                    {{ request('dataset_id') == $dataset->id ? 'selected' : '' }}>

                                    {{ $dataset->name ?? $dataset->file_name }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="col-md-2">

                        <label class="form-label">Period</label>

                        <select name="period" id="period" class="form-select">

                            <option value="all" {{ ($filterPeriod ?? 'all') == 'all' ? 'selected' : '' }}>
                                All Time
                            </option>

                            <option value="7" {{ ($filterPeriod ?? '') == '7' ? 'selected' : '' }}>
                                Last 7 Days
                            </option>

                            <option value="30" {{ ($filterPeriod ?? '') == '30' ? 'selected' : '' }}>
                                Last 30 Days
                            </option>

                            <option value="90" {{ ($filterPeriod ?? '') == '90' ? 'selected' : '' }}>
                                Last 90 Days
                            </option>

                            <option value="custom" {{ ($filterPeriod ?? '') == 'custom' ? 'selected' : '' }}>
                                Custom Date
                            </option>

                        </select>

                    </div>

                    <div class="col-md-2 custom-date">

                        <label class="form-label">From Date</label>

                        <input type="date"
                               name="from_date"
                               class="form-control"
                               value="{{ request('from_date') }}">

                    </div>

                    <div class="col-md-2 custom-date">

                        <label class="form-label">To Date</label>

                        <input type="date"
                               name="to_date"
                               class="form-control"
                               value="{{ request('to_date') }}">

                    </div>

                    <div class="col-md-3 d-flex align-items-end gap-2">

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle"></i>
                            Apply Filters
                        </button>

                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    {{-- KPI CARDS --}}

    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card border-top border-4 border-primary">
                <div class="card-body">

                    <h6 class="text-muted">
                        <i class="bi bi-currency-rupee"></i>
                        Total Revenue
                    </h6>

                    <div class="kpi-value text-primary">
                        ₹{{ number_format($totalRevenue ?? 0, 2) }}
                    </div>

                    <small class="text-muted">Overall sales revenue</small>

                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card border-top border-4 border-success">
                <div class="card-body">

                    <h6 class="text-muted">
                        <i class="bi bi-wallet2"></i>
                        Total Profit
                    </h6>

                    <div class="kpi-value text-success">
                        ₹{{ number_format($totalProfit ?? 0, 2) }}
                    </div>

                    <small class="text-muted">Total business profit</small>

                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card border-top border-4 border-warning">
                <div class="card-body">

                    <h6 class="text-muted">
                        <i class="bi bi-cart-check"></i>
                        Total Sales
                    </h6>

                    <div class="kpi-value text-warning">
                        {{ number_format($totalSales ?? 0) }}
                    </div>

                    <small class="text-muted">Total sales records</small>

                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card border-top border-4 border-info">
                <div class="card-body">

                    <h6 class="text-muted">
                        <i class="bi bi-database"></i>
                        Total Datasets
                    </h6>

                    <div class="kpi-value text-info">
                        {{ number_format($totalDatasets ?? 0) }}
                    </div>

                    <small class="text-muted">Available datasets</small>

                </div>
            </div>
        </div>

    </div>

    {{-- REVENUE AND CATEGORY CHARTS --}}

    <div class="row g-4 mb-4">

        <div class="col-lg-8">

            <div class="card h-100">
                <div class="card-body">

                    <h5 class="section-title">
                        <i class="bi bi-bar-chart-line"></i>
                        Monthly Revenue and Profit
                    </h5>

                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>

                </div>
            </div>

        </div>

        <div class="col-lg-4">

            <div class="card h-100">
                <div class="card-body">

                    <h5 class="section-title">
                        <i class="bi bi-pie-chart"></i>
                        Category Revenue
                    </h5>

                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>

                </div>
            </div>

        </div>

    </div>

    {{-- PRODUCT PERFORMANCE --}}

    <div class="row mb-4">

        <div class="col-12">

            <div class="card">
                <div class="card-body">

                    <h5 class="section-title">
                        <i class="bi bi-box-seam"></i>
                        Top Product Performance
                    </h5>

                    <div class="chart-container mb-4">
                        <canvas id="productChart"></canvas>
                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped table-hover">

                            <thead class="table-dark">
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Revenue</th>
                                    <th>Profit</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($topProducts as $product)

                                    <tr>

                                        <td>{{ $product->product_name }}</td>

                                        <td>
                                            {{ number_format($product->total_quantity ?? 0) }}
                                        </td>

                                        <td>
                                            ₹{{ number_format($product->total_revenue ?? 0, 2) }}
                                        </td>

                                        <td class="{{ ($product->total_profit ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                            ₹{{ number_format($product->total_profit ?? 0, 2) }}
                                        </td>

                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            No product data available.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

        </div>

    </div>

    {{-- AI BUSINESS INSIGHTS --}}

    <div class="card mb-4 ai-section">
        <div class="card-body">

            <h5 class="section-title">
                <i class="bi bi-lightbulb text-warning"></i>
                AI Business Insights
            </h5>

            <p class="ai-description">
                Generate an AI summary of revenue, profit, products and category performance.
            </p>

            <button class="btn btn-primary" id="generateInsights">
                <i class="bi bi-stars"></i>
                Generate AI Insights
            </button>

            <div id="insightsLoading" class="mt-3 text-primary loading-text" style="display:none;">
                <span class="spinner-border spinner-border-sm"></span>
                Generating AI insights...
            </div>

            <div id="insightsResult" class="result-box mt-3" style="display:none;"></div>

        </div>
    </div>

    {{-- AI BUSINESS RECOMMENDATIONS --}}

    <div class="card mb-4 ai-section">
        <div class="card-body">

            <h5 class="section-title">
                <i class="bi bi-graph-up-arrow text-success"></i>
                AI Business Recommendations
            </h5>

            <p class="ai-description">
                Get recommendations to improve business performance.
            </p>

            <button class="btn btn-success" id="generateRecommendations">
                <i class="bi bi-robot"></i>
                Generate Recommendations
            </button>

            <div id="recommendationsLoading" class="mt-3 text-primary loading-text" style="display:none;">
                <span class="spinner-border spinner-border-sm"></span>
                Generating recommendations...
            </div>

            <div id="recommendationsResult" class="result-box mt-3" style="display:none;"></div>

        </div>
    </div>

    {{-- SALES FORECAST --}}

    <div class="card mb-4 ai-section">
        <div class="card-body">

            <h5 class="section-title">
                <i class="bi bi-activity text-primary"></i>
                Machine Learning Sales Forecast
            </h5>

            <p class="ai-description">
                Predict future revenue using Python and Scikit-learn.
            </p>

            <button class="btn btn-primary" id="generateForecast">
                <i class="bi bi-calendar3"></i>
                Generate Sales Forecast
            </button>

            <div id="forecastLoading" class="mt-3 text-primary loading-text" style="display:none;">
                <span class="spinner-border spinner-border-sm"></span>
                Generating forecast...
            </div>

            <div id="forecastError" class="alert alert-danger mt-3" style="display:none;"></div>

            <div id="forecastResults" style="display:none;">

                <div class="row g-3 mt-3">

                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6>Average Predicted Revenue</h6>
                                <h4 id="averageForecast">₹0</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6>Final Predicted Revenue</h6>
                                <h4 id="finalForecast">₹0</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6>Expected Growth</h6>
                                <h4 id="forecastGrowth">0%</h4>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="alert alert-info mt-3">

                    <strong>Trend:</strong>
                    <span id="forecastTrend"></span>

                    <hr>

                    <strong>AI Insight:</strong>
                    <p id="forecastInsight" class="mb-0"></p>

                </div>

                <div class="chart-container">
                    <canvas id="forecastChart"></canvas>
                </div>

                <div class="table-responsive mt-4">

                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>Month</th>
                                <th>Revenue</th>
                                <th>Type</th>
                            </tr>
                        </thead>

                        <tbody id="forecastTable"></tbody>

                    </table>

                </div>

            </div>

        </div>
    </div>

    {{-- ANOMALY DETECTION --}}

    <div class="card mb-4 ai-section">
        <div class="card-body">

            <h5 class="section-title">
                <i class="bi bi-exclamation-triangle text-warning"></i>
                Sales Anomaly Detection
            </h5>

            <p class="ai-description">
                Identify unusual sales patterns using Isolation Forest.
            </p>

            <button class="btn btn-warning" id="detectAnomalies">
                <i class="bi bi-search"></i>
                Detect Sales Anomalies
            </button>

            <div id="anomalyLoading" class="mt-3 text-primary loading-text" style="display:none;">
                <span class="spinner-border spinner-border-sm"></span>
                Detecting anomalies...
            </div>

            <div id="anomalyError" class="alert alert-danger mt-3" style="display:none;"></div>

            <div id="anomalyResults" style="display:none;">

                <div class="alert alert-info mt-3">

                    <strong>Total Records:</strong>
                    <span id="anomalyTotal">0</span>

                    <br>

                    <strong>Anomalies Found:</strong>
                    <span id="anomalyCount">0</span>

                    <br>

                    <strong>Normal Records:</strong>
                    <span id="normalCount">0</span>

                </div>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>Product</th>
                                <th>Revenue</th>
                                <th>Status</th>
                                <th>Message</th>
                            </tr>
                        </thead>

                        <tbody id="anomalyTable"></tbody>

                    </table>

                </div>

            </div>

        </div>
    </div>

    {{-- CUSTOMER SEGMENTATION --}}

    <div class="card mb-4 ai-section">
        <div class="card-body">

            <h5 class="section-title">
                <i class="bi bi-people text-info"></i>
                Customer Segmentation
            </h5>

            <p class="ai-description">
                Group customers based on spending and purchase behavior using K-Means clustering.
            </p>

            <button class="btn btn-info" id="generateSegmentation">
                <i class="bi bi-diagram-3"></i>
                Generate Customer Segmentation
            </button>

            <div id="segmentationLoading" class="mt-3 text-primary loading-text" style="display:none;">
                <span class="spinner-border spinner-border-sm"></span>
                Processing customer segmentation...
            </div>

            <div id="segmentationError" class="alert alert-danger mt-3" style="display:none;"></div>

            <div id="segmentationResults" style="display:none;">

                <div class="alert alert-info mt-3">

                    <strong>Total Customers:</strong>
                    <span id="segmentationTotal">0</span>

                </div>

                <div class="chart-container mb-4">
                    <canvas id="segmentationChart"></canvas>
                </div>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>Customer ID</th>
                                <th>Customer Name</th>
                                <th>Total Spent</th>
                                <th>Total Orders</th>
                                <th>Segment</th>
                            </tr>
                        </thead>

                        <tbody id="segmentationTable"></tbody>

                    </table>

                </div>

            </div>

        </div>
    </div>

    {{-- FOOTER --}}

    <footer class="text-center text-muted py-4">

        <i class="bi bi-graph-up"></i>
        AI Business Analytics Platform
        &copy; {{ date('Y') }}

        <div class="mt-1">
            Powered by Laravel, Python, Scikit-learn and Local AI
        </div>

    </footer>

</div>

<script>

/* ==========================================
   GLOBAL CONFIGURATION
========================================== */

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

const dashboardFilters = {
    dataset_id: @json(request('dataset_id')),
    period: @json(request('period', 'all')),
    from_date: @json(request('from_date')),
    to_date: @json(request('to_date'))
};

/* ==========================================
   CHART COLOURS
========================================== */

const chartColors = [
    '#2563eb',
    '#16a34a',
    '#f59e0b',
    '#ef4444',
    '#8b5cf6',
    '#06b6d4',
    '#ec4899',
    '#14b8a6',
    '#f97316',
    '#64748b',
    '#a855f7',
    '#84cc16'
];

/* ==========================================
   COMMON FUNCTIONS
========================================== */

function formatCurrency(value) {

    return '₹' + Number(value || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

}

function escapeHtml(value) {

    return String(value ?? '').replace(/[&<>"']/g, function(char) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];

    });

}

async function postRequest(url) {

    const response = await fetch(url, {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },

        body: JSON.stringify(dashboardFilters)

    });

    let result;

    try {
        result = await response.json();
    } catch (error) {
        throw new Error('Server returned an invalid response.');
    }

    if (!response.ok) {
        throw new Error(result.message || result.error || 'Request failed.');
    }

    return result;

}

function setLoading(button, loadingId, isLoading) {

    button.disabled = isLoading;

    document.getElementById(loadingId).style.display =
        isLoading ? 'block' : 'none';

}

function showError(elementId, message) {

    const element = document.getElementById(elementId);

    element.textContent = message;

    element.style.display = 'block';

}

/* ==========================================
   DATE FILTER VISIBILITY
========================================== */

function updateDateFields() {

    const period = document.getElementById('period').value;

    document.querySelectorAll('.custom-date').forEach(element => {

        element.style.display =
            period === 'custom' ? '' : 'none';

    });

}

document.getElementById('period').addEventListener(
    'change',
    updateDateFields
);

updateDateFields();

/* ==========================================
   CHART DEFAULTS
========================================== */

Chart.defaults.font.family =
    'system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif';

Chart.defaults.color = '#64748b';

/* ==========================================
   1. MONTHLY REVENUE CHART
========================================== */

new Chart(document.getElementById('revenueChart'), {

    type: 'bar',

    data: {

        labels: @json($monthlyLabels ?? []),

        datasets: [

            {
                label: 'Revenue',
                data: @json($monthlyRevenue ?? []),
                backgroundColor: '#2563eb',
                borderColor: '#1d4ed8',
                borderRadius: 5
            },

            {
                label: 'Profit',
                data: @json($monthlyProfit ?? []),
                backgroundColor: '#16a34a',
                borderColor: '#15803d',
                borderRadius: 5
            }

        ]

    },

    options: {

        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'top'
            }
        },

        scales: {
            y: {
                beginAtZero: true
            }
        }

    }

});

/* ==========================================
   2. CATEGORY DOUGHNUT CHART
   COLOUR ISSUE CORRECTED
========================================== */

const categoryLabels = @json($categoryLabels ?? []);
const categoryRevenue = @json($categoryRevenue ?? []);

const categoryCanvas = document.getElementById('categoryChart');

new Chart(categoryCanvas, {

    type: 'doughnut',

    data: {

        labels: categoryLabels,

        datasets: [{

            label: 'Revenue by Category',

            data: categoryRevenue,

            backgroundColor: categoryLabels.map(
                (label, index) => chartColors[index % chartColors.length]
            ),

            hoverBackgroundColor: categoryLabels.map(
                (label, index) => chartColors[index % chartColors.length]
            ),

            borderColor: '#ffffff',

            borderWidth: 3,

            hoverOffset: 12

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: true,
                position: 'bottom'
            },

            tooltip: {
                enabled: true
            }

        }

    }

});

/* ==========================================
   3. TOP PRODUCTS CHART
========================================== */

new Chart(document.getElementById('productChart'), {

    type: 'bar',

    data: {

        labels: @json($productLabels ?? []),

        datasets: [{

            label: 'Quantity Sold',

            data: @json($productQuantities ?? []),

            backgroundColor: chartColors,

            borderRadius: 5

        }]

    },

    options: {

        indexAxis: 'y',

        responsive: true,

        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            x: {
                beginAtZero: true
            }
        }

    }

});

/* ==========================================
   4. AI BUSINESS INSIGHTS
========================================== */

document.getElementById('generateInsights').addEventListener(
    'click',
    async function() {

        const button = this;
        const output = document.getElementById('insightsResult');

        setLoading(button, 'insightsLoading', true);

        output.style.display = 'none';

        try {

            const result = await postRequest(
                "{{ route('dashboard.ai-insights') }}"
            );

            output.textContent =
                result.insights ||
                result.message ||
                JSON.stringify(result, null, 2);

        } catch (error) {

            output.textContent =
                'Unable to generate AI insights: ' + error.message;

        } finally {

            output.style.display = 'block';

            setLoading(button, 'insightsLoading', false);

        }

    }
);

/* ==========================================
   5. AI BUSINESS RECOMMENDATIONS
========================================== */

document.getElementById('generateRecommendations').addEventListener(
    'click',
    async function() {

        const button = this;
        const output = document.getElementById('recommendationsResult');

        setLoading(button, 'recommendationsLoading', true);

        output.style.display = 'none';

        try {

            const result = await postRequest(
                "{{ route('business-recommendations.generate') }}"
            );

            output.textContent =
                result.recommendations ||
                result.message ||
                JSON.stringify(result, null, 2);

        } catch (error) {

            output.textContent =
                'Unable to generate recommendations: ' + error.message;

        } finally {

            output.style.display = 'block';

            setLoading(button, 'recommendationsLoading', false);

        }

    }
);

/* ==========================================
   6. MACHINE LEARNING SALES FORECAST
========================================== */

let forecastChart = null;

document.getElementById('generateForecast').addEventListener(
    'click',
    async function() {

        const button = this;

        const results = document.getElementById('forecastResults');

        const errorBox = document.getElementById('forecastError');

        setLoading(button, 'forecastLoading', true);

        results.style.display = 'none';

        errorBox.style.display = 'none';

        try {

            const result = await postRequest(
                "{{ route('sales-forecast.generate') }}"
            );

            document.getElementById('averageForecast').textContent =
                formatCurrency(result.average_predicted_revenue);

            document.getElementById('finalForecast').textContent =
                formatCurrency(result.final_predicted_revenue);

            document.getElementById('forecastGrowth').textContent =
                Number(result.expected_growth_percentage || 0).toFixed(2) + '%';

            document.getElementById('forecastTrend').textContent =
                result.trend || 'Not available';

            document.getElementById('forecastInsight').textContent =
                result.insight || 'No insight available.';

            const historical = result.historical || [];

            const forecast = result.forecast || [];

            const labels = [
                ...historical.map(item => item.month),
                ...forecast.map(item => item.month)
            ];

            const historicalValues = [
                ...historical.map(item => Number(item.revenue || 0)),
                ...forecast.map(() => null)
            ];

            const forecastValues = [
                ...historical.map(() => null),
                ...forecast.map(item => Number(item.revenue || 0))
            ];

            if (forecastChart) {
                forecastChart.destroy();
            }

            forecastChart = new Chart(
                document.getElementById('forecastChart'),
                {

                    type: 'line',

                    data: {

                        labels: labels,

                        datasets: [

                            {
                                label: 'Historical Revenue',
                                data: historicalValues,
                                borderColor: '#2563eb',
                                backgroundColor: 'rgba(37, 99, 235, .12)',
                                fill: true,
                                tension: .3
                            },

                            {
                                label: 'Predicted Revenue',
                                data: forecastValues,
                                borderColor: '#16a34a',
                                backgroundColor: 'rgba(22, 163, 74, .12)',
                                borderDash: [5, 5],
                                tension: .3
                            }

                        ]

                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }

                }
            );

            const table = document.getElementById('forecastTable');

            table.innerHTML = '';

            const forecastRows = [
                ...historical.map(item => ({
                    ...item,
                    type: 'Historical'
                })),

                ...forecast.map(item => ({
                    ...item,
                    type: 'Predicted'
                }))
            ];

            forecastRows.forEach(item => {

                const row = document.createElement('tr');

                const typeClass =
                    item.type === 'Predicted' ? 'bg-success' : 'bg-primary';

                row.innerHTML = `
                    <td>${escapeHtml(item.month)}</td>
                    <td>${formatCurrency(item.revenue)}</td>
                    <td>
                        <span class="badge ${typeClass}">
                            ${escapeHtml(item.type)}
                        </span>
                    </td>
                `;

                table.appendChild(row);

            });

            results.style.display = 'block';

        } catch (error) {

            showError(
                'forecastError',
                'Forecast failed: ' + error.message
            );

        } finally {

            setLoading(button, 'forecastLoading', false);

        }

    }
);

/* ==========================================
   7. SALES ANOMALY DETECTION
========================================== */

document.getElementById('detectAnomalies').addEventListener(
    'click',
    async function() {

        const button = this;

        const results = document.getElementById('anomalyResults');

        const errorBox = document.getElementById('anomalyError');

        const table = document.getElementById('anomalyTable');

        setLoading(button, 'anomalyLoading', true);

        results.style.display = 'none';

        errorBox.style.display = 'none';

        try {

            const result = await postRequest(
                "{{ route('sales-anomalies.detect') }}"
            );

            const records = result.results || result.anomalies_list || [];

            document.getElementById('anomalyTotal').textContent =
                result.total_records ?? records.length;

            document.getElementById('anomalyCount').textContent =
                result.anomaly_count ?? 0;

            document.getElementById('normalCount').textContent =
                result.normal_count ?? 0;

            table.innerHTML = '';

            records.forEach(item => {

                const isAnomaly =
                    String(item.status || '').toLowerCase() === 'anomaly';

                const row = document.createElement('tr');

                row.innerHTML = `

                    <td>
                        ${escapeHtml(item.product_name || 'Unknown')}
                    </td>

                    <td>
                        ${formatCurrency(item.revenue ?? item.total_amount)}
                    </td>

                    <td>
                        <span class="badge ${
                            isAnomaly ? 'bg-danger' : 'bg-success'
                        }">
                            ${escapeHtml(item.status || 'Normal')}
                        </span>
                    </td>

                    <td>
                        ${escapeHtml(item.message || '')}
                    </td>

                `;

                table.appendChild(row);

            });

            results.style.display = 'block';

        } catch (error) {

            showError(
                'anomalyError',
                'Anomaly detection failed: ' + error.message
            );

        } finally {

            setLoading(button, 'anomalyLoading', false);

        }

    }
);

/* ==========================================
   8. CUSTOMER SEGMENTATION
========================================== */

let segmentationChart = null;

document.getElementById('generateSegmentation').addEventListener(
    'click',
    async function() {

        const button = this;

        const results = document.getElementById('segmentationResults');

        const errorBox = document.getElementById('segmentationError');

        const table = document.getElementById('segmentationTable');

        setLoading(button, 'segmentationLoading', true);

        results.style.display = 'none';

        errorBox.style.display = 'none';

        try {

            const result = await postRequest(
                "{{ route('customer-segmentation.generate') }}"
            );

            const customers = result.customers || [];

            const summary = result.segment_summary || {};

            document.getElementById('segmentationTotal').textContent =
                result.total_customers ?? customers.length;

            table.innerHTML = '';

            customers.forEach(customer => {

                const row = document.createElement('tr');

                row.innerHTML = `

                    <td>${escapeHtml(customer.customer_id)}</td>

                    <td>${escapeHtml(customer.customer_name || 'Unknown')}</td>

                    <td>${formatCurrency(customer.total_spent)}</td>

                    <td>${Number(customer.total_orders || 0)}</td>

                    <td>
                        <span class="badge bg-info text-dark">
                            ${escapeHtml(customer.segment || 'Unassigned')}
                        </span>
                    </td>

                `;

                table.appendChild(row);

            });

            /*
             * Supports segment_summary in this format:
             * {
             *   "High Value": 10,
             *   "Medium Value": 20,
             *   "Low Value": 5
             * }
             *
             * Also supports objects containing count.
             */

            const segmentLabels = Object.keys(summary);

            const segmentValues = Object.values(summary).map(value => {

                return typeof value === 'object' && value !== null
                    ? Number(value.count || 0)
                    : Number(value || 0);

            });

            if (segmentationChart) {
                segmentationChart.destroy();
            }

            segmentationChart = new Chart(
                document.getElementById('segmentationChart'),
                {

                    type: 'doughnut',

                    data: {

                        labels: segmentLabels,

                        datasets: [{

                            label: 'Customers',

                            data: segmentValues,

                            backgroundColor: segmentLabels.map(
                                (label, index) =>
                                    chartColors[index % chartColors.length]
                            ),

                            hoverBackgroundColor: segmentLabels.map(
                                (label, index) =>
                                    chartColors[index % chartColors.length]
                            ),

                            borderColor: '#ffffff',

                            borderWidth: 3,

                            hoverOffset: 12

                        }]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {
                                display: true,
                                position: 'bottom'
                            },

                            tooltip: {
                                enabled: true
                            }

                        }

                    }

                }
            );

            results.style.display = 'block';

        } catch (error) {

            showError(
                'segmentationError',
                'Customer segmentation failed: ' + error.message
            );

        } finally {

            setLoading(button, 'segmentationLoading', false);

        }

    }
);

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
