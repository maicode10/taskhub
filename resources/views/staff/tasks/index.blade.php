@extends('layouts.app')
@use('App\Support\TaskStages')

@section('content')

@include('tasks._messages')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="fw-bold text-purple mb-0">My Tasks</h2>
    <a href="{{ route('staff.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
</div>

@forelse ($tasks as $task)
    {{-- if this card's form just failed validation, keep what the user chose --}}
    @php
        $failedHere = old('task_id') == $task->id;
        $current    = $failedHere ? old('stage') : $task->stage;

        $badgeClass = match($task->status) {
            'verified'    => 'bg-success',
            'rejected'    => 'bg-danger text-white',
            'submitted'   => 'bg-info text-dark',
            'in_progress' => 'bg-primary text-white',
            'pending'     => 'bg-warning text-dark',
            default       => 'bg-secondary text-white',
        };
    @endphp

    <div class="card mb-3">
        <div class="card-header bg-purple text-white d-flex justify-content-between align-items-center">
            <span class="fw-bold">{{ $task->title }}</span>
            <span class="badge {{ $badgeClass }}">{{ str_replace('_', ' ', $task->status) }}</span>
        </div>

        <div class="card-body">
            @if ($task->description)
                <p>{{ $task->description }}</p>
            @endif

            <p class="small text-muted mb-2">
                Priority: {{ ucfirst($task->priority) }} · Due: {{ $task->due_date?->format('M d, Y') }}
            </p>

            {{-- the stage NAME is shown, never a number --}}
            <p class="mb-2"><strong>Stage:</strong> {{ TaskStages::label($task->stage) }}</p>

            {{-- the staff's own "Other" note (decrypted by the model) --}}
            @if ($task->stage === 'other' && $task->stage_note)
                <p class="text-muted">Your note: {{ $task->stage_note }}</p>
            @endif

            {{-- rejection reason from the admin --}}
            @if ($task->status === 'rejected' && $task->remarks)
                <div class="alert alert-danger py-2">
                    <strong>Admin rejected this:</strong> {{ $task->remarks }}
                </div>
            @endif

            {{-- If the task can still be edited (pending, in progress, or rejected) --}}
            @if (in_array($task->status, ['pending', 'in_progress', 'rejected']))

                <form action="{{ route('staff.tasks.stage', $task->id) }}" method="POST" class="mb-2">
                    @csrf
                    @method('PATCH')
                    {{-- only used to show errors under the right card --}}
                    <input type="hidden" name="task_id" value="{{ $task->id }}">

                    <div class="d-flex gap-2">
                        <select name="stage" class="form-select w-50 stage-select">
                            @foreach (TaskStages::STAGES as $key => $label)
                                <option value="{{ $key }}" {{ $current === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <button class="btn btn-purple">Update Stage</button>
                    </div>

                    {{-- text box, visible only when "Other" is selected --}}
                    <input type="text" name="stage_note" maxlength="255"
                           value="{{ $failedHere ? old('stage_note') : ($task->stage_note ?? '') }}"
                           placeholder="Type your custom status"
                           class="form-control mt-2 other-box {{ $current === 'other' ? '' : 'd-none' }}">

                    @if ($failedHere)
                        @error('stage')      <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        @error('stage_note') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    @endif
                </form>

                {{-- MOGAWAS LAMANG ANG SUBMIT KUNG HUMAN NA JUD (Ready for pickup o Other) --}}
                @if (in_array($task->stage, ['ready_for_pickup', 'other']) && $task->status === 'in_progress')
                    <form action="{{ route('staff.tasks.submit', $task->id) }}" method="POST" class="mt-2">
                        @csrf
                        <button class="btn btn-success">Submit for Verification</button>
                    </form>
                @endif

            @elseif ($task->status === 'submitted')
                <div class="alert alert-info py-2 mb-0">
                    Waiting for admin verification.
                </div>
            @else
                <div class="alert alert-success py-2 mb-0">
                    <strong>Verified!</strong> Task completed. Good job!
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="card"><div class="card-body text-muted">No tasks assigned to you yet.</div></div>
@endforelse

{{ $tasks->links('pagination::bootstrap-5') }}

{{-- convenience only: shows the text box when "Other" is chosen.
     The real protection is the server-side validation. --}}
<script>
    document.querySelectorAll('.stage-select').forEach(function (select) {
        select.addEventListener('change', function () {
            var box = select.closest('form').querySelector('.other-box');
            box.classList.toggle('d-none', select.value !== 'other');
        });
    });
</script>

@endsection