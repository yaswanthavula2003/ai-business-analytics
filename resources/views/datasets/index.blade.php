<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Business Dataset Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .upload-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .table td {
            vertical-align: middle;
        }
    </style>
</head>

<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Business Dataset Management</h2>

        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
            Dashboard
        </a>
    </div>

    {{-- Success message --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error message --}}
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation errors --}}
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Upload form --}}
    <div class="upload-card mb-4">

        <h4 class="mb-3">Upload Sales CSV</h4>

        <form action="{{ route('datasets.store') }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf

            <div class="mb-3">

                <label class="form-label">Select CSV File</label>

                <input type="file"
                       name="file"
                       class="form-control"
                       accept=".csv,text/csv"
                       required>

            </div>

            <button type="submit" class="btn btn-primary">
                Upload Dataset
            </button>

        </form>

    </div>

    {{-- Uploaded datasets --}}
    <div class="upload-card">

        <h4 class="mb-3">Uploaded Datasets</h4>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Dataset Name</th>
                        <th>Original File</th>
                        <th>Rows</th>
                        <th>Status</th>
                        <th>Uploaded Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($datasets as $dataset)

                        <tr>

                            <td>{{ $dataset->id }}</td>

                            <td>
                                <strong>{{ $dataset->name }}</strong>
                            </td>

                            <td>{{ $dataset->original_filename }}</td>

                            <td>{{ $dataset->row_count }}</td>

                            <td>
                                @if($dataset->status === 'completed')
                                    <span class="badge bg-success">
                                        Completed
                                    </span>
                                @elseif($dataset->status === 'processing')
                                    <span class="badge bg-warning text-dark">
                                        Processing
                                    </span>
                                @else
                                    <span class="badge bg-secondary">
                                        {{ ucfirst($dataset->status) }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $dataset->created_at->format('d-m-Y H:i') }}
                            </td>

                            <td>

                                {{-- Rename button --}}
                                <button type="button"
                                        class="btn btn-sm btn-warning mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#renameModal{{ $dataset->id }}">
                                    Rename
                                </button>

                                {{-- Delete button --}}
                                <form action="{{ route('datasets.destroy', $dataset->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Are you sure you want to delete this dataset and all its sales records?');">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="btn btn-sm btn-danger mb-1">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                        {{-- Rename modal --}}
                        <div class="modal fade"
                             id="renameModal{{ $dataset->id }}"
                             tabindex="-1"
                             aria-hidden="true">

                            <div class="modal-dialog">

                                <div class="modal-content">

                                    <form action="{{ route('datasets.update', $dataset->id) }}"
                                          method="POST">

                                        @csrf
                                        @method('PUT')

                                        <div class="modal-header">

                                            <h5 class="modal-title">
                                                Rename Dataset
                                            </h5>

                                            <button type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal">
                                            </button>

                                        </div>

                                        <div class="modal-body">

                                            <label class="form-label">
                                                Dataset Name
                                            </label>

                                            <input type="text"
                                                   name="name"
                                                   class="form-control"
                                                   value="{{ $dataset->name }}"
                                                   maxlength="255"
                                                   required>

                                        </div>

                                        <div class="modal-footer">

                                            <button type="button"
                                                    class="btn btn-secondary"
                                                    data-bs-dismiss="modal">
                                                Cancel
                                            </button>

                                            <button type="submit"
                                                    class="btn btn-primary">
                                                Save Changes
                                            </button>

                                        </div>

                                    </form>

                                </div>

                            </div>

                        </div>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-4">
                                No datasets uploaded yet.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
