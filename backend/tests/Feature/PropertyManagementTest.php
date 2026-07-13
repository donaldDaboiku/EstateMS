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
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Organization $organization;

    private Estate $estate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);

        $this->organization = Organization::create(['name' => 'Test Org', 'slug' => 'test-org']);
        app(OrganizationContext::class)->set($this->organization);

        $this->user = User::factory()->create(['current_organization_id' => $this->organization->id]);
        $this->organization->users()->attach($this->user->id, ['role' => 'owner']);

        $this->estate = Estate::create([
            'organization_id' => $this->organization->id,
            'name' => 'Sunrise Estate',
            'location' => 'Lagos',
        ]);
    }

    public function test_full_lease_lifecycle_creates_invoice_and_payment(): void
    {
        $block = Block::create([
            'organization_id' => $this->organization->id,
            'estate_id' => $this->estate->id,
            'name' => 'Block A',
        ]);

        $unit = PropertyUnit::create([
            'organization_id' => $this->organization->id,
            'estate_id' => $this->estate->id,
            'block_id' => $block->id,
            'unit_code' => 'A1',
            'unit_type' => 'flat',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'base_rent' => 500000,
            'status' => 'available',
        ]);

        $tenant = Tenant::create([
            'organization_id' => $this->organization->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '08012345678',
        ]);

        $leaseResponse = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/leases', [
            'tenant_id' => $tenant->id,
            'property_unit_id' => $unit->id,
            'lease_start_date' => now()->toDateString(),
            'lease_end_date' => now()->addYear()->toDateString(),
            'agreed_rent' => 500000,
            'rent_cycle' => 'yearly',
            'security_deposit' => 100000,
            'service_charge' => 50000,
        ]);

        $leaseResponse->assertCreated();
        $leaseId = $leaseResponse->json('data.id');

        $this->assertDatabaseHas('property_units', ['id' => $unit->id, 'status' => 'occupied']);
        $this->assertDatabaseHas('invoices', ['lease_id' => $leaseId, 'status' => 'unpaid']);

        $invoiceId = $leaseResponse->json('data.id')
            ? \App\Models\Invoice::where('lease_id', $leaseId)->value('id')
            : null;

        $this->assertNotNull($invoiceId);

        $paymentResponse = $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/invoices/{$invoiceId}/payments", [
            'amount_paid' => 550000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'online',
        ]);

        $paymentResponse->assertCreated();
        $this->assertDatabaseHas('invoices', ['id' => $invoiceId, 'status' => 'paid']);
    }

    public function test_can_create_block_and_unit_under_estate(): void
    {
        $blockResponse = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/estates/{$this->estate->id}/blocks", ['name' => 'Tower B']);

        $blockResponse->assertCreated();
        $blockId = $blockResponse->json('data.id');

        $unitResponse = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/estates/{$this->estate->id}/units", [
                'block_id' => $blockId,
                'unit_code' => 'B2',
                'unit_type' => 'flat',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'base_rent' => 750000,
            ]);

        $unitResponse->assertCreated()->assertJsonPath('data.unit_code', 'B2');
    }
}
