<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\DailyRoutine;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskCompletion;
use App\Models\User;
use App\Notifications\ScheduleReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PersonalDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_manage_only_their_own_daily_routines(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner);

        $this->get(route('student.routines.create'))->assertOk();

        $this->post(route('student.routines.store'), [
            'title' => 'Belajar malam',
            'category' => 'akademik',
            'start_time' => '19:00',
            'end_time' => '20:00',
            'reminder_minutes_before' => 10,
            'is_active' => '1',
        ])->assertRedirect(route('student.routines.index'));

        $routine = DailyRoutine::where('user_id', $owner->id)->firstOrFail();

        $this->assertSame('Belajar malam', $routine->title);
        $this->assertNull($routine->days_of_week);
        $this->assertTrue($routine->is_active);

        $this->get(route('student.routines.edit', $routine))->assertOk();

        $this->patch(route('student.routines.update', $routine), [
            'title' => 'Belajar matematika',
            'category' => 'akademik',
            'start_time' => '19:30',
            'end_time' => '20:30',
            'reminder_minutes_before' => 5,
            'is_active' => '1',
        ])->assertRedirect(route('student.routines.index'));

        $this->assertDatabaseHas('daily_routines', [
            'id' => $routine->id,
            'user_id' => $owner->id,
            'title' => 'Belajar matematika',
            'reminder_minutes_before' => 5,
        ]);

        $this->patch(route('student.routines.toggle', $routine))->assertRedirect();
        $this->assertFalse($routine->fresh()->is_active);

        $this->actingAs($other);

        $this->get(route('student.routines.edit', $routine))->assertForbidden();
        $this->patch(route('student.routines.update', $routine), [
            'title' => 'Diambil alih',
            'category' => 'akademik',
            'start_time' => '19:30',
            'reminder_minutes_before' => 5,
        ])->assertForbidden();
        $this->delete(route('student.routines.destroy', $routine))->assertForbidden();

        $this->actingAs($owner);

        $this->delete(route('student.routines.destroy', $routine))
            ->assertRedirect(route('student.routines.index'));

        $this->assertDatabaseMissing('daily_routines', ['id' => $routine->id]);
    }

    public function test_student_schedule_is_private_and_admin_can_moderate_it(): void
    {
        $classA = SchoolClass::factory()->create();
        $classB = SchoolClass::factory()->create();
        $subject = Subject::factory()->create(['name' => 'Matematika Kelas']);
        $owner = User::factory()->forClass($classA)->create();
        $other = User::factory()->forClass($classB)->create();
        $admin = User::factory()->admin()->create();

        $shared = Schedule::factory()->create([
            'school_class_id' => $classA->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
        ]);

        $this->actingAs($owner);

        $this->get(route('student.schedules.create'))->assertOk();

        $this->post(route('student.schedules.store'), [
            'subject_name' => 'Matematika Pribadi',
            'day_of_week' => 3,
            'start_time' => '15:00',
            'end_time' => '16:00',
            'room' => 'Kamar',
            'teacher' => 'Les privat',
            'note' => 'Bawa buku latihan',
        ])->assertRedirect(route('student.schedule'));

        $personal = Schedule::where('user_id', $owner->id)->firstOrFail();

        $this->assertNull($personal->school_class_id);
        $this->assertNull($personal->subject_id);
        $this->assertSame('Matematika Pribadi', $personal->subject_name);

        $this->get(route('student.schedule'))
            ->assertOk()
            ->assertSee('Matematika Kelas')
            ->assertSee('Matematika Pribadi')
            ->assertSee('Pribadi');

        $this->actingAs($other);

        $this->get(route('student.schedule'))
            ->assertOk()
            ->assertDontSee('Matematika Kelas')
            ->assertDontSee('Matematika Pribadi');

        $this->get(route('student.schedules.edit', $personal))->assertForbidden();
        $this->patch(route('student.schedules.update', $personal), [
            'subject_name' => 'Diambil alih',
            'day_of_week' => 4,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])->assertForbidden();
        $this->delete(route('student.schedules.destroy', $personal))->assertForbidden();

        $this->actingAs($owner);

        $this->patch(route('student.schedules.update', $personal), [
            'subject_name' => 'IPA Pribadi',
            'day_of_week' => 4,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])->assertRedirect(route('student.schedule'));

        $this->assertDatabaseHas('schedules', [
            'id' => $personal->id,
            'user_id' => $owner->id,
            'school_class_id' => null,
            'subject_id' => null,
            'subject_name' => 'IPA Pribadi',
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('IPA Pribadi')
            ->assertSee($owner->name);

        $this->get(route('admin.schedules.edit', $personal))
            ->assertOk()
            ->assertSee('Jadwal pribadi milik')
            ->assertSee($owner->name);

        $this->patch(route('admin.schedules.update', $personal), [
            'subject_name' => 'IPS',
            'day_of_week' => 4,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'Ruang 7A',
            'teacher' => 'Bu Rina',
        ])->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedules', [
            'id' => $personal->id,
            'user_id' => $owner->id,
            'school_class_id' => null,
            'subject_id' => null,
            'subject_name' => 'IPS',
        ]);

        $this->delete(route('admin.schedules.destroy', $personal))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseMissing('schedules', ['id' => $personal->id]);
        $this->assertDatabaseHas('schedules', ['id' => $shared->id]);
    }

    public function test_student_task_is_private_and_admin_can_moderate_it(): void
    {
        $classA = SchoolClass::factory()->create();
        $classB = SchoolClass::factory()->create();
        $subject = Subject::factory()->create();
        $owner = User::factory()->forClass($classA)->create();
        $other = User::factory()->forClass($classB)->create();
        $admin = User::factory()->admin()->create();
        $dueAt = now()->addDay()->startOfMinute();

        $this->actingAs($owner);

        $this->get(route('student.tasks.create'))->assertOk();

        $this->post(route('student.tasks.store'), [
            'title' => 'Latihan mandiri',
            'description' => 'Kerjakan 10 soal',
            'subject_id' => $subject->id,
            'due_at' => $dueAt->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('student.tasks.index'));

        $task = Task::where('user_id', $owner->id)->firstOrFail();

        $this->assertNull($task->school_class_id);
        $this->assertSame($owner->id, $task->created_by);

        $this->get(route('student.tasks.index'))
            ->assertOk()
            ->assertSee('Latihan mandiri')
            ->assertSee('Pribadi');

        $this->post(route('student.tasks.complete', $task))->assertRedirect();
        $this->assertDatabaseHas('task_completions', [
            'task_id' => $task->id,
            'user_id' => $owner->id,
        ]);

        $this->get(route('student.tasks.edit', $task))->assertOk();

        $this->patch(route('student.tasks.update', $task), [
            'title' => 'Latihan mandiri revisi',
            'description' => 'Kerjakan 20 soal',
            'subject_id' => $subject->id,
            'due_at' => $dueAt->addHour()->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('student.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $owner->id,
            'school_class_id' => null,
            'title' => 'Latihan mandiri revisi',
        ]);
        $this->assertSame(1, TaskCompletion::where('task_id', $task->id)->count());

        $this->actingAs($other);

        $this->get(route('student.tasks.index'))->assertOk()->assertDontSee('Latihan mandiri');
        $this->post(route('student.tasks.complete', $task))->assertForbidden();
        $this->get(route('student.tasks.edit', $task))->assertForbidden();
        $this->patch(route('student.tasks.update', $task), [
            'title' => 'Diambil alih',
            'due_at' => $dueAt->format('Y-m-d H:i:s'),
        ])->assertForbidden();
        $this->delete(route('student.tasks.destroy', $task))->assertForbidden();

        $this->actingAs($admin);

        $this->get(route('admin.tasks.index'))
            ->assertOk()
            ->assertSee('Latihan mandiri revisi')
            ->assertSee($owner->name)
            ->assertSee('Pribadi');

        $this->get(route('admin.tasks.progress', $task))
            ->assertOk()
            ->assertSee('Pemilik tugas')
            ->assertSee($owner->name);

        $this->get(route('admin.tasks.edit', $task))
            ->assertOk()
            ->assertSee('Tugas pribadi milik')
            ->assertSee($owner->name);

        $this->patch(route('admin.tasks.update', $task), [
            'title' => 'Tugas dimoderasi admin',
            'subject_id' => $subject->id,
            'due_at' => $dueAt->addDay()->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('admin.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $owner->id,
            'school_class_id' => null,
            'title' => 'Tugas dimoderasi admin',
        ]);

        $this->delete(route('admin.tasks.destroy', $task))
            ->assertRedirect(route('admin.tasks.index'));

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_student_activity_is_private_and_admin_can_moderate_it(): void
    {
        $classA = SchoolClass::factory()->create();
        $classB = SchoolClass::factory()->create();
        $owner = User::factory()->forClass($classA)->create();
        $other = User::factory()->forClass($classB)->create();
        $admin = User::factory()->admin()->create();
        $startsAt = now()->addDay()->setTime(10, 0);

        $this->actingAs($owner);

        $this->get(route('student.activities.create'))->assertOk();

        $this->post(route('student.activities.store'), [
            'title' => 'Belajar kelompok',
            'description' => 'Membahas bab 3',
            'category' => 'akademik',
            'location' => 'Perpustakaan',
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('student.activities.index'));

        $activity = Activity::where('user_id', $owner->id)->firstOrFail();

        $this->assertNull($activity->school_class_id);
        $this->assertSame($owner->id, $activity->created_by);

        $this->get(route('student.activities.index'))
            ->assertOk()
            ->assertSee('Belajar kelompok')
            ->assertSee('Pribadi');

        $this->get(route('student.activities.edit', $activity))->assertOk();

        $this->patch(route('student.activities.update', $activity), [
            'title' => 'Belajar kelompok malam',
            'description' => 'Membahas bab 4',
            'category' => 'akademik',
            'location' => 'Ruang 7A',
            'starts_at' => $startsAt->copy()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('student.activities.index'));

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'user_id' => $owner->id,
            'school_class_id' => null,
            'title' => 'Belajar kelompok malam',
        ]);

        $this->actingAs($other);

        $this->get(route('student.activities.index'))
            ->assertOk()
            ->assertDontSee('Belajar kelompok malam');

        $this->get(route('student.activities.edit', $activity))->assertForbidden();
        $this->patch(route('student.activities.update', $activity), [
            'title' => 'Diambil alih',
            'category' => 'akademik',
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
        ])->assertForbidden();
        $this->delete(route('student.activities.destroy', $activity))->assertForbidden();

        $this->actingAs($admin);

        $this->get(route('admin.activities.index'))
            ->assertOk()
            ->assertSee('Belajar kelompok malam')
            ->assertSee($owner->name)
            ->assertSee('Pribadi');

        $this->get(route('admin.activities.edit', $activity))
            ->assertOk()
            ->assertSee('Kegiatan pribadi milik')
            ->assertSee($owner->name);

        $this->patch(route('admin.activities.update', $activity), [
            'title' => 'Kegiatan dimoderasi admin',
            'category' => 'sosial',
            'location' => 'Aula',
            'starts_at' => $startsAt->copy()->addDays(2)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDays(2)->addHours(1)->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('admin.activities.index'));

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'user_id' => $owner->id,
            'school_class_id' => null,
            'title' => 'Kegiatan dimoderasi admin',
        ]);

        $this->delete(route('admin.activities.destroy', $activity))
            ->assertRedirect(route('admin.activities.index'));

        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
    }

    public function test_schedule_reminders_are_sent_at_start_to_class_and_personal_owners(): void
    {
        $now = Carbon::parse('2026-12-07 07:00:00');
        $day = $now->isoWeekday();

        $classA = SchoolClass::factory()->create();
        $classB = SchoolClass::factory()->create();
        $subject = Subject::factory()->create();
        $studentA = User::factory()->forClass($classA)->create(['is_active' => true]);
        $studentB = User::factory()->forClass($classB)->create(['is_active' => true]);
        $inactive = User::factory()->forClass($classA)->create(['is_active' => false]);

        Schedule::factory()->create([
            'school_class_id' => $classA->id,
            'subject_id' => $subject->id,
            'day_of_week' => $day,
            'start_time' => '07:00',
            'end_time' => '08:00',
        ]);

        Schedule::create([
            'user_id' => $studentA->id,
            'school_class_id' => null,
            'subject_id' => null,
            'subject_name' => 'Les Matematika',
            'day_of_week' => $day,
            'start_time' => '07:00',
            'end_time' => '08:00',
        ]);

        Schedule::create([
            'user_id' => $studentB->id,
            'school_class_id' => null,
            'subject_id' => null,
            'subject_name' => 'Les Bahasa Inggris',
            'day_of_week' => $day,
            'start_time' => '07:00',
            'end_time' => '08:00',
        ]);

        config(['app.reminder_window_minutes' => 5]);

        $this->travelTo($now->copy()->subMinutes(5));

        $this->artisan('ingataja:send-schedule-reminders')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 0);

        $this->travelTo($now);

        $this->artisan('ingataja:send-schedule-reminders')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 3);
        $this->assertSame(2, $studentA->notifications()->count());
        $this->assertSame(1, $studentB->notifications()->count());
        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $studentA->id,
            'type' => ScheduleReminder::class,
        ]);
        $this->assertDatabaseHas('reminder_deliveries', [
            'type' => 'schedule',
            'user_id' => $studentA->id,
        ]);

        $this->artisan('ingataja:send-schedule-reminders')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 3);

        $this->travelBack();
    }
}
