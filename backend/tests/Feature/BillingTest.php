<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use App\Services\OrganizationContext;
use App\Services\PaystackService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        config(['paystack.mock_mode' => true]);

        $this->seed(PlanSeeder::class);

        $this->organization = Organization::create(['name' => 'Billing Org', 'slug' => 'billing-org']);
        app(OrganizationContext::class)->set($this->organization);

        $this->user = User::factory()->create([
            'email' => 'billing@example.com',
            'current_organization_id' => $this->organization->id,
        ]);
        $this->organization->users()->attach($this->user->id, ['role' => 'owner']);
    }

    public function test_can_list_plans(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/billing/plans');

        $response->assertOk()->assertJsonPath('mock_mode', true);
        $this->assertGreaterThanOrEqual(3, count($response->json('data')));
    }

    public function test_mock_checkout_and_verify_upgrades_subscription(): void
    {
        $growthPlan = Plan::query()->where('slug', 'growth')->first();

        $checkout = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/billing/checkout', [
            'plan_id' => $growthPlan->id,
            'billing_cycle' => 'monthly',
        ]);

        $checkout->assertOk()->assertJsonPath('mock', true);
        $reference = $checkout->json('reference');

        $verify = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/billing/verify', [
            'reference' => $reference,
        ]);

        $verify
            ->assertOk()
            ->assertJsonPath('subscription.plan.slug', 'growth')
            ->assertJsonPath('subscription.status', 'active');

        $this->assertDatabaseHas('subscriptions', [
            'organization_id' => $this->organization->id,
            'plan_id' => $growthPlan->id,
            'status' => 'active',
        ]);
    }

    public function test_paystack_email_resolver_rejects_test_domain(): void
    {
        $paystack = app(PaystackService::class);

        $this->user->update(['email' => 'demo@estatems.test']);
        $this->organization->update(['email' => 'demo@estatems.test']);

        $email = $paystack->resolveBillingEmail($this->user->fresh(), $this->organization->fresh());

        $this->assertSame('billing.'.$this->organization->id.'@estatems.com', $email);
        $this->assertTrue($paystack->isPaystackAcceptableEmail($email));
    }
}
