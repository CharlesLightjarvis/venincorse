<?php

use App\Actions\ApplyWorkshopEnrollmentPayment;
use App\Enums\CourseEnrollmentStatus;
use App\Models\CourseEnrollment;
use App\Models\ExamEnrollment;
use App\Models\User;
use App\Models\WorkshopCohort;
use App\Models\WorkshopEnrollment;
use App\Models\WorkshopManual;
use App\Models\WorkshopSession;
use App\Notifications\WorkshopEnrolled;
use App\Notifications\WorkshopEnrolledForTeacher;
use App\Notifications\WorkshopEnrollmentCancelled;
use App\Notifications\WorkshopEnrollmentRefunded;
use App\Notifications\WorkshopSessionCancelled;
use App\Notifications\WorkshopSessionRescheduled;
use App\Services\WorkshopPaymentGateway;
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

function workshopCheckoutGateway(): MockInterface
{
    $gateway = Mockery::mock(WorkshopPaymentGateway::class);
    $gateway->shouldReceive('ready')->andReturnTrue();
    $gateway->shouldReceive('create')->andReturnUsing(fn (WorkshopEnrollment $enrollment) => Session::constructFrom([
        'id' => 'cs_test_'.substr($enrollment->id, -8),
        'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.substr($enrollment->id, -8),
    ]));
    app()->instance(WorkshopPaymentGateway::class, $gateway);

    return $gateway;
}

/** @return array<string, mixed> */
function paidWorkshopSession(WorkshopEnrollment $enrollment, array $overrides = []): array
{
    return [
        'id' => $enrollment->stripe_session_id ?? 'cs_test_workshop', 'livemode' => false, 'client_reference_id' => $enrollment->id,
        'metadata' => ['workshop_enrollment_id' => $enrollment->id], 'amount_total' => $enrollment->amount_cents, 'currency' => 'eur',
        'status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_test_workshop', ...$overrides,
    ];
}

test('a grammar pack gets its level sessions and pack price, one a week, a day off pushing the series', function () {
    $this->actingAs($this->student)->get(route('workshop-cohorts.index'))->assertForbidden();
    $startsOn = now()->addWeek()->startOfDay();

    $this->actingAs($this->teacher)->post(route('workshop-cohorts.store'), [
        'theme' => 'grammar', 'level' => 'a2', 'format' => 'group', 'sessions' => 1,
        'starts_on' => $startsOn->toDateString(), 'start_hour' => 18, 'capacity' => 5,
        'skipped_dates' => [$startsOn->addWeek()->toDateString()],
    ])->assertSessionHasNoErrors();

    $cohort = WorkshopCohort::query()->with('sessions')->sole();
    $days = $cohort->sessions->map(fn ($session) => $session->starts_at->setTimezone(config('trials.timezone'))->toDateString());
    expect($cohort->sessions)->toHaveCount(5)
        ->and($cohort->price_cents)->toBe(15000)
        ->and($cohort->sessions->first()->duration_minutes)->toBe(90)
        ->and($days->all())->not->toContain($startsOn->addWeek()->toDateString())
        ->and($days->last())->toBe($startsOn->addWeeks(5)->toDateString());
});

test('a practice workshop has the sessions the teacher chose, priced per session', function () {
    $this->actingAs($this->teacher)->post(route('workshop-cohorts.store'), [
        'theme' => 'wortschatz', 'level' => 'b1', 'format' => 'solo', 'sessions' => 3,
        'starts_on' => now()->addWeek()->toDateString(), 'start_hour' => 10, 'capacity' => 4, 'skipped_dates' => [],
    ])->assertSessionHasNoErrors();
    $this->post(route('workshop-cohorts.store'), [
        'theme' => 'sprechen', 'level' => 'b1', 'format' => 'group', 'sessions' => 7,
        'starts_on' => now()->addWeek()->toDateString(), 'start_hour' => 10, 'capacity' => 4, 'skipped_dates' => [],
    ])->assertInvalid(['sessions']);

    $cohort = WorkshopCohort::query()->with('sessions')->sole();
    expect($cohort->sessions)->toHaveCount(3)
        ->and($cohort->price_cents)->toBe(13500)
        ->and($cohort->capacity)->toBe(1)
        ->and($cohort->sessions->first()->duration_minutes)->toBe(60);
});

