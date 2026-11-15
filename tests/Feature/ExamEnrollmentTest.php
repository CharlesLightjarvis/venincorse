<?php

use App\Actions\ApplyExamEnrollmentPayment;
use App\Enums\CourseEnrollmentStatus;
use App\Enums\ExamSessionKind;
use App\Models\CourseEnrollment;
use App\Models\ExamCohort;
use App\Models\ExamEnrollment;
use App\Models\ExamManual;
use App\Models\ExamSession;
use App\Models\User;
use App\Notifications\ExamEnrolled;
use App\Notifications\ExamEnrolledForTeacher;
use App\Notifications\ExamEnrollmentCancelled;
use App\Notifications\ExamEnrollmentRefunded;
use App\Notifications\ExamScheduleChanged;
use App\Notifications\ExamSessionCancelled;
use App\Notifications\ExamSessionRescheduled;
use App\Services\ExamPaymentGateway;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Stripe\Checkout\Session;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('administrator');
    $this->student = User::factory()->create();
    $this->student->assignRole('student');
});

test('the teacher records the call of a started exam session, only for its confirmed students', function () {
    $cohort = ExamCohort::factory()->create(['starts_at' => now()->subDay()]);
    $session = ExamSession::factory()->create(['exam_cohort_id' => $cohort->id, 'starts_at' => now()->subHour()]);
    $future = ExamSession::factory()->create(['exam_cohort_id' => $cohort->id, 'position' => 2, 'starts_at' => now()->addDay()]);
    $enrollment = ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'exam_cohort_id' => $cohort->id]);
    $courseEnrollment = CourseEnrollment::factory()->confirmed()->create();

    $this->actingAs($this->student)->put(route('exam-sessions.attendance.update', $session), ['attendances' => [$enrollment->id => 'present']])
        ->assertForbidden();
    $this->actingAs($this->teacher)->put(route('exam-sessions.attendance.update', $session), ['attendances' => [$courseEnrollment->id => 'present']])
        ->assertInvalid(['attendances']);
    $this->put(route('exam-sessions.attendance.update', $future), ['attendances' => [$enrollment->id => 'present']])
        ->assertInvalid(['attendances']);
    $this->put(route('exam-sessions.attendance.update', $session), ['attendances' => [$enrollment->id => 'absent']])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->student)->get(route('exam-enrollments.show', $enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('enrollment.attendances.0.status', 'absent'));
});

test('the teacher moves and cancels a future exam session, and students are emailed', function () {
    $cohort = ExamCohort::factory()->create();
    $session = ExamSession::factory()->create(['exam_cohort_id' => $cohort->id, 'starts_at' => now()->addWeek()]);
    ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'exam_cohort_id' => $cohort->id]);
    $this->actingAs($this->teacher);

    $this->put(route('exam-sessions.update', $session), ['starts_at' => now()->addWeeks(2)->toIso8601String()])->assertSessionHasNoErrors();
    $this->put(route('exam-sessions.update', $session), ['is_cancelled' => true, 'cancellation_reason' => 'Professeur absent'])->assertSessionHasNoErrors();

    expect($session->fresh()->isCancelled())->toBeTrue();
    Notification::assertSentTo($this->student, ExamSessionRescheduled::class);
    Notification::assertSentTo($this->student, ExamSessionCancelled::class);

    $this->put(route('exam-sessions.update', $session), ['is_cancelled' => false])->assertSessionHasNoErrors();
    expect($session->fresh()->isCancelled())->toBeFalse();
});

test('cancelling an exam group refunds confirmed students and cancels future sessions', function () {
    $cohort = ExamCohort::factory()->create();
    $session = ExamSession::factory()->create(['exam_cohort_id' => $cohort->id, 'starts_at' => now()->addWeek()]);
    $enrollment = ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'exam_cohort_id' => $cohort->id, 'amount_cents' => 45000]);
    $gateway = Mockery::mock(ExamPaymentGateway::class);
    $gateway->shouldReceive('session')->andReturn(['payment_intent' => 'pi_exam']);
    $gateway->shouldReceive('refund')->once()->withArgs(fn ($refunded, string $paymentIntent, int $amount) => $amount === 45000);
    app()->instance(ExamPaymentGateway::class, $gateway);

    $this->actingAs($this->teacher)->post(route('exam-cohort-cancellations.store', $cohort), ['reason' => 'Pas assez d’inscrits'])
        ->assertSessionHasNoErrors();

    expect($cohort->fresh()->isCancelled())->toBeTrue()
        ->and($session->fresh()->isCancelled())->toBeTrue()
        ->and($enrollment->fresh())->status->toBe(CourseEnrollmentStatus::Cancelled)->refunded_cents->toBe(45000);
});

