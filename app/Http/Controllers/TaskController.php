<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateStageRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Support\Audit;
use App\Support\TaskStages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TaskController extends Controller
{
    // ===== ADMIN =====

    public function index(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']], [
            'search.max' => 'Search text must not be longer than 100 characters.',
        ]);

        $search = $request->input('search');

        // Eloquent uses prepared statements, so the search text can't inject SQL
        $tasks = Task::with('assignee')
            ->when($search, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.tasks.index', compact('tasks', 'search'));
    }

    public function create()
    {
        return view('admin.tasks.create', ['staff' => $this->activeStaff()]);
    }

    public function store(StoreTaskRequest $request)
    {
        $data = $request->validated();      // only fields that passed the rules
        $data['created_by'] = Auth::id();   // set by the server, not the form
        $data['status']     = 'pending';    // stage defaults to "not_started" in the database

        try {
            $task = Task::create($data);
        } catch (\Throwable $e) {
            Log::error('Task creation failed: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Something went wrong. Please try again.');
        }

        // Get assigned staff name cleanly for audit log
        $assignedName = $task->assignee->name ?? 'staff';

        Audit::log('task_created', "Created task \"{$task->title}\" for {$assignedName}");

        return redirect()->route('admin.tasks.index')
            ->with('success', 'Task created and assigned successfully.');
    }

    public function edit($id)
    {
        $task = Task::findOrFail($id);

        return view('admin.tasks.edit', ['task' => $task, 'staff' => $this->activeStaff()]);
    }

    public function update(UpdateTaskRequest $request, $id)
    {
        $task = Task::findOrFail($id);
        $task->update($request->validated());

        // list which fields changed (names only, never the values)
        $changed = collect($task->getChanges())->except('updated_at')->keys()->implode(', ') ?: 'nothing';

        Audit::log('task_updated', "Edited task \"{$task->title}\". Fields changed: {$changed}");

        return redirect()->route('admin.tasks.index')->with('success', 'Task updated.');
    }

    public function destroy($id)
    {
        $task  = Task::findOrFail($id);
        $title = $task->title;              // save the title BEFORE the row is gone

        $task->delete();

        Audit::log('task_deleted', "Deleted task \"{$title}\"");

        return redirect()->route('admin.tasks.index')->with('success', 'Task deleted.');
    }

    public function verify($id)
    {
        $task = Task::findOrFail($id);

        if ($task->status !== 'submitted') {
            return back()->with('error', 'Only submitted tasks can be verified.');
        }

        $task->update(['status' => 'verified', 'verified_at' => now()]);

        Audit::log('task_verified', "Verified task \"{$task->title}\"");

        return back()->with('success', 'Task verified.');
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ], [
            'remarks.required' => 'Please explain why the task is rejected.',
            'remarks.max'      => 'Remarks must not be longer than 500 characters.',
        ]);

        $task = Task::findOrFail($id);

        if ($task->status !== 'submitted') {
            return back()->with('error', 'Only submitted tasks can be rejected.');
        }

        // remarks is encrypted automatically by the cast in the Task model
        $task->update(['status' => 'rejected', 'remarks' => $data['remarks']]);

        Audit::log('task_rejected', "Rejected task \"{$task->title}\". Reason saved encrypted.");

        return back()->with('success', 'Task sent back to staff.');
    }

    // ===== STAFF =====

    public function myTasks()
    {
        $tasks = Task::where('assigned_to', Auth::id())->latest()->paginate(10);

        return view('staff.tasks.index', compact('tasks'));
    }

    public function updateStage(UpdateStageRequest $request, $id)
    {
        // only my own tasks (blocks IDOR)
        $task = Task::where('assigned_to', Auth::id())->findOrFail($id);

        if (in_array($task->status, ['submitted', 'verified'])) {
            return back()->with('error', 'This task can no longer be edited.');
        }

        $data = $request->validated();

        // remember this BEFORE the status changes below
        $wasRejected = $task->status === 'rejected';

        // stage is not in $fillable (Mai's model), so set it directly
        $task->stage  = $data['stage'];
        $task->status = $data['stage'] === 'not_started' ? 'pending' : 'in_progress';

        // the staff note lives in its own column and is kept only for "Other"
        $task->stage_note = $data['stage'] === 'other' ? $data['stage_note'] : null;

        // the admin's old rejection reason was already seen, so clear it
        if ($wasRejected) {
            $task->remarks = null;
        }

        $task->save();

        // log the stage name only, never the typed note
        Audit::log('task_stage_updated',
            "Changed the stage of task \"{$task->title}\" to \"" . TaskStages::label($task->stage) . '"');

        return back()->with('success', 'Stage updated.');
    }

    public function submit($id)
    {
        $task = Task::where('assigned_to', Auth::id())->findOrFail($id);

        // only a task whose stage was just updated can be submitted
        if ($task->status !== 'in_progress') {
            return back()->with('error', 'Update your stage before submitting.');
        }

        $task->update(['status' => 'submitted', 'submitted_at' => now()]);

        Audit::log('task_submitted', "Submitted task \"{$task->title}\" for verification");

        return back()->with('success', 'Task submitted for verification.');
    }

    // active staff accounts for the "assign to" dropdown
    private function activeStaff()
    {
        return User::where('role', 'staff')->where('is_active', 1)->orderBy('name')->get();
    }
}