<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskCompletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->string('status')->toString();

        $base = Task::query()->visibleTo($user);

        $total = (clone $base)->count();
        $done = (clone $base)
            ->whereHas('completions', fn ($query) => $query->where('user_id', $user->id))
            ->count();
        $late = (clone $base)
            ->where('due_at', '<', now())
            ->whereDoesntHave('completions', fn ($query) => $query->where('user_id', $user->id))
            ->count();
        $pending = max(0, $total - $done - $late);

        $tasks = (clone $base)
            ->with([
                'subject',
                'completions' => fn ($query) => $query->where('user_id', $user->id),
            ])
            ->when($status === 'selesai', fn ($query) => $query
                ->whereHas('completions', fn ($inner) => $inner->where('user_id', $user->id)))
            ->when($status === 'belum', fn ($query) => $query
                ->where('due_at', '>=', now())
                ->whereDoesntHave('completions', fn ($inner) => $inner->where('user_id', $user->id)))
            ->when($status === 'terlambat', fn ($query) => $query
                ->where('due_at', '<', now())
                ->whereDoesntHave('completions', fn ($inner) => $inner->where('user_id', $user->id)))
            ->orderBy('due_at')
            ->paginate(12)
            ->withQueryString();

        return view('student.tasks.index', [
            'tasks' => $tasks,
            'status' => $status,
            'counts' => compact('total', 'done', 'pending', 'late'),
        ]);
    }

    public function create(): View
    {
        return view('student.tasks.form', [
            'task' => null,
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $data['created_by'] = $request->user()->id;
        $data['school_class_id'] = null;

        Task::create($data);

        return redirect()->route('student.tasks.index')
            ->with('success', 'Tugas pribadi berhasil ditambahkan.');
    }

    public function edit(Request $request, Task $task): View
    {
        $this->authorizeOwner($request, $task);

        return view('student.tasks.form', [
            'task' => $task,
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeOwner($request, $task);

        $data = $this->validated($request);
        $data['school_class_id'] = null;
        $task->update($data);

        return redirect()->route('student.tasks.index')
            ->with('success', 'Tugas pribadi berhasil diperbarui.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeOwner($request, $task);

        $task->delete();

        return redirect()->route('student.tasks.index')
            ->with('success', 'Tugas pribadi berhasil dihapus.');
    }

    public function complete(Request $request, Task $task): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            Task::query()->visibleTo($user)->whereKey($task->getKey())->exists(),
            403,
            'Tugas ini bukan untukmu.'
        );

        $completion = TaskCompletion::where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->first();

        if ($completion) {
            $completion->delete();

            return back()->with('success', 'Tanda selesai dibatalkan.');
        }

        TaskCompletion::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'completed_at' => now(),
        ]);

        return back()->with('success', 'Hebat! Tugas ditandai selesai.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'due_at' => ['required', 'date'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'subject_id.exists' => 'Mata pelajaran tidak ditemukan.',
            'due_at.required' => 'Tenggat waktu wajib diisi.',
            'due_at.date' => 'Format tenggat waktu tidak valid.',
        ]);
    }

    private function authorizeOwner(Request $request, Task $task): void
    {
        abort_unless($task->isOwnedBy($request->user()), 403, 'Tugas ini bukan tugas pribadimu.');
    }
}
