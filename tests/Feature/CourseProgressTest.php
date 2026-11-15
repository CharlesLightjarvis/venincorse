<?php

use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseInstallmentStatus;
use App\Enums\CoursePaymentMethod;
use App\Enums\CoursePaymentPlan;
use App\Models\CourseCohort;
use App\Models\CourseEnrollment;
use App\Models\CourseInstallment;
use App\Models\CourseSession;
use App\Models\User;
use App\Notifications\CourseSessionNotesShared;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('administrator');
    $this->student = User::factory()->create();
    $this->student->assignRole('student');
    $this->cohort = CourseCohort::factory()->create(['starts_at' => now()->subWeek(), 'ends_at' => now()->addWeek()]);
    $this->enrollment = CourseEnrollment::factory()->confirmed()->create([
        'user_id' => $this->student->id, 'course_cohort_id' => $this->cohort->id,
    ]);
});

test('the teacher shares a session summary and homework that only confirmed students read', function () {
    $session = CourseSession::factory()->create(['course_cohort_id' => $this->cohort->id, 'starts_at' => now()->subDay()]);

    $this->actingAs($this->student)->put(route('course-sessions.notes.update', $session), ['summary' => 'x'])->assertForbidden();

    $this->actingAs($this->teacher)->put(route('course-sessions.notes.update', $session), [
        'summary' => '  Le parfait avec haben.  ', 'homework' => 'Arbeitsbuch p. 42',
    ])->assertSessionHasNoErrors();

    expect($session->fresh())->summary->toBe('Le parfait avec haben.')->homework->toBe('Arbeitsbuch p. 42');

    $this->put(route('course-sessions.notes.update', $session), ['summary' => str_repeat('a', 5001)])->assertInvalid(['summary']);
    $session->update(['cancelled_at' => now()]);
    $this->put(route('course-sessions.notes.update', $session), ['summary' => 'Ok'])->assertInvalid(['summary']);
    $session->update(['cancelled_at' => null]);

    $this->actingAs($this->student)->get(route('course-enrollments.show', $this->enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('enrollment.cohort.sessions.0.homework', 'Arbeitsbuch p. 42'));

    $this->enrollment->update(['status' => CourseEnrollmentStatus::Cancelled]);
    $this->get(route('course-enrollments.show', $this->enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('enrollment.cohort.sessions.0.homework', null));
});

test('students are emailed when the teacher shares homework, but not when nothing changed', function () {
    $session = CourseSession::factory()->create(['course_cohort_id' => $this->cohort->id, 'starts_at' => now()->subDay()]);
    $pending = CourseEnrollment::factory()->create(['course_cohort_id' => $this->cohort->id]);
    $this->actingAs($this->teacher);

    $this->put(route('course-sessions.notes.update', $session), ['homework' => 'Arbeitsbuch p. 42'])->assertSessionHasNoErrors();
    $this->put(route('course-sessions.notes.update', $session), ['homework' => 'Arbeitsbuch p. 42'])->assertSessionHasNoErrors();
    $this->put(route('course-sessions.notes.update', $session), ['homework' => ''])->assertSessionHasNoErrors();

    Notification::assertSentToTimes($this->student, CourseSessionNotesShared::class, 1);
    Notification::assertNotSentTo($pending->user, CourseSessionNotesShared::class);
});

test('a student prints the receipt of each payment collected, and only their own', function () {
    $this->actingAs($this->student)->get(route('course-receipts.show', $this->enrollment))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertSee('Reçu de paiement')
        ->assertSee('720,00 €', false);
    $this->get(route('course-enrollments.show', $this->enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('enrollment.has_receipt', true));

    $other = User::factory()->create();
    $other->assignRole('student');
    $this->actingAs($other)->get(route('course-receipts.show', $this->enrollment))->assertNotFound();

    $offered = CourseEnrollment::factory()->confirmed()->create(['user_id' => $other->id, 'payment_method' => CoursePaymentMethod::Offer]);
    $this->get(route('course-receipts.show', $offered))->assertNotFound();
});

test('with instalments, each paid instalment has its own receipt', function () {
    $this->enrollment->update(['payment_plan' => CoursePaymentPlan::Installments]);
    $paid = CourseInstallment::factory()->create([
        'course_enrollment_id' => $this->enrollment->id, 'position' => 1, 'amount_cents' => 24000,
        'status' => CourseInstallmentStatus::Paid, 'paid_at' => now(),
    ]);
    $scheduled = CourseInstallment::factory()->create(['course_enrollment_id' => $this->enrollment->id, 'position' => 2]);
    $foreign = CourseInstallment::factory()->create([
        'position' => 1, 'status' => CourseInstallmentStatus::Paid, 'paid_at' => now(),
    ]);
    $this->actingAs($this->student);

    $this->get(route('course-receipts.installment', [$this->enrollment, $paid]))->assertOk()->assertSee('Échéance 1 sur 2', false)->assertSee('240,00 €', false);
    $this->get(route('course-receipts.installment', [$this->enrollment, $scheduled]))->assertNotFound();
    $this->get(route('course-receipts.installment', [$this->enrollment, $foreign]))->assertNotFound();
    $this->get(route('course-receipts.show', $this->enrollment))->assertNotFound();
});
