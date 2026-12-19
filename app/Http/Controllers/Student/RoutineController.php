<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\DailyRoutine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoutineController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = now();

        $routines = DailyRoutine::forUser($user->id)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        $current = $routines->first(fn (DailyRoutine $routine) => $this->isCurrent($routine, $now));
        $next = $routines->first(fn (DailyRoutine $routine) => $this->startAt($routine, $now)->greaterThan($now));

        return view('student.routines.index', compact('routines', 'current', 'next', 'now'));
    }

    public function create(): View
    {
        return view('student.routines.form', [
            'routine' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $data['sort_order'] = (int) DailyRoutine::where('user_id', $request->user()->id)->max('sort_order') + 1;

        DailyRoutine::create($data);

        return redirect()->route('student.routines.index')
            ->with('success', 'Jadwal harian berhasil ditambahkan.');
    }

    public function edit(Request $request, DailyRoutine $routine): View
    {
        $this->authorizeOwner($request, $routine);

        return view('student.routines.form', [
            'routine' => $routine,
        ]);
    }

    public function update(Request $request, DailyRoutine $routine): RedirectResponse
    {
        $this->authorizeOwner($request, $routine);

        $routine->update($this->validated($request, $routine));

        return redirect()->route('student.routines.index')
            ->with('success', 'Jadwal harian berhasil diperbarui.');
    }

    public function destroy(Request $request, DailyRoutine $routine): RedirectResponse
    {
        $this->authorizeOwner($request, $routine);

        $routine->delete();

        return redirect()->route('student.routines.index')
            ->with('success', 'Jadwal harian berhasil dihapus.');
    }

    public function toggle(Request $request, DailyRoutine $routine): RedirectResponse
    {
        $this->authorizeOwner($request, $routine);

        $routine->update(['is_active' => ! $routine->is_active]);

        return back()->with('success', $routine->is_active
            ? 'Jadwal harian diaktifkan.'
            : 'Jadwal harian dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?DailyRoutine $routine = null): array
    {
        $data = $request->validate([
            'title' => [
                'required',
                'string',
                'max:150',
                Rule::unique('daily_routines')
                    ->where(fn ($query) => $query
                        ->where('user_id', $request->user()->id)
                        ->where('start_time', $request->input('start_time')))
                    ->ignore($routine?->id),
            ],
            'category' => ['required', Rule::in(array_keys(DailyRoutine::CATEGORIES))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'reminder_minutes_before' => ['required', 'integer', 'min:0', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Nama kegiatan wajib diisi.',
            'title.unique' => 'Kamu sudah punya jadwal dengan nama dan jam mulai tersebut.',
            'category.required' => 'Kategori wajib dipilih.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid.',
            'end_time.date_format' => 'Format jam selesai tidak valid.',
            'reminder_minutes_before.required' => 'Waktu pengingat wajib diisi.',
            'reminder_minutes_before.min' => 'Waktu pengingat tidak boleh negatif.',
        ]);

        $data['days_of_week'] = null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function authorizeOwner(Request $request, DailyRoutine $routine): void
    {
        abort_unless($routine->isOwnedBy($request->user()), 403, 'Jadwal harian ini bukan milikmu.');
    }

    private function startAt(DailyRoutine $routine, Carbon $now): Carbon
    {
        return $now->copy()->setTimeFromTimeString($routine->start_time);
    }

    private function isCurrent(DailyRoutine $routine, Carbon $now): bool
    {
        $start = $this->startAt($routine, $now);
        $end = $routine->end_time
            ? $now->copy()->setTimeFromTimeString($routine->end_time)
            : $start->copy()->addMinutes(30);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return $now->betweenIncluded($start, $end);
    }
}
