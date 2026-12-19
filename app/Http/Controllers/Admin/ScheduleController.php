<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $classId = $request->integer('class') ?: null;
        $day = $request->integer('day') ?: null;

        $schedules = Schedule::with(['schoolClass', 'subject', 'user'])
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($day, fn ($query) => $query->where('day_of_week', $day))
            ->ordered()
            ->paginate(25)
            ->withQueryString();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'classes' => $this->classes(),
            'subjects' => Subject::orderBy('name')->get(),
            'classId' => $classId,
            'day' => $day,
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.form', [
            'schedule' => null,
            'classes' => $this->classes(),
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Schedule::create($this->validated($request));

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Schedule $schedule): View
    {
        $schedule->loadMissing('user');

        return view('admin.schedules.form', [
            'schedule' => $schedule,
            'classes' => $this->classes(),
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        if ($schedule->user_id !== null) {
            $schedule->update($this->validatedPersonal($request, $schedule));
        } else {
            $schedule->update($this->validated($request, $schedule));
        }

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Schedule $schedule = null): array
    {
        $uniqueStart = Rule::unique('schedules')
            ->where(fn ($query) => $query
                ->where('school_class_id', $request->input('school_class_id'))
                ->where('day_of_week', $request->input('day_of_week')))
            ->ignore($schedule?->id);

        return $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i', $uniqueStart],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
            'teacher' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'school_class_id.required' => 'Kelas wajib dipilih.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'day_of_week.required' => 'Hari wajib dipilih.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid.',
            'start_time.unique' => 'Pada jam tersebut kelas sudah memiliki jadwal.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPersonal(Request $request, Schedule $schedule): array
    {
        return $request->validate([
            'subject_name' => ['required', 'string', 'max:100'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => [
                'required',
                'date_format:H:i',
                Rule::unique('schedules')
                    ->where(fn ($query) => $query
                        ->where('user_id', $schedule->user_id)
                        ->where('day_of_week', $request->input('day_of_week')))
                    ->ignore($schedule->id),
            ],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
            'teacher' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'subject_name.required' => 'Nama mata pelajaran wajib diisi.',
            'day_of_week.required' => 'Hari wajib dipilih.',
            'start_time.unique' => 'Klien sudah memiliki jadwal pribadi pada hari dan jam tersebut.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ]);
    }

    private function classes()
    {
        return SchoolClass::orderBy('level')->orderBy('name')->get();
    }
}
