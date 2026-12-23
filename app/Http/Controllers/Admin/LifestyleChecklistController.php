<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LifestyleChecklist;
use App\Models\User;
use App\Services\LifestyleProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LifestyleChecklistController extends Controller
{
    public function index(Request $request, LifestyleProgress $progress): View
    {
        $periodOptions = $this->periodOptions();
        $period = $this->resolvePeriod($request->integer('period'), $periodOptions);

        $search = $request->string('q')->toString();
        $status = $request->string('status')->toString();
        if (! in_array($status, ['done', 'pending'], true)) {
            $status = '';
        }

        $clientOptions = $this->clients();
        $userId = $request->integer('user') ?: null;
        if ($userId === null || ! $clientOptions->has($userId)) {
            $userId = $clientOptions->keys()->first();
        }
        $selectedUser = $userId ? User::find($userId) : null;

        $end = now()->startOfDay();
        $start = $end->copy()->subDays($period - 1);

        $checklists = LifestyleChecklist::with('user')
            ->when($userId, fn ($query) => $query->forUser($userId))
            ->betweenDates($start, $end)
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('daily_target', 'like', "%{$search}%")
                    ->orWhere('activity', 'like', "%{$search}%");
            }))
            ->when($status === 'done', fn ($query) => $query->where('is_done', true))
            ->when($status === 'pending', fn ($query) => $query->where('is_done', false))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $series = $selectedUser ? $progress->series($selectedUser, $start, $end) : [];
        $summary = $selectedUser ? $progress->summary($series) : null;

        return view('admin.lifestyle.index', [
            'checklists' => $checklists,
            'clients' => $clientOptions,
            'selectedUser' => $selectedUser,
            'userId' => $userId,
            'search' => $search,
            'status' => $status,
            'period' => $period,
            'periodOptions' => $periodOptions,
            'series' => $series,
            'summary' => $summary,
            'start' => $start,
            'end' => $end,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.lifestyle.form', [
            'checklist' => null,
            'clients' => $this->clients(),
            'selectedUserId' => $request->integer('user') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        LifestyleChecklist::create($this->validated($request));

        return redirect()->route('admin.lifestyle.index')
            ->with('success', 'Checklist gaya hidup berhasil ditambahkan.');
    }

    public function edit(LifestyleChecklist $checklist): View
    {
        return view('admin.lifestyle.form', [
            'checklist' => $checklist->load('user'),
            'clients' => $this->clients(),
            'selectedUserId' => $checklist->user_id,
        ]);
    }

    public function update(Request $request, LifestyleChecklist $checklist): RedirectResponse
    {
        $checklist->update($this->validated($request));

        return redirect()->route('admin.lifestyle.index')
            ->with('success', 'Checklist gaya hidup berhasil diperbarui.');
    }

    public function destroy(LifestyleChecklist $checklist): RedirectResponse
    {
        $checklist->delete();

        return redirect()->route('admin.lifestyle.index')
            ->with('success', 'Checklist gaya hidup berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_STUDENT)],
            'date' => ['required', 'date'],
            'daily_target' => ['required', 'string', 'max:150'],
            'activity' => ['required', 'string', 'max:150'],
            'is_done' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'user_id.required' => 'Klien wajib dipilih.',
            'user_id.exists' => 'Klien tidak ditemukan.',
            'date.required' => 'Tanggal wajib diisi.',
            'date.date' => 'Tanggal tidak valid.',
            'daily_target.required' => 'Target harian wajib diisi.',
            'daily_target.max' => 'Target harian maksimal 150 karakter.',
            'activity.required' => 'Kegiatan wajib diisi.',
            'activity.max' => 'Kegiatan maksimal 150 karakter.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $data['is_done'] = $request->boolean('is_done');

        return $data;
    }

    /**
     * @return array<int, string>
     */
    private function periodOptions(): array
    {
        return [
            7 => '7 hari terakhir',
            14 => '14 hari terakhir',
            30 => '30 hari terakhir',
        ];
    }

    /**
     * @param  array<int, string>  $periodOptions
     */
    private function resolvePeriod(int $period, array $periodOptions): int
    {
        return array_key_exists($period, $periodOptions) ? $period : 14;
    }

    private function clients()
    {
        return User::with('schoolClass')
            ->where('role', User::ROLE_STUDENT)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (User $user) => [
                $user->id => $user->name.($user->schoolClass ? ' - '.$user->schoolClass->label : ''),
            ]);
    }
}
