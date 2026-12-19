<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $category = $request->string('category')->toString();
        $status = $request->string('status')->toString() ?: 'upcoming';

        $activities = Activity::with('schoolClass')
            ->visibleTo($user)
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($status === 'upcoming', fn ($query) => $query->where('starts_at', '>=', now()->startOfDay()))
            ->when($status === 'past', fn ($query) => $query->where('starts_at', '<', now()->startOfDay()))
            ->orderBy('starts_at', $status === 'past' ? 'desc' : 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('student.activities.index', [
            'activities' => $activities,
            'category' => $category,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('student.activities.form', [
            'activity' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $data['created_by'] = $request->user()->id;
        $data['school_class_id'] = null;

        Activity::create($data);

        return redirect()->route('student.activities.index')
            ->with('success', 'Kegiatan pribadi berhasil ditambahkan.');
    }

    public function edit(Request $request, Activity $activity): View
    {
        $this->authorizeOwner($request, $activity);

        return view('student.activities.form', [
            'activity' => $activity,
        ]);
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $activity);

        $data = $this->validated($request);
        $data['school_class_id'] = null;
        $activity->update($data);

        return redirect()->route('student.activities.index')
            ->with('success', 'Kegiatan pribadi berhasil diperbarui.');
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $activity);

        $activity->delete();

        return redirect()->route('student.activities.index')
            ->with('success', 'Kegiatan pribadi berhasil dihapus.');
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

    private function authorizeOwner(Request $request, Activity $activity): void
    {
        abort_unless($activity->isOwnedBy($request->user()), 403, 'Kegiatan ini bukan kegiatan pribadimu.');
    }
}
