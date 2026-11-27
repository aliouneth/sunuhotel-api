<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use App\Support\Tenancy\HotelContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoomDefaultsTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwner(): array
    {
        $hotel = Hotel::factory()->create();
        $user = User::factory()->create(['hotel_id' => $hotel->id]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($hotel->id);
        $user->syncRoles([Role::query()->where('name', 'owner')->first()]);

        $type = RoomType::factory()->create([
            'hotel_id' => $hotel->id,
            'base_capacity' => 4,
            'max_capacity' => 6,
            'base_rate_cents' => 1250000,
        ]);

        HotelContext::clear();

        return [$user, $type];
    }

    public function test_room_inherits_capacity_and_tariff_from_room_type(): void
    {
        [$user, $type] = $this->makeOwner();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', [
                'room_number' => '101',
                'room_type_id' => $type->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.capacity', 4)
            ->assertJsonPath('data.daily_rate_cents', 1250000);
    }

    public function test_explicit_room_values_still_override_type_defaults(): void
    {
        [$user, $type] = $this->makeOwner();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', [
                'room_number' => '102',
                'room_type_id' => $type->id,
                'capacity' => 5,
                'daily_rate_cents' => 990000,
            ])
            ->assertCreated()
            ->assertJsonPath('data.capacity', 5)
            ->assertJsonPath('data.daily_rate_cents', 990000);
    }
}
