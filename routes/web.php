<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\DailyRoutineController as AdminDailyRoutineController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\LifestyleChecklistController as AdminLifestyleChecklistController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SchoolClassController as AdminSchoolClassController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\Student\ActivityController as StudentActivityController;
use App\Http\Controllers\Student\CalendarController as StudentCalendarController;
use App\Http\Controllers\Student\DashboardController as StudentDashboard;
use App\Http\Controllers\Student\LifestyleController as StudentLifestyleController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\RoutineController as StudentRoutineController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Student\TaskController as StudentTaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'student.dashboard');
})->name('home');

Route::view('/privasi', 'legal.privacy')->name('privacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifikasi/jumlah', [StudentNotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/push/langganan', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/langganan', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');
    Route::post('/push/uji', [PushSubscriptionController::class, 'test'])->name('push.test');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboard::class)->name('dashboard');

    Route::patch('students/{student}/toggle', [AdminStudentController::class, 'toggle'])->name('students.toggle');
    Route::patch('students/{student}/password', [AdminStudentController::class, 'resetPassword'])->name('students.password');
    Route::resource('students', AdminStudentController::class)->except('show');

    Route::resource('classes', AdminSchoolClassController::class)
        ->parameters(['classes' => 'schoolClass'])
        ->except('show');

    Route::resource('subjects', AdminSubjectController::class)->except('show');
    Route::resource('schedules', AdminScheduleController::class)->except('show');

    Route::get('tasks/{task}/progress', [AdminTaskController::class, 'progress'])->name('tasks.progress');
    Route::resource('tasks', AdminTaskController::class)->except('show');
    Route::resource('activities', AdminActivityController::class)->except('show');
    Route::resource('announcements', AdminAnnouncementController::class)->except('show');

    Route::patch('routines/{routine}/toggle', [AdminDailyRoutineController::class, 'toggle'])->name('routines.toggle');
    Route::resource('routines', AdminDailyRoutineController::class)->except('show')->parameters(['routines' => 'routine']);

    Route::get('lifestyle', [AdminLifestyleChecklistController::class, 'index'])->name('lifestyle.index');
    Route::get('lifestyle/tambah', [AdminLifestyleChecklistController::class, 'create'])->name('lifestyle.create');
    Route::post('lifestyle', [AdminLifestyleChecklistController::class, 'store'])->name('lifestyle.store');
    Route::get('lifestyle/{checklist}/edit', [AdminLifestyleChecklistController::class, 'edit'])->name('lifestyle.edit');
    Route::patch('lifestyle/{checklist}', [AdminLifestyleChecklistController::class, 'update'])->name('lifestyle.update');
    Route::delete('lifestyle/{checklist}', [AdminLifestyleChecklistController::class, 'destroy'])->name('lifestyle.destroy');
});

Route::middleware(['auth', 'role:student'])->prefix('klien')->name('student.')->group(function () {
    Route::get('/', StudentDashboard::class)->name('dashboard');

    Route::get('jadwal', [StudentScheduleController::class, 'index'])->name('schedule');
    Route::get('jadwal/tambah', [StudentScheduleController::class, 'create'])->name('schedules.create');
    Route::post('jadwal', [StudentScheduleController::class, 'store'])->name('schedules.store');
    Route::get('jadwal/{schedule}/edit', [StudentScheduleController::class, 'edit'])->name('schedules.edit');
    Route::patch('jadwal/{schedule}', [StudentScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('jadwal/{schedule}', [StudentScheduleController::class, 'destroy'])->name('schedules.destroy');

    Route::get('jadwal-harian', [StudentRoutineController::class, 'index'])->name('routines.index');
    Route::get('jadwal-harian/tambah', [StudentRoutineController::class, 'create'])->name('routines.create');
    Route::post('jadwal-harian', [StudentRoutineController::class, 'store'])->name('routines.store');
    Route::get('jadwal-harian/{routine}/edit', [StudentRoutineController::class, 'edit'])->name('routines.edit');
    Route::patch('jadwal-harian/{routine}', [StudentRoutineController::class, 'update'])->name('routines.update');
    Route::delete('jadwal-harian/{routine}', [StudentRoutineController::class, 'destroy'])->name('routines.destroy');
    Route::patch('jadwal-harian/{routine}/toggle', [StudentRoutineController::class, 'toggle'])->name('routines.toggle');

    Route::get('tugas', [StudentTaskController::class, 'index'])->name('tasks.index');
    Route::get('tugas/tambah', [StudentTaskController::class, 'create'])->name('tasks.create');
    Route::post('tugas', [StudentTaskController::class, 'store'])->name('tasks.store');
    Route::get('tugas/{task}/edit', [StudentTaskController::class, 'edit'])->name('tasks.edit');
    Route::patch('tugas/{task}', [StudentTaskController::class, 'update'])->name('tasks.update');
    Route::delete('tugas/{task}', [StudentTaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('tugas/{task}/selesai', [StudentTaskController::class, 'complete'])->name('tasks.complete');

    Route::get('kegiatan', [StudentActivityController::class, 'index'])->name('activities.index');
    Route::get('kegiatan/tambah', [StudentActivityController::class, 'create'])->name('activities.create');
    Route::post('kegiatan', [StudentActivityController::class, 'store'])->name('activities.store');
    Route::get('kegiatan/{activity}/edit', [StudentActivityController::class, 'edit'])->name('activities.edit');
    Route::patch('kegiatan/{activity}', [StudentActivityController::class, 'update'])->name('activities.update');
    Route::delete('kegiatan/{activity}', [StudentActivityController::class, 'destroy'])->name('activities.destroy');
    Route::get('kalender', StudentCalendarController::class)->name('calendar');

    Route::get('gaya-hidup', [StudentLifestyleController::class, 'index'])->name('lifestyle.index');

    Route::get('notifikasi', [StudentNotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifikasi/baca-semua', [StudentNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('notifikasi/{notification}/baca', [StudentNotificationController::class, 'markAsRead'])->name('notifications.read');
});