test('a confirmed student opens only the manuals of their certificate and level', function () {
    Storage::fake('local');
    $cohort = ExamCohort::factory()->create();
    $enrollment = ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'exam_cohort_id' => $cohort->id]);
    $matching = ExamManual::factory()->create();
    $otherProvider = ExamManual::factory()->create(['provider' => 'telc']);
    Storage::disk('local')->put($matching->path, '%PDF-1.4 test');
    Storage::disk('local')->put($otherProvider->path, '%PDF-1.4 test');

    $this->actingAs($this->student)->get(route('exam-enrollments.show', $enrollment))
        ->assertInertia(fn (Assert $page) => $page->has('manuals', 1)->where('manuals.0.id', $matching->id));
    $this->get(route('exam-manuals.show', [$enrollment, $matching]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('exam-manuals.show', [$enrollment, $otherProvider]))->assertNotFound();
    $this->post(route('exam-manual-management.store'))->assertForbidden();
});

test('the team enrolls a student manually, and a manual refund never calls Stripe', function () {
    $cohort = ExamCohort::factory()->create(['capacity' => 2]);
    $gateway = Mockery::mock(ExamPaymentGateway::class);
    $gateway->shouldNotReceive('refund');
    app()->instance(ExamPaymentGateway::class, $gateway);

    $this->actingAs($this->student)->post(route('manual-exam-enrollments.store'), [
        'email' => $this->student->email, 'cohort_id' => $cohort->id, 'payment_method' => 'offer',
    ])->assertForbidden();
    $this->actingAs($this->teacher)->post(route('manual-exam-enrollments.store'), [
        'email' => $this->student->email, 'cohort_id' => $cohort->id, 'payment_method' => 'bank_transfer',
    ])->assertInvalid(['payment_reference']);
    $this->post(route('manual-exam-enrollments.store'), [
        'email' => $this->student->email, 'cohort_id' => $cohort->id, 'payment_method' => 'bank_transfer', 'payment_reference' => 'Virement 4521',
    ])->assertSessionHasNoErrors();
    $this->post(route('manual-exam-enrollments.store'), [
        'email' => $this->student->email, 'cohort_id' => $cohort->id, 'payment_method' => 'offer',
    ])->assertInvalid(['email']);

    $enrollment = ExamEnrollment::query()->sole();
    expect($enrollment)->status->toBe(CourseEnrollmentStatus::Confirmed)->amount_cents->toBe($cohort->price_cents);
    Notification::assertSentTo($this->student, ExamEnrolled::class);

    $this->post(route('exam-enrollment-cancellations.store', $enrollment), ['refund_cents' => 10000, 'reason' => 'Rétractation'])
        ->assertSessionHasNoErrors();
    expect($enrollment->fresh()->refunded_cents)->toBe(10000);
});

test('replanning keeps started sessions and lays the remaining ones, mock exams last', function () {
    $cohort = ExamCohort::factory()->create(['starts_at' => now()->subWeek()]);
    $past = ExamSession::factory()->create(['exam_cohort_id' => $cohort->id, 'position' => 1, 'starts_at' => now()->subWeek()]);
    ExamSession::factory()->create(['exam_cohort_id' => $cohort->id, 'position' => 2, 'starts_at' => now()->addDay()]);
    ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'exam_cohort_id' => $cohort->id]);

    $this->actingAs($this->teacher)->put(route('exam-cohort-schedules.update', $cohort), [
        'pace' => 'intensive', 'starts_on' => now()->addWeek()->toDateString(), 'start_hour' => 10,
    ])->assertSessionHasNoErrors();

    $sessions = $cohort->sessions()->get();
    expect($sessions)->toHaveCount(12)
        ->and($sessions->first()->is($past))->toBeTrue()
        ->and($sessions->last()->kind)->toBe(ExamSessionKind::Mock)
        ->and($cohort->fresh()->pace->value)->toBe('intensive');
    Notification::assertSentTo($this->student, ExamScheduleChanged::class);
});

