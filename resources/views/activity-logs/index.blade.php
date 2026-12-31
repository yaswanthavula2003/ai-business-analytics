<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Activity Logs - AI Business Analytics</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>
        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        .main-container {
            padding: 30px;
        }

        .page-title {
            font-weight: 700;
            color: #25324b;
        }

        .activity-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
        }

        .table th {
            background: #f1f4f9;
            color: #475569;
            font-size: 13px;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            font-size: 13px;
        }

        .activity-badge {
            font-size: 11px;
            padding: 6px 9px;
            border-radius: 20px;
            font-weight: 600;
        }

        .login { background: #dbeafe; color: #1d4ed8; }
        .registration { background: #dcfce7; color: #15803d; }
        .logout { background: #f1f5f9; color: #475569; }
        .dataset_upload { background: #ede9fe; color: #6d28d9; }
        .report_generated { background: #d1fae5; color: #047857; }
        .report_downloaded { background: #fef3c7; color: #92400e; }
        .report_deleted { background: #fee2e2; color: #b91c1c; }
        .sales_csv_exported { background: #cffafe; color: #0e7490; }

        .filter-input {
            min-width: 180px;
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            background: #e0e7ff;
            color: #4338ca;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 8px;
        }

        @media(max-width: 768px) {
            .main-container {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container-fluid main-container">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

        <div>
            <h3 class="page-title">
                <i class="bi bi-clock-history me-2"></i>
                Activity Logs
            </h3>

            <p class="text-muted mb-0">
                Monitor user activities within
                {{ $organization->name }}
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left me-1"></i>
            Back to Dashboard
        </a>

    </div>

    <!-- Activity Summary -->
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="card activity-card">
                <div class="card-body">
                    <div class="text-muted small">Activities Found</div>
                    <h3 class="fw-bold mt-2">
                        {{ $activities->total() }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card activity-card">
                <div class="card-body">
                    <div class="text-muted small">Activity Types</div>
                    <h3 class="fw-bold mt-2">
                        {{ $actions->count() }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card activity-card">
                <div class="card-body">
                    <div class="text-muted small">Current Organization</div>
                    <h5 class="fw-bold mt-2">
                        {{ $organization->name }}
                    </h5>
                </div>
            </div>
        </div>

    </div>

    <!-- Filters -->
    <div class="card activity-card mb-4">

        <div class="card-body">

            <form method="GET"
                  action="{{ route('activity-logs.index') }}"
                  class="row g-3">

                <div class="col-md-5">

                    <label class="form-label fw-semibold">
                        Search Activities
                    </label>

                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search user, email or description..."
                           value="{{ request('search') }}">

                </div>

                <div class="col-md-4">

                    <label class="form-label fw-semibold">
                        Activity Type
                    </label>

                    <select name="action" class="form-select">

                        <option value="">All Activities</option>

                        @foreach($actions as $action)

                            <option value="{{ $action }}"
                                {{ request('action') == $action ? 'selected' : '' }}>

                                {{ ucwords(str_replace('_', ' ', $action)) }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-md-3 d-flex align-items-end gap-2">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>
                        Search
                    </button>

                    <a href="{{ route('activity-logs.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>

                </div>

            </form>

        </div>

    </div>

    <!-- Activity Table -->
    <div class="card activity-card">

        <div class="card-body">

            <h5 class="fw-bold mb-3">
                Recent Activities
            </h5>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>
                            <th>User</th>
                            <th>Activity</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Date & Time</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse($activities as $activity)

                            <tr>

                                <!-- User -->
                                <td>

                                    <div class="d-flex align-items-center">

                                        <span class="user-avatar">
                                            {{ strtoupper(substr($activity->user?->name ?? 'S', 0, 1)) }}
                                        </span>

                                        <div>
                                            <div class="fw-semibold">
                                                {{ $activity->user?->name ?? 'Deleted User' }}
                                            </div>

                                            <small class="text-muted">
                                                {{ $activity->user?->email ?? '-' }}
                                            </small>
                                        </div>

                                    </div>

                                </td>

                                <!-- Activity -->
                                <td>

                                    <span class="activity-badge {{ $activity->action }}">
                                        {{ ucwords(str_replace('_', ' ', $activity->action)) }}
                                    </span>

                                </td>

                                <!-- Description -->
                                <td>
                                    {{ $activity->description ?? '-' }}
                                </td>

                                <!-- IP -->
                                <td>
                                    {{ $activity->ip_address ?? '-' }}
                                </td>

                                <!-- Date -->
                                <td>
                                    <div>
                                        {{ $activity->created_at?->format('d M Y') }}
                                    </div>

                                    <small class="text-muted">
                                        {{ $activity->created_at?->format('h:i A') }}
                                    </small>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center py-5">

                                    <i class="bi bi-inbox fs-1 text-muted"></i>

                                    <h6 class="mt-3">
                                        No activity logs found
                                    </h6>

                                    <p class="text-muted small">
                                        User activities will appear here.
                                    </p>

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->
            <div class="mt-3">

                {{ $activities->links('pagination::bootstrap-5') }}

            </div>

        </div>

    </div>

</div>

</body>
</html>