test('the public page lists the open workshops, and a student enrolls and is sent to Stripe', function () {
    $open = WorkshopCohort::factory()->create();
    WorkshopCohort::factory()->create(['is_published' => false]);
    workshopCheckoutGateway();

    $this->get(route('workshop-enrollments.create', ['theme' => 'sprechen', 'level' => 'a2']))
        ->assertInertia(fn (Assert $page) => $page->component('workshop-enrollments/create')
            ->has('cohorts', 1)
            ->where('cohorts.0.id', $open->id)
            ->where('selected.theme', 'sprechen')
            ->where('selected.level', 'a2'));

    $response = $this->actingAs($this->student)->post(route('workshop-enrollments.store'), [
        'cohort_id' => $open->id, 'goal' => 'Maîtriser les cas', 'timezone' => 'Europe/Paris', 'terms' => true,
    ]);

    $enrollment = WorkshopEnrollment::query()->sole();
    $response->assertRedirect($enrollment->checkout_url);
    expect($enrollment)
        ->status->toBe(CourseEnrollmentStatus::Pending)
        ->amount_cents->toBe($open->price_cents)
        ->stripe_session_id->toStartWith('cs_test_');
});

test('a workshop starting within the withdrawal period needs the early start request', function () {
    $cohort = WorkshopCohort::factory()->create(['starts_at' => now()->addDays(3)]);
    workshopCheckoutGateway();

    $this->actingAs($this->student)->post(route('workshop-enrollments.store'), [
        'cohort_id' => $cohort->id, 'goal' => 'Maîtriser les cas', 'timezone' => 'Europe/Paris', 'terms' => true,
    ])->assertInvalid(['early_start']);
    expect(WorkshopEnrollment::query()->count())->toBe(0);
});

test('a paid workshop session confirms the seat once, emails the student and the team, and never touches other offers', function () {
    $enrollment = WorkshopEnrollment::factory()->create(['user_id' => $this->student->id, 'stripe_session_id' => 'cs_test_workshop']);
    $course = CourseEnrollment::factory()->create(['stripe_session_id' => 'cs_test_course']);
    $exam = ExamEnrollment::factory()->create(['stripe_session_id' => 'cs_test_exam']);

    app(ApplyWorkshopEnrollmentPayment::class)->handle(paidWorkshopSession($enrollment), 'checkout.session.completed');
    app(ApplyWorkshopEnrollmentPayment::class)->handle(paidWorkshopSession($enrollment), 'checkout.session.completed');
    app(ApplyWorkshopEnrollmentPayment::class)->handle(paidWorkshopSession($enrollment, ['metadata' => ['course_enrollment_id' => $course->id]]), 'checkout.session.completed');
    app(ApplyWorkshopEnrollmentPayment::class)->handle(paidWorkshopSession($enrollment, ['metadata' => ['exam_enrollment_id' => $exam->id]]), 'checkout.session.completed');

    expect($enrollment->fresh()->status)->toBe(CourseEnrollmentStatus::Confirmed)
        ->and($course->fresh()->status)->toBe(CourseEnrollmentStatus::Pending)
        ->and($exam->fresh()->status)->toBe(CourseEnrollmentStatus::Pending);
    Notification::assertSentToTimes($this->student, WorkshopEnrolled::class, 1);
    Notification::assertSentTo($this->teacher, WorkshopEnrolledForTeacher::class);
});

