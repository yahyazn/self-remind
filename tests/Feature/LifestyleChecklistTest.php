<?php

namespace Tests\Feature;

use App\Models\LifestyleChecklist;
use App\Models\User;
use App\Services\LifestyleProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LifestyleChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_lifestyle_checklists(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create(['name' => 'Aisyah Putri']);

        $this->actingAs($admin);

        $this->get(route('admin.lifestyle.index'))
            ->assertOk()
            ->assertSee('Checklist Gaya Hidup')
            ->assertSee('Aisyah Putri');

        $this->get(route('admin.lifestyle.create'))
            ->assertOk()
            ->assertSee('Tambah Checklist Gaya Hidup');

        $date = now()->toDateString();

        $this->post(route('admin.lifestyle.store'), [
            'user_id' => $student->id,
            'date' => $date,
            'daily_target' => 'Minum 8 gelas air',
            'activity' => 'Minum air putih setelah bangun tidur',
            'is_done' => '1',
            'notes' => 'Semangat, sudah dilakukan.',
        ])->assertRedirect(route('admin.lifestyle.index'));

        $this->assertDatabaseHas('lifestyle_checklists', [
            'user_id' => $student->id,
            'daily_target' => 'Minum 8 gelas air',
            'activity' => 'Minum air putih setelah bangun tidur',
            'is_done' => true,
            'notes' => 'Semangat, sudah dilakukan.',
        ]);

        $this->post(route('admin.lifestyle.store'), [
            'user_id' => $student->id,
            'date' => $date,
            'daily_target' => 'Tidur cukup',
            'activity' => 'Tidur pukul 21.00',
        ])->assertRedirect(route('admin.lifestyle.index'));

        $checklist = LifestyleChecklist::where('activity', 'Minum air putih setelah bangun tidur')->firstOrFail();

        $this->get(route('admin.lifestyle.index', ['user' => $student->id]))
            ->assertOk()
            ->assertSee('Minum air putih setelah bangun tidur')
            ->assertSee('Sudah dilakukan')
            ->assertSee('Belum dilakukan')
            ->assertSee('50%');

        $this->get(route('admin.lifestyle.edit', $checklist))
            ->assertOk()
            ->assertSee('Edit Checklist Gaya Hidup');

        $this->patch(route('admin.lifestyle.update', $checklist), [
            'user_id' => $student->id,
            'date' => $date,
            'daily_target' => 'Minum 8 gelas air',
            'activity' => 'Minum air putih pagi dan malam',
            'notes' => '',
        ])->assertRedirect(route('admin.lifestyle.index'));

        $this->assertDatabaseHas('lifestyle_checklists', [
            'id' => $checklist->id,
            'activity' => 'Minum air putih pagi dan malam',
            'is_done' => false,
        ]);

        $this->delete(route('admin.lifestyle.destroy', $checklist))
            ->assertRedirect(route('admin.lifestyle.index'));

        $this->assertDatabaseMissing('lifestyle_checklists', ['id' => $checklist->id]);
    }

    public function test_lifestyle_checklist_requires_valid_input(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.lifestyle.create'))
            ->post(route('admin.lifestyle.store'), [])
            ->assertRedirect(route('admin.lifestyle.create'))
            ->assertSessionHasErrors(['user_id', 'date', 'daily_target', 'activity']);

        $this->from(route('admin.lifestyle.create'))
            ->post(route('admin.lifestyle.store'), [
                'user_id' => $admin->id,
                'date' => 'bukan-tanggal',
                'daily_target' => str_repeat('a', 151),
                'activity' => '',
                'notes' => str_repeat('b', 1001),
            ])
            ->assertRedirect(route('admin.lifestyle.create'))
            ->assertSessionHasErrors(['user_id', 'date', 'daily_target', 'activity', 'notes']);

        $this->assertDatabaseCount('lifestyle_checklists', 0);
    }

    public function test_lifestyle_pages_are_protected_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();

        $this->get(route('admin.lifestyle.index'))->assertRedirect(route('login'));
        $this->get(route('student.lifestyle.index'))->assertRedirect(route('login'));

        $this->actingAs($student)->get(route('admin.lifestyle.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('student.lifestyle.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.lifestyle.index'))->assertOk();
        $this->actingAs($student)->get(route('student.lifestyle.index'))->assertOk();
    }

    public function test_student_only_sees_own_lifestyle_progress(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();

        $today = now()->toDateString();

        LifestyleChecklist::create([
            'user_id' => $student->id,
            'date' => $today,
            'daily_target' => 'Olahraga rutin',
            'activity' => 'Jogging pagi',
            'is_done' => true,
        ]);
        LifestyleChecklist::create([
            'user_id' => $otherStudent->id,
            'date' => $today,
            'daily_target' => 'Target rahasia',
            'activity' => 'Kegiatan rahasia siswa lain',
            'is_done' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.lifestyle.index', ['user' => $student->id, 'period' => 7]))
            ->assertOk()
            ->assertSee('Grafik Perkembangan')
            ->assertSee('Jogging pagi')
            ->assertDontSee('Kegiatan rahasia siswa lain');

        $this->actingAs($student)
            ->get(route('student.lifestyle.index', ['period' => 7]))
            ->assertOk()
            ->assertSee('Grafik Perkembangan')
            ->assertSee('Jogging pagi')
            ->assertSee('100%')
            ->assertDontSee('Kegiatan rahasia siswa lain');

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Perkembangan Gaya Hidup')
            ->assertDontSee('Kegiatan rahasia siswa lain');
    }

    public function test_progress_service_calculates_daily_percentages(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00'));

        try {
            $student = User::factory()->create();

            foreach ([
                [now()->toDateString(), true, 'Aktivitas 1'],
                [now()->toDateString(), false, 'Aktivitas 2'],
                [now()->subDay()->toDateString(), true, 'Aktivitas 3'],
                [now()->subDay()->toDateString(), true, 'Aktivitas 4'],
            ] as [$date, $done, $activity]) {
                LifestyleChecklist::create([
                    'user_id' => $student->id,
                    'date' => $date,
                    'daily_target' => 'Target harian',
                    'activity' => $activity,
                    'is_done' => $done,
                ]);
            }

            $service = new LifestyleProgress;
            $start = now()->subDays(3)->startOfDay();
            $end = now()->startOfDay();

            $series = $service->series($student, $start, $end);

            $this->assertCount(4, $series);
            $this->assertSame([0, 0, 100, 50], array_column($series, 'percent'));
            $this->assertSame([false, false, true, true], array_column($series, 'has_data'));

            $summary = $service->summary($series);

            $this->assertSame(4, $summary['days']);
            $this->assertSame(2, $summary['days_with_data']);
            $this->assertSame(4, $summary['entries']);
            $this->assertSame(3, $summary['done']);
            $this->assertSame(1, $summary['pending']);
            $this->assertSame(75, $summary['average']);
            $this->assertSame(100, $summary['best_percent']);
        } finally {
            Carbon::setTestNow();
        }
    }
}
