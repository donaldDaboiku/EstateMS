<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Estate;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\PropertyUnit;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrganizationContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaseRenewalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PlanSeeder::class);
    }

    public function test_lease_renewal_preview_returns_quote(): void
    {
        [$user, $lease] = $this->createLeaseContext([
            'lease_start_date' => now()->subYears(5)->subDay()->toDateString(),
            'agreed_rent' => 100000,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/leases/{$lease->id}/renew-test");

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('lease_id', $lease->id)
            ->assertJsonPath('renewal.is_due', true)
            ->assertJsonPath('renewal.old_rent', 100000)
            ->assertJsonPath('renewal.new_rent', 110000)
            ->assertJsonPath('renewal.increment_percentage', 10);
    }

    public function test_lease_renewal_returns_new_rent_when_due(): void
    {
        [$user, $lease] = $this->createLeaseContext([
            'lease_start_date' => now()->subYears(6)->toDateString(),
            'agreed_rent' => 250000,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/leases/{$lease->id}/renew");

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('lease_id', $lease->id)
            ->assertJsonPath('old_rent', 250000)
            ->assertJsonPath('new_rent', 275000);
    }

    public function test_lease_renewal_returns_validation_error_when_not_due(): void
    {
        [$user, $lease] = $this->createLeaseContext([
            'lease_start_date' => now()->subYears(2)->toDateString(),
            'agreed_rent' => 250000,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/leases/{$lease->id}/renew");

        $response
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Rent increment not due yet');
    }

    private function createLeaseContext(array $overrides = []): array
    {
        $organization = Organization::create([
            'name' => 'Test Org',
            'slug' => 'test-org',
        ]);

        app(OrganizationContext::class)->set($organization);

        $user = User::factory()->create([
            'current_organization_id' => $organization->id,
        ]);

        $organization->users()->attach($user->id, ['role' => 'owner']);

        $estate = Estate::create([
            'organization_id' => $organization->id,
            'name' => 'Test Estate',
            'location' => 'Lagos',
        ]);

        $block = Block::create([
            'organization_id' => $organization->id,
            'estate_id' => $estate->id,
            'name' => 'Block A',
        ]);

        $unit = PropertyUnit::create([
            'organization_id' => $organization->id,
            'estate_id' => $estate->id,
            'block_id' => $block->id,
            'unit_code' => 'A1',
            'unit_type' => 'flat',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'base_rent' => 250000,
        ]);

        $tenant = Tenant::create([
            'organization_id' => $organization->id,
            'first_name' => 'Ada',
            'last_name' => 'Okafor',
            'phone' => '08000000000',
            'email' => 'ada@example.com',
        ]);

        $lease = Lease::create(array_merge([
            'organization_id' => $organization->id,
            'tenant_id' => $tenant->id,
            'property_unit_id' => $unit->id,
            'lease_start_date' => now()->subYears(5)->toDateString(),
            'lease_end_date' => now()->addYear()->toDateString(),
            'agreed_rent' => 250000,
            'rent_cycle' => 'yearly',
            'security_deposit' => 0,
            'service_charge' => 0,
            'status' => 'active',
        ], $overrides));

        return [$user, $lease];
    }
}
