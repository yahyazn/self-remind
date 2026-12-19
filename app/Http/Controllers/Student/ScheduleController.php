<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $schedules = Schedule::with('subject')
            ->visibleTo($user)
            ->ordered()
            ->get()
            ->groupBy('day_of_week');

        return view('student.schedule', [
            'class' => $user->schoolClass,
            'schedules' => $schedules,
        ]);
    }

    public function create(): View
    {
        return view('student.schedules.form', [
            'schedule' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $data['school_class_id'] = null;
        $data['subject_id'] = null;

        Schedule::create($data);

        return redirect()->route('student.schedule')
            ->with('success', 'Jadwal pelajaran pribadi berhasil ditambahkan.');
    }

    public function edit(Request $request, Schedule $schedule): View
    {
        $this->authorizeOwner($request, $schedule);

        return view('student.schedules.form', [
            'schedule' => $schedule,
        ]);
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeOwner($request, $schedule);

        $data = $this->validated($request, $schedule);
        $data['school_class_id'] = null;
        $data['subject_id'] = null;
        $schedule->update($data);

        return redirect()->route('student.schedule')
            ->with('success', 'Jadwal pelajaran pribadi berhasil diperbarui.');
    }

    public function destroy(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeOwner($request, $schedule);

        $schedule->delete();

        return redirect()->route('student.schedule')
            ->with('success', 'Jadwal pelajaran pribadi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Schedule $schedule = null): array
    {
        return $request->validate([
            'subject_name' => ['required', 'string', 'max:100'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => [
                'required',
                'date_format:H:i',
                Rule::unique('schedules')
                    ->where(fn ($query) => $query
                        ->where('user_id', $request->user()->id)
                        ->where('day_of_week', $request->input('day_of_week')))
                    ->ignore($schedule?->id),
            ],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
            'teacher' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'subject_name.required' => 'Nama mata pelajaran wajib diisi.',
            'day_of_week.required' => 'Hari wajib dipilih.',
            'day_of_week.between' => 'Hari tidak valid.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.unique' => 'Kamu sudah punya jadwal pada hari dan jam mulai tersebut.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ]);
    }

    private function authorizeOwner(Request $request, Schedule $schedule): void
    {
        abort_unless($schedule->isOwnedBy($request->user()), 403, 'Jadwal ini bukan jadwal pribadimu.');
    }
}
