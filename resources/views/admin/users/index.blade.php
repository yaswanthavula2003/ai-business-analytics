<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin - User Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Admin User Management</h2>
            <p class="text-muted mb-0">Manage platform users and their roles.</p>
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

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Current Role</th>
                            <th>Change Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($users as $user)

                            <tr>

                                <td>{{ $user->id }}</td>

                                <td>{{ $user->name }}</td>

                                <td>{{ $user->email }}</td>

                                <td>
                                    <span class="badge bg-primary">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>

                                <td>

                                    @if($user->id !== auth()->id())

                                        <form method="POST"
                                              action="{{ route('admin.users.update-role', $user->id) }}"
                                              class="d-flex gap-2">

                                            @csrf
                                            @method('PUT')

                                            <select name="role" class="form-select form-select-sm">

                                                <option value="admin"
                                                    {{ $user->role === 'admin' ? 'selected' : '' }}>
                                                    Admin
                                                </option>

                                                <option value="manager"
                                                    {{ $user->role === 'manager' ? 'selected' : '' }}>
                                                    Manager
                                                </option>

                                                <option value="analyst"
                                                    {{ $user->role === 'analyst' ? 'selected' : '' }}>
                                                    Analyst
                                                </option>

                                            </select>

                                            <button type="submit"
                                                    class="btn btn-sm btn-success">
                                                Update
                                            </button>

                                        </form>

                                    @else

                                        <span class="text-muted">Your account</span>

                                    @endif

                                </td>

                                <td>

                                    @if($user->id !== auth()->id())

                                        <form method="POST"
                                              action="{{ route('admin.users.destroy', $user->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this user?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger">
                                                Delete
                                            </button>

                                        </form>

                                    @else

                                        <span class="text-muted">Protected</span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="text-center">
                                    No users found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{ $users->links('pagination::bootstrap-5') }}

        </div>

    </div>

</div>

</body>
</html>