test('a workshop payment arriving after the hold expired on a full group is refunded automatically', function () {
    $cohort = WorkshopCohort::factory()->create(['capacity' => 1]);
    WorkshopEnrollment::factory()->confirmed()->create(['workshop_cohort_id' => $cohort->id]);
    $late = WorkshopEnrollment::factory()->create([
        'user_id' => $this->student->id, 'workshop_cohort_id' => $cohort->id,
        'stripe_session_id' => 'cs_test_late', 'expires_at' => now()->subMinute(),
    ]);
    $gateway = Mockery::mock(WorkshopPaymentGateway::class);
    $gateway->shouldReceive('refund')->once();
    app()->instance(WorkshopPaymentGateway::class, $gateway);

    app(ApplyWorkshopEnrollmentPayment::class)->handle(paidWorkshopSession($late), 'checkout.session.completed');

    expect($late->fresh())->status->toBe(CourseEnrollmentStatus::Refunded)->refunded_cents->toBe($late->amount_cents);
    Notification::assertSentTo($this->student, WorkshopEnrollmentRefunded::class);
});

test('unpaid workshop holds expire and free the seat', function () {
    $enrollment = WorkshopEnrollment::factory()->create(['expires_at' => now()->subMinute()]);

    $this->artisan('workshops:expire-enrollments')->assertSuccessful();

    expect($enrollment->fresh()->status)->toBe(CourseEnrollmentStatus::Expired);
});

test('a student sees only their own workshops and receipts', function () {
    $mine = WorkshopEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id]);
    $unpaid = WorkshopEnrollment::factory()->create(['user_id' => $this->student->id]);
    $other = WorkshopEnrollment::factory()->confirmed()->create();
    $this->actingAs($this->student);

    $this->get(route('workshop-enrollments.index'))->assertInertia(fn (Assert $page) => $page->has('enrollments', 2));
    $this->get(route('workshop-enrollments.show', $mine))->assertInertia(fn (Assert $page) => $page
        ->component('workshop-enrollments/show')
        ->where('enrollment.has_receipt', true)
        ->has('enrollment.cohort.sessions'));
    $this->get(route('workshop-enrollments.show', $other))->assertNotFound();
    $this->get(route('workshop-receipts.show', $mine))->assertOk()->assertSee('Reçu de paiement');
    $this->get(route('workshop-receipts.show', $unpaid))->assertNotFound();
    $this->get(route('workshop-receipts.show', $other))->assertNotFound();
});

test('a confirmed student opens only the support of their workshop theme and level', function () {
    Storage::fake('local');
    $enrollment = WorkshopEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id]);
    $matching = WorkshopManual::factory()->create();
    $otherTheme = WorkshopManual::factory()->create(['theme' => 'sprechen']);
    Storage::disk('local')->put($matching->path, '%PDF-1.4 test');
    Storage::disk('local')->put($otherTheme->path, '%PDF-1.4 test');

    $this->actingAs($this->student)->get(route('workshop-enrollments.show', $enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('manual.id', $matching->id));
    $this->get(route('workshop-manuals.show', [$enrollment, $matching]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('workshop-manuals.show', [$enrollment, $otherTheme]))->assertNotFound();
    $this->post(route('workshop-manual-management.store'))->assertForbidden();
});

test('the teacher records the call, writes the notes, moves and cancels workshop sessions', function () {
    $cohort = WorkshopCohort::factory()->create(['starts_at' => now()->subDay()]);
    $started = WorkshopSession::factory()->create(['workshop_cohort_id' => $cohort->id, 'starts_at' => now()->subHour()]);
    $future = WorkshopSession::factory()->create(['workshop_cohort_id' => $cohort->id, 'position' => 2, 'starts_at' => now()->addWeek()]);
    $enrollment = WorkshopEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'workshop_cohort_id' => $cohort->id]);
    $examEnrollment = ExamEnrollment::factory()->confirmed()->create();

    $this->actingAs($this->student)->put(route('workshop-sessions.notes.update', $started), ['homework' => 'Exercice 1'])->assertForbidden();
    $this->actingAs($this->teacher)->put(route('workshop-sessions.attendance.update', $started), ['attendances' => [$examEnrollment->id => 'present']])
        ->assertInvalid(['attendances']);
    $this->put(route('workshop-sessions.attendance.update', $future), ['attendances' => [$enrollment->id => 'present']])
        ->assertInvalid(['attendances']);
    $this->put(route('workshop-sessions.attendance.update', $started), ['attendances' => [$enrollment->id => 'absent']])->assertSessionHasNoErrors();
    $this->put(route('workshop-sessions.notes.update', $started), ['summary' => 'Le datif', 'homework' => 'Exercice 1'])->assertSessionHasNoErrors();
    $this->put(route('workshop-sessions.update', $future), ['starts_at' => now()->addWeeks(2)->toIso8601String()])->assertSessionHasNoErrors();
    $this->put(route('workshop-sessions.update', $future), ['is_cancelled' => true, 'cancellation_reason' => 'Professeur absent'])->assertSessionHasNoErrors();

    Notification::assertSentTo($this->student, WorkshopSessionRescheduled::class);
    Notification::assertSentTo($this->student, WorkshopSessionCancelled::class);
    $this->actingAs($this->student)->get(route('workshop-enrollments.show', $enrollment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('enrollment.attendances.0.status', 'absent')
            ->where('enrollment.cohort.sessions.0.homework', 'Exercice 1'));
});

