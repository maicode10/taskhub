@extends('layouts.app')
@use('App\Support\TaskStages')

@section('content')

@include('tasks._messages')

{{-- Page title and the buttons --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="fw-bold text-purple mb-0">All Tasks</h2>

    <div class="d-flex gap-2">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
        <a href="{{ route('admin.tasks.create') }}" class="btn btn-purple">+ New Task</a>
    </div>
</div>

{{-- SEARCH BOX: GET, searched with Eloquent (prepared statements) --}}
<form action="{{ route('admin.tasks.index') }}" method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="search" value="{{ $search }}"
           class="form-control" placeholder="Search by title">
    <button class="btn btn-purple">Search</button>
</form>

@error('search')
    <div class="text-danger small mb-2">{{ $message }}</div>
@enderror

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Assigned to</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Stage</th>
                    <th>Due</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($tasks as $task)
                <tr>
                    {{-- {{ }} escapes the text, so <script> shows as plain text (blocks XSS) --}}
                    <td>{{ $task->title }}</td>
                    <td>{{ $task->assignee->name ?? 'N/A' }}</td>
                    <td>{{ ucfirst($task->priority) }}</td>
                    <td>
                        @php
                            $badgeClass = match($task->status) {
                                'verified'    => 'bg-success',
                                'rejected'    => 'bg-danger',
                                'submitted'   => 'bg-info text-dark',
                                'in_progress' => 'bg-primary',
                                'pending'     => 'bg-warning text-dark',
                                default       => 'bg-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ str_replace('_', ' ', $task->status) }}</span>
                    </td>

                    {{-- stage name, plus the staff's reason when they chose "Other" --}}
                    <td>
                        {{ TaskStages::label($task->stage) }}
                        @if ($task->stage === 'other' && $task->stage_note)
                            <div class="small text-muted">Note: {{ $task->stage_note }}</div>
                        @endif
                    </td>

                    <td>{{ $task->due_date?->format('M d, Y') }}</td>

                    <td>
                        <a href="{{ route('admin.tasks.edit', $task->id) }}" class="btn btn-outline-secondary btn-sm">Edit</a>

                        <form action="{{ route('admin.tasks.destroy', $task->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Delete this task?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm">Delete</button>
                        </form>

                        {{-- verify and reject only when staff already submitted --}}
                        @if ($task->status === 'submitted')
                            <form action="{{ route('admin.tasks.verify', $task->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-success btn-sm">Verify</button>
                            </form>

                            <form action="{{ route('admin.tasks.reject', $task->id) }}" method="POST" class="d-flex gap-1 mt-1">
                                @csrf
                                <input type="text" name="remarks" class="form-control form-control-sm"
                                       placeholder="Reason" required maxlength="500">
                                <button class="btn btn-danger btn-sm">Reject</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No tasks found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $tasks->links('pagination::bootstrap-5') }}
</div>

@endsection