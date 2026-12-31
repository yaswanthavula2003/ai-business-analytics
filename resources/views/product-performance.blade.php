<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Product Performance | AI Business Analytics</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="fw-bold">Product Performance Analysis</h2>

            <p class="text-muted mb-0">
                Analyze product sales, revenue and profitability.
            </p>
        </div>

        <a href="{{ route('dashboard') }}"
           class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>


    <!-- KPI Cards -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Products</h6>

                    <h3 class="fw-bold">
                        {{ $totalProducts }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Revenue</h6>

                    <h3 class="fw-bold text-success">
                        ₹{{ number_format($totalRevenue, 2) }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Profit</h6>

                    <h3 class="fw-bold text-primary">
                        ₹{{ number_format($totalProfit, 2) }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Units Sold</h6>

                    <h3 class="fw-bold">
                        {{ number_format($totalQuantity) }}
                    </h3>
                </div>
            </div>
        </div>

    </div>


    <!-- AI Product Recommendations -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h5 class="fw-bold">
                AI Product Recommendations
            </h5>

            <p class="text-muted">
                Generate intelligent business recommendations using your
                local Qwen AI model.
            </p>

            <button
                type="button"
                id="generateRecommendations"
                class="btn btn-primary">

                Generate AI Recommendations

            </button>

            <div id="recommendationLoading"
                 class="mt-3 text-primary"
                 style="display:none;">

                Analyzing product performance. Please wait...

            </div>

            <div id="recommendationResult"
                 class="mt-3"
                 style="white-space:pre-wrap;">

            </div>

        </div>

    </div>

<!-- Product Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body">

        <h5 class="fw-bold mb-3">Filter Products</h5>

        <form method="GET"
              action="{{ route('product-performance.index') }}"
              class="row g-3">

            <div class="col-md-5">
                <label class="form-label">Product Name</label>

                <input
                    type="text"
                    name="product_name"
                    class="form-control"
                    placeholder="Search product..."
                    value="{{ request('product_name') }}">
            </div>

            <div class="col-md-4">
                <label class="form-label">Category</label>

                <select name="category" class="form-select">

                    <option value="">All Categories</option>

                    @foreach($categories as $category)
                        <option
                            value="{{ $category }}"
                            {{ request('category') == $category ? 'selected' : '' }}>

                            {{ $category }}

                        </option>
                    @endforeach

                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end gap-2">

                <button type="submit" class="btn btn-primary">
                    Filter
                </button>

                <a href="{{ route('product-performance.index') }}"
                   class="btn btn-secondary">
                    Reset
                </a>

            </div>

        </form>

        <div class="mt-3">
            <a href="{{ route('product-performance.export', request()->query()) }}"
               class="btn btn-success">

                Export CSV

            </a>
        </div>

    </div>
</div>


    <!-- Product Revenue Chart -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h5 class="fw-bold mb-3">
                Product Revenue Chart
            </h5>

            @if($products->isEmpty())

                <p class="text-muted">
                    No product data available.
                </p>

            @else

                <canvas id="productChart"></canvas>

            @endif

        </div>

    </div>


    <!-- Product Details -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h5 class="fw-bold mb-3">
                Product Details
            </h5>

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Quantity Sold</th>
                            <th>Total Sales</th>
                            <th>Revenue</th>
                            <th>Profit</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse($products as $index => $product)

                            <tr>

                                <td>{{ $index + 1 }}</td>

                                <td class="fw-semibold">
                                    {{ $product->product_name }}
                                </td>

                                <td>
                                    {{ number_format($product->total_quantity) }}
                                </td>

                                <td>
                                    {{ number_format($product->total_sales) }}
                                </td>

                                <td class="text-success fw-semibold">
                                    ₹{{ number_format($product->total_revenue, 2) }}
                                </td>

                                <td class="text-primary fw-semibold">
                                    ₹{{ number_format($product->total_profit, 2) }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    No product records found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- JavaScript -->
<script>

const products = @json($products);


// Product Revenue Chart
@if($products->isNotEmpty())

new Chart(document.getElementById('productChart'), {

    type: 'bar',

    data: {

        labels: products.map(item => item.product_name),

        datasets: [{

            label: 'Product Revenue',

            data: products.map(item => Number(item.total_revenue)),

            borderWidth: 1

        }]

    },

    options: {

        responsive: true,

        indexAxis: 'y',

        plugins: {

            legend: {
                display: true
            }

        },

        scales: {

            x: {
                beginAtZero: true
            }

        }

    }

});

@endif



// AI Product Recommendations
document.getElementById('generateRecommendations')
    .addEventListener('click', async function () {

        const button = this;

        const result = document.getElementById('recommendationResult');

        const loading = document.getElementById('recommendationLoading');

        button.disabled = true;

        button.innerText = 'Generating Recommendations...';

        result.innerText = '';

        loading.style.display = 'block';

        try {

            const response = await fetch(
                "{{ route('product-recommendations.generate') }}",
                {

                    method: 'POST',

                    headers: {

                        'X-CSRF-TOKEN':
                            document.querySelector(
                                'meta[name="csrf-token"]'
                            ).content,

                        'Accept': 'application/json',

                        'Content-Type': 'application/json'

                    },

                    body: JSON.stringify({})

                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || 'Unable to generate recommendations.'
                );

            }

            result.innerText = data.recommendations ||
                'No recommendations were returned by AI.';

        } catch (error) {

            result.innerText =
                'AI Recommendation Error: ' + error.message;

        } finally {

            loading.style.display = 'none';

            button.disabled = false;

            button.innerText = 'Generate AI Recommendations';

        }

    });

</script>

</body>

</html>
