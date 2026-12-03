<?php

namespace Tests\Feature;

use App\Enums\KpiMetric;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function campaignPayload(array $override = []): array
    {
        return $override + [
            'name' => 'Black Friday', 'code' => 'bf-2026', 'platform' => 'Meta Ads',
            'daily_budget' => 250, 'status' => 'active', 'notify_email' => 'team@example.test',
        ];
    }

    public function test_guests_are_sent_to_login_everywhere(): void
    {
        $campaign = $this->campaign();

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('campaigns.index'))->assertRedirect(route('login'));
        $this->get(route('campaigns.show', $campaign))->assertRedirect(route('login'));
        $this->post(route('campaigns.store'), $this->campaignPayload())->assertRedirect(route('login'));
    }

    public function test_login_logout_and_wrong_password(): void
    {
        $user = User::factory()->create(['email' => 'a@kpi.test']);

        $this->post('/login', ['email' => 'a@kpi.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'a@kpi.test', 'password' => 'password'])->assertRedirect(route('campaigns.index'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        User::factory()->create(['email' => 'a@kpi.test']);

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'a@kpi.test', 'password' => 'wrong']);
        }

        // Even the correct password is refused while locked out.
        $this->followingRedirects()->from('/login')->post('/login', ['email' => 'a@kpi.test', 'password' => 'password'])
            ->assertSee('Too many attempts');
        $this->assertGuest();
        $this->postJson('/login', ['email' => 'a@kpi.test', 'password' => 'password'])->assertStatus(429);
    }

    public function test_only_admins_manage_campaigns(): void
    {
        $campaign = $this->campaign();

        foreach ([User::factory()->analyst()->create(), User::factory()->viewer()->create()] as $user) {
            $this->actingAs($user)->get(route('campaigns.create'))->assertForbidden();
            $this->actingAs($user)->post(route('campaigns.store'), $this->campaignPayload())->assertForbidden();
            $this->actingAs($user)->get(route('campaigns.edit', $campaign))->assertForbidden();
            $this->actingAs($user)->put(route('campaigns.update', $campaign), $this->campaignPayload())->assertForbidden();
            $this->actingAs($user)->delete(route('campaigns.destroy', $campaign))->assertForbidden();
        }

        $this->assertSame(1, Campaign::count());
    }

    public function test_admin_creates_updates_and_deletes_a_campaign(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('campaigns.store'), $this->campaignPayload())->assertRedirect();
        $campaign = Campaign::sole();
        $this->assertSame(250.0, $campaign->daily_budget);

        $this->actingAs($admin)->put(route('campaigns.update', $campaign), $this->campaignPayload(['status' => 'paused', 'daily_budget' => 300]))->assertRedirect();
        $this->assertSame('paused', $campaign->fresh()->status);

        $this->actingAs($admin)->delete(route('campaigns.destroy', $campaign))->assertRedirect(route('campaigns.index'));
        $this->assertSame(0, Campaign::count());
    }

    public function test_deleting_a_campaign_removes_its_metrics_rules_and_alerts(): void
    {
        $this->setUpToday();
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->artisan('kpi:evaluate', ['--no-notify' => true]);
        $this->assertSame(1, $campaign->alerts()->count());

        $this->actingAs(User::factory()->admin()->create())->delete(route('campaigns.destroy', $campaign));

        $this->assertDatabaseCount('campaign_metrics', 0);
        $this->assertDatabaseCount('alert_rules', 0);
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_campaign_form_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = $this->campaign(['code' => 'taken']);

        $bad = [
            'name' => ['name' => ''],
            'code' => ['code' => 'has spaces!'],
            'duplicate code' => ['code' => 'taken'],
            'platform' => ['platform' => ''],
            'budget' => ['daily_budget' => -1],
            'status' => ['status' => 'archived'],
            'email' => ['notify_email' => 'not-an-email'],
        ];

        foreach ($bad as $field => $override) {
            $this->actingAs($admin)->post(route('campaigns.store'), $this->campaignPayload($override))
                ->assertSessionHasErrors(array_key_first($override));
        }

        // Keeping its own code on edit is allowed.
        $this->actingAs($admin)->put(route('campaigns.update', $existing), $this->campaignPayload(['code' => 'taken']))
            ->assertSessionHasNoErrors();
    }

    public function test_error_pages_are_themed(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get('/campaigns/9999')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Abdallah Elhasany | عبدالله الحسني');

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('campaigns.create'))
            ->assertForbidden()->assertSee('Not allowed');
    }

    public function test_layout_carries_the_wordmark_and_credit_and_no_cdn(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('campaigns.index'))
            ->assertSee('Abdallah Elhasany')
            ->assertSee('Abdallah Elhasany | عبدالله الحسني')
            ->assertSee('css/app.css')
            ->assertDontSee('cdn.tailwindcss.com');
    }

    public function test_nav_hides_import_from_viewers(): void
    {
        $this->actingAs(User::factory()->viewer()->create())->get(route('campaigns.index'))->assertDontSee('Import data');
        $this->actingAs(User::factory()->analyst()->create())->get(route('campaigns.index'))->assertSee('Import data');
    }
}
