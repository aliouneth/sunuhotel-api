<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\Guest;
use App\Models\Hotel;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Support\Tenancy\HotelContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GuestHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function owner(Hotel $hotel): User
    {
        Role::seedPolicies();

        $user = User::factory()->create(['hotel_id' => $hotel->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($hotel->id);
        $user->syncRoles([Role::query()->where('name', 'owner')->first()]);
        HotelContext::clear();

        return $user;
    }

    public function test_history_lists_only_the_guests_bookings_newest_first(): void
    {
        $hotel = Hotel::factory()->create();
        $owner = $this->owner($hotel);
        $guest = Guest::factory()->create(['hotel_id' => $hotel->id]);
        $otherGuest = Guest::factory()->create(['hotel_id' => $hotel->id]);
        $type = RoomType::factory()->create(['hotel_id' => $hotel->id]);
        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
            'room_type_id' => $type->id,
            'room_number' => '101',
        ]);

        $older = Booking::factory()->create([
            'hotel_id' => $hotel->id,
            'guest_id' => $guest->id,
            'booking_number' => 'OLD-1',
            'check_in' => now()->subMonths(3),
            'check_out' => now()->subMonths(3)->addDays(2),
            'total_cents' => 50000,
        ]);

        $newer = Booking::factory()->create([
            'hotel_id' => $hotel->id,
            'guest_id' => $guest->id,
            'booking_number' => 'NEW-1',
            'check_in' => now()->subMonth(),
            'check_out' => now()->subMonth()->addDays(1),
            'total_cents' => 75000,
        ]);

        BookingRoom::create([
            'hotel_id' => $hotel->id,
            'booking_id' => $newer->id,
            'room_id' => $room->id,
            'check_in' => $newer->check_in,
            'check_out' => $newer->check_out,
            'nights' => 1,
            'nightly_rate_cents' => 75000,
            'line_total_cents' => 75000,
        ]);

        Booking::factory()->create([
            'hotel_id' => $hotel->id,
            'guest_id' => $otherGuest->id,
            'booking_number' => 'OTHER-1',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/v1/guests/{$guest->id}/history")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.booking_number', 'NEW-1')
            ->assertJsonPath('data.0.rooms', '101')
            ->assertJsonPath('data.0.total_cents', 75000)
            ->assertJsonPath('data.1.booking_number', 'OLD-1');
    }

    public function test_history_cannot_read_a_foreign_hotels_guest(): void
    {
        $hotel = Hotel::factory()->create();
        $owner = $this->owner($hotel);
        $foreignGuest = Guest::factory()->create(['hotel_id' => Hotel::factory()->create()->id]);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/v1/guests/{$foreignGuest->id}/history")
            ->assertNotFound();
    }
}
