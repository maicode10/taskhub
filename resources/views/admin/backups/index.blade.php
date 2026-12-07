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

                            {{-- Opens the styled confirmation modal instead of browser confirm() --}}
                            <button type="button"
                                    class="btn btn-sm btn-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#restoreBackupModal"
                                    data-url="{{ route('admin.backups.restore', $backup['name']) }}"
                                    data-name="{{ $backup['name'] }}">
                                Restore
                            </button>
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

{{-- Styled Restore Confirmation Modal matching MEDJ Print Shop theme --}}
<div class="modal fade" id="restoreBackupModal" tabindex="-1" aria-labelledby="restoreBackupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 4px; border: 1px solid #ddd;">
            <div class="modal-header bg-purple text-white py-2" style="border-radius: 3px 3px 0 0;">
                <h6 class="modal-title fw-bold mb-0" id="restoreBackupModalLabel">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>Confirm Restore
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <p class="mb-2">Restore <strong id="restoreBackupName"></strong>?</p>
                <p class="small text-muted mb-0">
                    The current data will be replaced. A new backup of the current data is saved first.
                </p>
            </div>

            <div class="modal-footer py-2" style="background-color: var(--paper);">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <form id="restoreBackupForm" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm"
                            onclick="this.disabled = true; this.form.submit();">
                        Yes, Restore Backup
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Pass the clicked backup file name and restore URL into the modal safely
    document.getElementById('restoreBackupModal').addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('restoreBackupName').textContent = button.getAttribute('data-name');
        document.getElementById('restoreBackupForm').action = button.getAttribute('data-url');
    });
</script>
@endpush

@endsection