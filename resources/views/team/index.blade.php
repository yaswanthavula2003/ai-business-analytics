
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Team Management</h2>
            <p class="text-muted mb-0">
                Organization: {{ $organization->name }}
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
            Back to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0">Add Team Member</h5>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('team.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-5">
                        <label class="form-label">Select User</label>

                        <select name="user_id" class="form-select" required>
                            <option value="">Choose user</option>

                            @foreach($availableUsers as $availableUser)
                                <option value="{{ $availableUser->id }}">
                                    {{ $availableUser->name }}
                                    ({{ $availableUser->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Organization Role</label>

                        <select name="role" class="form-select" required>
                            <option value="analyst">Analyst</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            Add Member
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">Organization Members</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($members as $member)
                        <tr>
                            <td>{{ $member->name }}</td>

                            <td>{{ $member->email }}</td>

                            <td>
                                <span class="badge bg-primary">
                                    {{ ucfirst($member->pivot->role) }}
                                </span>
                            </td>

                            <td>
                                {{ $member->pivot->created_at?->format('d M Y') }}
                            </td>

                            <td>
                                <div class="d-flex gap-2">

                                    @if(auth()->id() !== $member->id)

                                        <form method="POST"
                                              action="{{ route('team.update-role', $member->id) }}">
                                            @csrf
                                            @method('PUT')

                                            <select name="role"
                                                    class="form-select form-select-sm"
                                                    onchange="this.form.submit()">

                                                <option value="admin"
                                                    @selected($member->pivot->role === 'admin')>
                                                    Admin
                                                </option>

                                                <option value="manager"
                                                    @selected($member->pivot->role === 'manager')>
                                                    Manager
                                                </option>

                                                <option value="analyst"
                                                    @selected($member->pivot->role === 'analyst')>
                                                    Analyst
                                                </option>

                                            </select>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('team.destroy', $member->id) }}"
                                              onsubmit="return confirm('Remove this team member?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-danger btn-sm">
                                                Remove
                                            </button>
                                        </form>

                                    @else
                                        <span class="text-muted">You</span>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                No team members found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <div class="card-body">
            {{ $members->links() }}
        </div>
    </div>

</div>

</body>
</html>