test('exam session notes are managed by teachers and visible only to confirmed students', function () {
    $cohort = ExamCohort::factory()->create();
    $session = ExamSession::factory()->create(['exam_cohort_id' => $cohort->id]);
    $enrollment = ExamEnrollment::factory()->confirmed()->create([
        'user_id' => $this->student->id,
        'exam_cohort_id' => $cohort->id,
    ]);

    $this->actingAs($this->student)->put(route('exam-sessions.notes.update', $session), ['homework' => 'Exercice 1'])
        ->assertForbidden();
    $this->actingAs($this->teacher)->put(route('exam-sessions.notes.update', $session), ['homework' => str_repeat('a', 5001)])
        ->assertInvalid(['homework']);
    $this->put(route('exam-sessions.notes.update', $session), ['summary' => 'Révision', 'homework' => 'Exercice 1'])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get(route('exam-enrollments.show', $enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('enrollment.cohort.sessions.0.homework', 'Exercice 1'));
    $enrollment->update(['status' => CourseEnrollmentStatus::Cancelled]);
    $this->get(route('exam-enrollments.show', $enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('enrollment.cohort.sessions.0.homework', null));
});

function examCheckoutGateway(): MockInterface
{
    $gateway = Mockery::mock(ExamPaymentGateway::class);
    $gateway->shouldReceive('ready')->andReturnTrue();
    $gateway->shouldReceive('create')->andReturnUsing(fn (ExamEnrollment $enrollment) => Session::constructFrom([
        'id' => 'cs_test_'.substr($enrollment->id, -8),
        'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.substr($enrollment->id, -8),
    ]));
    app()->instance(ExamPaymentGateway::class, $gateway);

    return $gateway;
}

/** @return array<string, mixed> */
function paidExamSession(ExamEnrollment $enrollment, array $overrides = []): array
{
    return [
        'id' => $enrollment->stripe_session_id ?? 'cs_test_exam', 'livemode' => false, 'client_reference_id' => $enrollment->id,
        'metadata' => ['exam_enrollment_id' => $enrollment->id], 'amount_total' => $enrollment->amount_cents, 'currency' => 'eur',
        'status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_test_exam', ...$overrides,
    ];
}

test('the teacher opens a group whose training sessions and mock exams are planned and priced from the catalog', function () {
    $this->actingAs($this->student)->get(route('exam-cohorts.index'))->assertForbidden();

    $this->actingAs($this->teacher)->post(route('exam-cohorts.store'), [
        'provider' => 'goethe', 'level' => 'b1', 'scope' => 'full', 'format' => 'group', 'pace' => 'regular',
        'starts_on' => now()->addWeek()->toDateString(), 'start_hour' => 18, 'capacity' => 5, 'skipped_dates' => [],
    ])->assertSessionHasNoErrors();

    $cohort = ExamCohort::query()->with('sessions')->sole();
    expect($cohort->sessions)->toHaveCount(12)
        ->and($cohort->sessions->last()->kind)->toBe(ExamSessionKind::Mock)
        ->and($cohort->sessions->where('kind', ExamSessionKind::Mock))->toHaveCount(2)
        ->and($cohort->sessions->first()->duration_minutes)->toBe(90)
        ->and($cohort->price_cents)->toBe(45000)
        ->and($cohort->capacity)->toBe(5);
    expect($cohort->sessions->every(fn ($session) => in_array($session->starts_at->setTimezone(config('trials.timezone'))->dayOfWeekIso, [2, 4], true)))->toBeTrue();
});

test('the public page lists the open groups, and a student enrolls and is sent to Stripe', function () {
    $open = ExamCohort::factory()->create();
    ExamCohort::factory()->create(['is_published' => false]);
    examCheckoutGateway();

    $this->get(route('exam-enrollments.create', ['provider' => 'goethe', 'level' => 'b1']))
        ->assertInertia(fn (Assert $page) => $page->component('exam-enrollments/create')
            ->has('cohorts', 1)
            ->where('cohorts.0.id', $open->id)
            ->where('selected.provider', 'goethe'));

    $response = $this->actingAs($this->student)->post(route('exam-enrollments.store'), [
        'cohort_id' => $open->id, 'goal' => 'Obtenir le B1 pour mon visa', 'exam_date' => $open->ends_at->addWeek()->toDateString(),
        'timezone' => 'Europe/Paris', 'terms' => true,
    ]);

    $enrollment = ExamEnrollment::query()->sole();
    $response->assertRedirect($enrollment->checkout_url);
    expect($enrollment)
        ->status->toBe(CourseEnrollmentStatus::Pending)
        ->amount_cents->toBe($open->price_cents)
        ->stripe_session_id->toStartWith('cs_test_');
});

test('a group ending after the student exam date is refused', function () {
    $cohort = ExamCohort::factory()->create();
    examCheckoutGateway();

    $this->actingAs($this->student)->post(route('exam-enrollments.store'), [
        'cohort_id' => $cohort->id, 'goal' => 'Obtenir le B1 pour mon visa', 'exam_date' => $cohort->ends_at->subDay()->toDateString(),
        'timezone' => 'Europe/Paris', 'terms' => true,
    ])->assertInvalid(['exam_date']);
    expect(ExamEnrollment::query()->count())->toBe(0);
});

test('a paid session confirms the seat once, emails the student and the team, and never touches a course enrollment', function () {
    $enrollment = ExamEnrollment::factory()->create(['user_id' => $this->student->id, 'stripe_session_id' => 'cs_test_exam']);
    $course = CourseEnrollment::factory()->create(['stripe_session_id' => 'cs_test_course']);

    app(ApplyExamEnrollmentPayment::class)->handle(paidExamSession($enrollment), 'checkout.session.completed');
    app(ApplyExamEnrollmentPayment::class)->handle(paidExamSession($enrollment), 'checkout.session.completed');
    app(ApplyExamEnrollmentPayment::class)->handle(paidExamSession($enrollment, ['metadata' => ['course_enrollment_id' => $course->id]]), 'checkout.session.completed');

    expect($enrollment->fresh()->status)->toBe(CourseEnrollmentStatus::Confirmed)
        ->and($course->fresh()->status)->toBe(CourseEnrollmentStatus::Pending);
    Notification::assertSentToTimes($this->student, ExamEnrolled::class, 1);
    Notification::assertSentTo($this->teacher, ExamEnrolledForTeacher::class);
});

test('a payment arriving after the hold expired on a full group is refunded automatically', function () {
    $cohort = ExamCohort::factory()->create(['capacity' => 1]);
    ExamEnrollment::factory()->confirmed()->create(['exam_cohort_id' => $cohort->id]);
    $late = ExamEnrollment::factory()->create([
        'user_id' => $this->student->id, 'exam_cohort_id' => $cohort->id,
        'stripe_session_id' => 'cs_test_late', 'expires_at' => now()->subMinute(),
    ]);
    $gateway = Mockery::mock(ExamPaymentGateway::class);
    $gateway->shouldReceive('refund')->once();
    app()->instance(ExamPaymentGateway::class, $gateway);

    app(ApplyExamEnrollmentPayment::class)->handle(paidExamSession($late), 'checkout.session.completed');

    expect($late->fresh())->status->toBe(CourseEnrollmentStatus::Refunded)->refunded_cents->toBe($late->amount_cents);
    Notification::assertSentTo($this->student, ExamEnrollmentRefunded::class);
});

test('unpaid holds expire and free the seat', function () {
    $enrollment = ExamEnrollment::factory()->create(['expires_at' => now()->subMinute()]);

    $this->artisan('exams:expire-enrollments')->assertSuccessful();

    expect($enrollment->fresh()->status)->toBe(CourseEnrollmentStatus::Expired);
});

test('a student sees only their own preparations and receipts', function () {
    $mine = ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id]);
    $unpaid = ExamEnrollment::factory()->create(['user_id' => $this->student->id]);
    $other = ExamEnrollment::factory()->confirmed()->create();
    $this->actingAs($this->student);

    $this->get(route('exam-enrollments.index'))->assertInertia(fn (Assert $page) => $page->has('enrollments', 2));
    $this->get(route('exam-enrollments.show', $mine))->assertInertia(fn (Assert $page) => $page
        ->component('exam-enrollments/show')
        ->where('enrollment.has_receipt', true)
        ->has('enrollment.cohort.sessions'));
    $this->get(route('exam-enrollments.show', $other))->assertNotFound();
    $this->get(route('exam-receipts.show', $mine))->assertOk()->assertSee('Reçu de paiement')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $this->get(route('exam-receipts.show', $unpaid))->assertNotFound();
    $this->get(route('exam-receipts.show', $other))->assertNotFound();
});

