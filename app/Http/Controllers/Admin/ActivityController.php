<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $classId = $request->integer('class') ?: null;
        $category = $request->string('category')->toString();

        $activities = Activity::with(['schoolClass', 'user'])
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->orderByDesc('starts_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.activities.index', [
            'activities' => $activities,
            'classes' => $this->classes(),
            'classId' => $classId,
            'category' => $category,
        ]);
    }

    public function create(): View
    {
        return view('admin.activities.form', [
            'activity' => null,
            'classes' => $this->classes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        Activity::create($data);

        return redirect()->route('admin.activities.index')->with('success', 'Kegiatan berhasil ditambahkan.');
    }

    public function edit(Activity $activity): View
    {
        $activity->loadMissing('user');

        return view('admin.activities.form', [
            'activity' => $activity,
            'classes' => $this->classes(),
        ]);
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        if ($activity->user_id !== null) {
            $activity->update($this->validatedPersonal($request));
        } else {
            $activity->update($this->validated($request));
        }

        return redirect()->route('admin.activities.index')->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(Activity $activity): RedirectResponse
    {
        $activity->delete();

        return redirect()->route('admin.activities.index')->with('success', 'Kegiatan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(Activity::CATEGORIES))],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'location' => ['nullable', 'string', 'max:100'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_all_day' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.in' => 'Kategori tidak valid.',
            'starts_at.required' => 'Waktu mulai wajib diisi.',
            'ends_at.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ]);

        $data['is_all_day'] = $request->boolean('is_all_day');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPersonal(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(Activity::CATEGORIES))],
            'location' => ['nullable', 'string', 'max:100'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_all_day' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.in' => 'Kategori tidak valid.',
            'starts_at.required' => 'Waktu mulai wajib diisi.',
            'ends_at.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ]);

        $data['is_all_day'] = $request->boolean('is_all_day');

        return $data;
    }

    private function classes()
    {
        return SchoolClass::orderBy('level')->orderBy('name')->get();
    }
}
