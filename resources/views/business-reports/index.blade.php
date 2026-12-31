
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>AI Business Reports</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>AI Business Reports</h2>
            <p class="text-muted mb-0">
                Generate, view, download and manage business reports.
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="btn btn-outline-primary">
            Back to Dashboard
        </a>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Error Message -->
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Validation Errors -->
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Generate Report -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="mb-3">Generate New AI Report</h5>

            <form method="POST"
                  action="{{ route('business-reports.generate') }}">

                @csrf

                <label class="form-label">Select Dataset</label>

                <select name="dataset_id" class="form-select mb-3">

                    <option value="">All Datasets</option>

                    @foreach($datasets as $dataset)
                        <option value="{{ $dataset->id }}"
                            {{ old('dataset_id') == $dataset->id ? 'selected' : '' }}>
                            {{ $dataset->name }}
                        </option>
                    @endforeach

                </select>

                <button type="submit" class="btn btn-primary">
                    Generate AI Business Report
                </button>

            </form>

        </div>
    </div>

    <!-- Previously Generated Reports -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="mb-3">Previously Generated Reports</h5>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Report ID</th>
                            <th>Title</th>
                            <th>Report Type</th>
                            <th>Generated Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($reports as $report)

                            <tr>

                                <td>{{ $report->id }}</td>

                                <td>{{ $report->title }}</td>

                                <td>
                                    <span class="badge bg-info text-dark">
                                        {{ $report->report_type }}
                                    </span>
                                </td>

                                <td>
                                    {{ $report->generated_at?->format('d M Y H:i') ?? 'N/A' }}
                                </td>

                                <td>

                                    <!-- View Report -->
                                    <a href="{{ route('business-reports.show', $report->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        View
                                    </a>

                                    <!-- Download PDF -->
                                    <a href="{{ route('business-reports.download', $report->id) }}"
                                       class="btn btn-sm btn-outline-success">
                                        PDF
                                    </a>

                                    <!-- Delete Report -->
                                    <form action="{{ route('business-reports.destroy', $report->id) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this report?');">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5"
                                    class="text-center text-muted py-4">

                                    No business reports generated yet.

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