test('the teacher cancels an enrollment with a partial Stripe refund, never more than paid', function () {
    $enrollment = ExamEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'amount_cents' => 45000]);
    $gateway = Mockery::mock(ExamPaymentGateway::class);
    $gateway->shouldReceive('session')->andReturn(['payment_intent' => 'pi_exam']);
    $gateway->shouldReceive('refund')->once()->withArgs(fn ($refunded, string $paymentIntent, int $amount) => $paymentIntent === 'pi_exam' && $amount === 20000);
    app()->instance(ExamPaymentGateway::class, $gateway);
    $this->actingAs($this->teacher);

    $this->post(route('exam-enrollment-cancellations.store', $enrollment), ['refund_cents' => 50000, 'reason' => 'Rétractation'])
        ->assertSessionHasErrors('refund_cents');
    $this->post(route('exam-enrollment-cancellations.store', $enrollment), ['refund_cents' => 20000, 'reason' => 'Rétractation'])
        ->assertSessionHasNoErrors();

    expect($enrollment->fresh())->status->toBe(CourseEnrollmentStatus::Cancelled)->refunded_cents->toBe(20000);
    Notification::assertSentTo($this->student, ExamEnrollmentCancelled::class);

    $this->actingAs($this->student)
        ->post(route('exam-enrollment-cancellations.store', $enrollment), ['refund_cents' => 0, 'reason' => 'Je pars'])
        ->assertForbidden();
});
