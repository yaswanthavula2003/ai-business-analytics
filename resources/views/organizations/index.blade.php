<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Organizations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>My Organizations</h2>
            <p class="text-muted mb-0">Manage your business organizations.</p>
        </div>

        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Dashboard</a>
            <a href="{{ route('organizations.create') }}" class="btn btn-primary">
                + Create Organization
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @forelse($organizations as $organization)
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5>{{ $organization->name }}</h5>
                        <p class="text-muted mb-1">
                            {{ $organization->industry ?? 'Industry not specified' }}
                        </p>
                        <small>{{ $organization->email ?? 'No email provided' }}</small>
                    </div>

                    <div class="text-end">
                        <span class="badge bg-primary">
                            {{ ucfirst($organization->pivot->role) }}
                        </span>
                        <p class="text-muted small mt-2 mb-0">
                            Organization ID: {{ $organization->id }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-info">
            You haven't joined any organizations yet.
            <a href="{{ route('organizations.create') }}">Create your first organization</a>.
        </div>
    @endforelse

</div>

</body>
</html>
