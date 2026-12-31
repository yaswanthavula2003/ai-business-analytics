<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Business Comparison</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Business Comparison</h2>
            <p class="text-muted mb-0">
                Compare the latest 30 days with the previous 30 days.
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
            Back to Dashboard
        </a>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Current Period</h5>
                    <p class="mb-0">
                        {{ $startDate->format('d M Y') }}
                        -
                        {{ $endDate->format('d M Y') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Previous Period</h5>
                    <p class="mb-0">
                        {{ $previousStartDate->format('d M Y') }}
                        -
                        {{ $previousEndDate->format('d M Y') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Revenue Growth</h5>
                    <h3>
                        {{ $revenueGrowth !== null
                            ? $revenueGrowth . '%'
                            : 'N/A' }}
                    </h3>
                    <p class="text-muted mb-0">
                        Current: ₹{{ number_format($current->revenue, 2) }}
                    </p>
                    <p class="text-muted">
                        Previous: ₹{{ number_format($previous->revenue, 2) }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Profit Growth</h5>
                    <h3>
                        {{ $profitGrowth !== null
                            ? $profitGrowth . '%'
                            : 'N/A' }}
                    </h3>
                    <p class="text-muted mb-0">
                        Current: ₹{{ number_format($current->profit, 2) }}
                    </p>
                    <p class="text-muted">
                        Previous: ₹{{ number_format($previous->profit, 2) }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Sales Growth</h5>
                    <h3>
                        {{ $salesGrowth !== null
                            ? $salesGrowth . '%'
                            : 'N/A' }}
                    </h3>
                    <p class="text-muted mb-0">
                        Current Sales: {{ $current->sales }}
                    </p>
                    <p class="text-muted">
                        Previous Sales: {{ $previous->sales }}
                    </p>
                </div>
            </div>
        </div>

    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="mb-3">Period Performance Chart</h5>
            <canvas id="comparisonChart"></canvas>
        </div>
    </div>

</div>

<script>
const current = @json($current);
const previous = @json($previous);

new Chart(document.getElementById('comparisonChart'), {
    type: 'bar',

    data: {
        labels: ['Revenue', 'Profit', 'Sales'],

        datasets: [
            {
                label: 'Previous 30 Days',
                data: [
                    Number(previous.revenue),
                    Number(previous.profit),
                    Number(previous.sales)
                ]
            },
            {
                label: 'Current 30 Days',
                data: [
                    Number(current.revenue),
                    Number(current.profit),
                    Number(current.sales)
                ]
            }
        ]
    },

    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

</body>
</html>
