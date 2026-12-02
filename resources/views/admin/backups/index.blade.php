@extends('layouts.app')

@section('content')

{{-- MEMBER 4 - BACKUP AND RESTORE PAGE --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-purple">Backup and Restore</h2>
        <p class="text-muted mb-0">
            Save a copy of all the data, or bring back an older copy.
        </p>
    </div>

    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
        Back to Dashboard
    </a>
</div>

{{-- success and error messages --}}
@include('tasks._messages')

{{-- make a new backup --}}
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-1">Create a backup</h5>
            <p class="text-muted mb-0 small">
                Do this every day after closing. Download the file and keep a copy on a flash drive.
            </p>
        </div>

        <form action="{{ route('admin.backups.store') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-purple"
                    onclick="this.disabled = true; this.form.submit();">
                Create Backup Now
            </button>
        </form>
    </div>
</div>

{{-- the list of backups --}}
<div class="card">
    <div class="card-top p-3">
        <strong>Saved backups</strong>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>File</th>
                    <th>Date made</th>
                    <th>Size</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($backups as $backup)
                    <tr>
                        <td>{{ $backup['name'] }}</td>
                        <td>{{ $backup['date'] }}</td>
                        <td>{{ $backup['size'] }} KB</td>
                        <td class="text-end">
                            <a href="{{ route('admin.backups.download', $backup['name']) }}"
                               class="btn btn-sm btn-outline-secondary">Download</a>

                            <form action="{{ route('admin.backups.restore', $backup['name']) }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('Restore this backup? The current data will be replaced. A new backup of the current data is saved first.');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            No backups yet. Click "Create Backup Now".
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
