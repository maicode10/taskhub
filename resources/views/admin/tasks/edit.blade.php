@extends('layouts.app')

@section('content')

@include('tasks._messages')

<div class="card mb-4">
    <div class="card-header bg-purple text-white">Edit Task</div>
    <div class="card-body">
        <form action="{{ route('admin.tasks.update', $task->id) }}" method="POST">
            @csrf
            @method('PUT') {{-- HTML forms only send GET/POST, so this tells Laravel it is PUT --}}

            <div class="mb-3">
                <label class="form-label">Title</label>
                {{-- old() keeps typed text after an error, otherwise the saved value shows --}}
                <input type="text" name="title" value="{{ old('title', $task->title) }}"
                       class="form-control @error('title') is-invalid @enderror">
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Description (optional)</label>
                <textarea name="description" rows="3"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $task->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Assign to</label>
                <select name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror">
                    @foreach ($staff as $person)
                        <option value="{{ $person->id }}"
                            {{ old('assigned_to', $task->assigned_to) == $person->id ? 'selected' : '' }}>
                            {{ $person->name }}
                        </option>
                    @endforeach
                </select>
                @error('assigned_to') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select @error('priority') is-invalid @enderror">
                        @foreach (['low', 'medium', 'high'] as $p)
                            <option value="{{ $p }}" {{ old('priority', $task->priority) === $p ? 'selected' : '' }}>
                                {{ ucfirst($p) }}
                            </option>
                        @endforeach
                    </select>
                    @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Due date</label>
                    <input type="date" name="due_date"
                           value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"
                           class="form-control @error('due_date') is-invalid @enderror">
                    @error('due_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-purple">Save Changes</button>
            <a href="{{ route('admin.tasks.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

@endsection