test('the team enrolls a student manually, then cancels with a partial Stripe refund never above what was paid', function () {
    $cohort = WorkshopCohort::factory()->create(['capacity' => 2]);
    $paid = WorkshopEnrollment::factory()->confirmed()->create(['workshop_cohort_id' => $cohort->id, 'amount_cents' => 18000]);
    $gateway = Mockery::mock(WorkshopPaymentGateway::class);
    $gateway->shouldReceive('session')->andReturn(['payment_intent' => 'pi_workshop']);
    $gateway->shouldReceive('refund')->once()->withArgs(fn ($refunded, string $paymentIntent, int $amount) => $paymentIntent === 'pi_workshop' && $amount === 8000);
    app()->instance(WorkshopPaymentGateway::class, $gateway);

    $this->actingAs($this->student)->post(route('manual-workshop-enrollments.store'), [
        'email' => $this->student->email, 'cohort_id' => $cohort->id, 'payment_method' => 'offer',
    ])->assertForbidden();
    $this->actingAs($this->teacher)->post(route('manual-workshop-enrollments.store'), [
        'email' => $this->student->email, 'cohort_id' => $cohort->id, 'payment_method' => 'offer',
    ])->assertSessionHasNoErrors();
    Notification::assertSentTo($this->student, WorkshopEnrolled::class);

    $this->post(route('workshop-enrollment-cancellations.store', $paid), ['refund_cents' => 20000, 'reason' => 'Rétractation'])
        ->assertSessionHasErrors('refund_cents');
    $this->post(route('workshop-enrollment-cancellations.store', $paid), ['refund_cents' => 8000, 'reason' => 'Rétractation'])
        ->assertSessionHasNoErrors();

    expect($paid->fresh())->status->toBe(CourseEnrollmentStatus::Cancelled)->refunded_cents->toBe(8000);
    Notification::assertSentTo($paid->user, WorkshopEnrollmentCancelled::class);
});

test('cancelling a workshop group refunds confirmed students and cancels future sessions', function () {
    $cohort = WorkshopCohort::factory()->create();
    $session = WorkshopSession::factory()->create(['workshop_cohort_id' => $cohort->id, 'starts_at' => now()->addWeek()]);
    $enrollment = WorkshopEnrollment::factory()->confirmed()->create(['user_id' => $this->student->id, 'workshop_cohort_id' => $cohort->id]);
    $gateway = Mockery::mock(WorkshopPaymentGateway::class);
    $gateway->shouldReceive('session')->andReturn(['payment_intent' => 'pi_workshop']);
    $gateway->shouldReceive('refund')->once();
    app()->instance(WorkshopPaymentGateway::class, $gateway);

    $this->actingAs($this->teacher)->post(route('workshop-cohort-cancellations.store', $cohort), ['reason' => 'Pas assez d’inscrits'])
        ->assertSessionHasNoErrors();

    expect($cohort->fresh()->isCancelled())->toBeTrue()
        ->and($session->fresh()->isCancelled())->toBeTrue()
        ->and($enrollment->fresh())->status->toBe(CourseEnrollmentStatus::Cancelled)->refunded_cents->toBe($enrollment->amount_cents);
});
