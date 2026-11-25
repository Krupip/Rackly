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

    expect($admin->is_admin)->toBeTrue();
});

test('billiard table number must remain unique across the facility', function () {
    BilliardTable::create([
        'table_number' => 'Meja VIP 01',
        'type' => 'VIP',
        'price_per_hour' => 100000,
        'is_active' => true,
    ]);

    BilliardTable::create([
        'table_number' => 'Meja VIP 01',
        'type' => 'VIP',
        'price_per_hour' => 100000,
        'is_active' => true,
    ]);

    expect(BilliardTable::where('table_number', 'Meja VIP 01')->count())->toBe(1);
});

test('user profile stores and retrieves customer contact number', function () {
    $user = User::factory()->create();

    expect($user->phone_number)->not->toBeNull();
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
        'created_at' => now()->subMinutes(30),
    ]);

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

    $canConfirmSettlement = ($booking->status === 'dp_lunas');

    expect($canConfirmSettlement)->toBeTrue();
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

    $totalRevenue = Booking::whereIn('status', ['lunas', 'dp_lunas'])->sum('paid_amount');

    expect($totalRevenue)->toBe(48000);
});
