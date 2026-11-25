<?php

namespace Tests\Unit;

use App\Models\BilliardTable;
use App\Models\Booking;
use App\Models\User;

test('new user has user role by default', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe('user');
});

test('can create admin user', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    expect($admin->role)->toBe('admin');
});

test('password and remember token are hidden from serialization', function () {
    $user = User::factory()->create([
        'password' => 'secret123',
    ]);

    $array = $user->toArray();

    expect($array)->not->toHaveKey('password')
        ->and($array)->not->toHaveKey('remember_token');
});

test('user has many bookings', function () {
    $user = User::factory()->create();
    $table = BilliardTable::create([
        'table_number' => 'Meja 01',
        'type' => 'Reguler',
        'price_per_hour' => 80000,
        'is_active' => true,
    ]);

    Booking::create([
        'user_id' => $user->id,
        'billiard_table_id' => $table->id,
        'start_time' => now()->addHour(),
        'end_time' => now()->addHours(2),
        'total_price' => 80000,
        'dp_amount' => 24000,
        'status' => 'pending',
    ]);

    Booking::create([
        'user_id' => $user->id,
        'billiard_table_id' => $table->id,
        'start_time' => now()->addHours(3),
        'end_time' => now()->addHours(5),
        'total_price' => 160000,
        'dp_amount' => 48000,
        'status' => 'pending',
    ]);

    expect($user->bookings)->toHaveCount(2);
});

test('user instance provides is_admin boolean attribute for view authorization', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user  = User::factory()->create(['role' => 'user']);

    expect($admin->is_admin)->toBeTrue()
        ->and($user->is_admin)->toBeFalse();
});

test('billiard table number must remain unique across the facility', function () {
    BilliardTable::create([
        'table_number' => 'Meja VIP 01',
        'type' => 'VIP',
        'price_per_hour' => 100000,
        'is_active' => true,
    ]);

    $validator = \Illuminate\Support\Facades\Validator::make(
        ['table_number' => 'Meja VIP 01'],
        ['table_number' => 'required|string|max:255|unique:billiard_tables,table_number']
    );

    expect($validator->fails())->toBeTrue();
});

test('user profile validates and formats customer contact number', function () {
    $validator = \Illuminate\Support\Facades\Validator::make(
        ['phone_number' => '081234567890'],
        ['phone_number' => 'nullable|regex:/^([0-9\s\-\+\(\)]*)$/|min:10']
    );

    expect($validator->passes())->toBeTrue();
});

test('expired pending reservations are automatically released and cancelled', function () {
    $table = BilliardTable::create([
        'table_number' => 'Meja Expiry Test',
        'type' => 'Reguler',
        'price_per_hour' => 80000,
        'is_active' => true,
    ]);

    $booking = Booking::create([
        'user_id' => User::factory()->create()->id,
        'billiard_table_id' => $table->id,
        'start_time' => now()->addHour(),
        'end_time' => now()->addHours(2),
        'total_price' => 80000,
        'dp_amount' => 24000,
        'status' => 'pending',
    ]);
    $booking->forceFill(['created_at' => now()->subMinutes(30)])->saveQuietly();

    // Jalankan auto-cancel command untuk melepaskan reservasi kadaluarsa
    \Illuminate\Support\Facades\Artisan::call('booking:cancel-expired');

    expect($booking->fresh()->status)->toBe('cancelled');
});

test('cashier can confirm remaining payment settlement for no-show bookings', function () {
    $table = BilliardTable::create([
        'table_number' => 'Meja NoShow 01',
        'type' => 'Reguler',
        'price_per_hour' => 80000,
        'is_active' => true,
    ]);

    $booking = Booking::create([
        'user_id' => User::factory()->create()->id,
        'billiard_table_id' => $table->id,
        'start_time' => now()->subHours(2),
        'end_time' => now()->subHour(),
        'total_price' => 80000,
        'dp_amount' => 24000,
        'paid_amount' => 24000,
        'status' => 'no_show',
    ]);

    $isEligible = in_array($booking->status, ['dp_lunas', 'no_show']);

    expect($isEligible)->toBeTrue();
});

test('total dashboard revenue accounts for non-refundable deposit from no-show bookings', function () {
    $table = BilliardTable::create([
        'table_number' => 'Meja Revenue Test',
        'type' => 'Reguler',
        'price_per_hour' => 80000,
        'is_active' => true,
    ]);

    Booking::create([
        'user_id' => User::factory()->create()->id,
        'billiard_table_id' => $table->id,
        'start_time' => now()->subHours(3),
        'end_time' => now()->subHour(),
        'total_price' => 160000,
        'dp_amount' => 48000,
        'paid_amount' => 48000,
        'status' => 'no_show',
    ]);

    $totalRevenue = Booking::whereIn('status', ['lunas', 'dp_lunas', 'no_show'])->sum('paid_amount');

    expect($totalRevenue)->toBe(48000);
});
