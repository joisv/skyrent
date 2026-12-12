<?php

use App\Livewire\RolesPermissions;
use App\Models\Booking;
use App\Models\Iphones;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RolesSeeder::class]);
});

test('staff cannot manage roles and permissions', function () {
    $staff = User::factory()->create();
    $staff->assignRole('staff');
    $this->actingAs($staff);

    $this->get('/admin/roles-permissions')->assertForbidden();

    $this->expectException(Symfony\Component\HttpKernel\Exception\HttpException::class);
    (new RolesPermissions())->boot();
});

test('super admin can still open the roles screen and see the fleet', function () {
    $admin = User::factory()->create(['email' => 'owner@example.com']);
    $admin->assignRole('super-admin');
    Iphones::factory()->create();

    $this->actingAs($admin);
    $this->get('/admin/roles-permissions')->assertOk();

    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/iphones')->assertOk()->assertJsonPath('total', 1);
});

test('deleting a booking releases its unit', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');
    Sanctum::actingAs($admin);

    $iphone = Iphones::factory()->create(['status' => 'rented']);
    $booking = Booking::create([
        'booking_code' => 'SKYDEL0001',
        'iphone_id' => $iphone->id,
        'customer_name' => 'Delete Test',
        'customer_phone' => '081234567890',
        'duration' => 24,
        'price' => 100000,
        'status' => 'rented',
        'created' => now(),
    ]);

    $this->deleteJson("/api/v1/bookings/{$booking->booking_code}")->assertOk();

    expect(Booking::find($booking->id))->toBeNull()
        ->and($iphone->fresh()->status)->toBe('ready');
});
