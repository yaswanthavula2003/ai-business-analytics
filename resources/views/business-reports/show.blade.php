
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $report->title }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .report-content {
            white-space: pre-wrap;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }
    </style>

</head>

<body>

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2>{{ $report->title }}</h2>

            <p class="text-muted mb-0">

                Generated:
                {{ $report->generated_at?->format('d M Y H:i') }}

            </p>

        </div>

        <div class="d-flex gap-2 mt-3 mt-md-0">

            <a href="{{ route('business-reports.index') }}"
               class="btn btn-outline-primary">

                Back to Reports

            </a>

            <a href="{{ route('business-reports.download', $report->id) }}"
               class="btn btn-success">

                Download PDF

            </a>

        </div>

    </div>


    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="mb-4">
                Business Performance Analysis
            </h5>

            <div class="report-content">

                {{ data_get($report->results, 'report_content', 'Report content unavailable.') }}

            </div>

        </div>

    </div>

</div>

</body>

</html>
