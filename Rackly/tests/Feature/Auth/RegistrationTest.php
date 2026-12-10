<?php

use App\Models\PendingRegistration;
use App\Models\User;
use App\Notifications\RegistrationOtpNotification;
use Illuminate\Support\Facades\Notification;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('registration waits for email otp verification before creating a user', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('verification.otp'));
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    $this->assertDatabaseHas('pending_registrations', ['email' => 'test@example.com']);
    Notification::assertSentOnDemand(RegistrationOtpNotification::class);
});

test('a valid otp completes registration and logs the user in', function () {
    Notification::fake();
    $code = null;

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    Notification::assertSentOnDemand(
        RegistrationOtpNotification::class,
        function (RegistrationOtpNotification $notification) use (&$code) {
            $code = $notification->code;

            return true;
        },
    );

    $response = $this->post(route('verification.otp.verify'), ['code' => $code]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs(User::where('email', 'test@example.com')->first());
    $this->assertNotNull(User::where('email', 'test@example.com')->first()->email_verified_at);
    $this->assertDatabaseMissing('pending_registrations', ['email' => 'test@example.com']);
});

test('an invalid otp does not create an account', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response = $this->post(route('verification.otp.verify'), ['code' => '000000']);

    $response->assertSessionHasErrors('code');
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    $this->assertSame(1, PendingRegistration::where('email', 'test@example.com')->value('attempt_count'));
});
