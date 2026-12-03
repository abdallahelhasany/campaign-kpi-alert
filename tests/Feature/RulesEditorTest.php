<?php

namespace Tests\Feature;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Models\AlertRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class RulesEditorTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpToday();
    }

    private function payload(array $override = []): array
    {
        return $override + [
            'metric' => 'cpl', 'window' => 'rolling_3d', 'threshold' => 12.5,
            'severity' => 'warning', 'cooldown_days' => 3, 'enabled' => '1',
        ];
    }

    public function test_analyst_creates_a_rule(): void
    {
        $campaign = $this->campaign();

        $this->actingAs(User::factory()->analyst()->create())
            ->post(route('campaigns.rules.store', $campaign), $this->payload())
            ->assertRedirect(route('campaigns.rules.index', $campaign));

        $rule = $campaign->rules()->sole();
        $this->assertSame(KpiMetric::Cpl, $rule->metric);
        $this->assertSame(RuleWindow::Rolling3, $rule->window);
        $this->assertSame(12.5, $rule->threshold);
        $this->assertTrue($rule->enabled);
    }

    public function test_validation(): void
    {
        $campaign = $this->campaign();
        $user = User::factory()->admin()->create();

        $bad = [
            'bad metric' => [['metric' => 'revenue'], 'metric'],
            'bad window' => [['window' => 'weekly'], 'window'],
            'missing threshold' => [['threshold' => ''], 'threshold'],
            'zero threshold' => [['threshold' => 0], 'threshold'],
            'negative threshold' => [['threshold' => -3], 'threshold'],
            'text threshold' => [['threshold' => 'high'], 'threshold'],
            'ctr above 100' => [['metric' => 'ctr', 'threshold' => 140], 'threshold'],
            'bad severity' => [['severity' => 'fatal'], 'severity'],
            'cooldown zero' => [['cooldown_days' => 0], 'cooldown_days'],
            'cooldown too long' => [['cooldown_days' => 31], 'cooldown_days'],
        ];

        foreach ($bad as $name => [$override, $field]) {
            $response = $this->actingAs($user)->post(route('campaigns.rules.store', $campaign), $this->payload($override));
            $this->assertTrue($response->isRedirect(), $name.': '.$response->getStatusCode());
            $response->assertSessionHasErrors($field);
        }

        $this->assertSame(0, $campaign->rules()->count());
    }

    public function test_zero_lead_rules_need_no_threshold_and_store_a_limit_of_one(): void
    {
        $campaign = $this->campaign();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('campaigns.rules.store', $campaign), $this->payload(['metric' => 'zero_leads', 'window' => 'yesterday', 'threshold' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1.0, $campaign->rules()->sole()->threshold);
    }

    public function test_a_second_rule_for_the_same_kpi_and_window_is_refused(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 10, RuleWindow::Rolling3);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('campaigns.rules.store', $campaign), $this->payload())
            ->assertSessionHasErrors('window');

        // The same KPI on another window is fine.
        $this->post(route('campaigns.rules.store', $campaign), $this->payload(['window' => 'yesterday']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $campaign->rules()->count());
    }

    public function test_updating_a_rule_keeps_its_own_slot_free(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 10, RuleWindow::Rolling3);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('campaigns.rules.update', [$campaign, $rule]), $this->payload(['threshold' => 20, 'enabled' => null]))
            ->assertSessionHasNoErrors();

        $rule->refresh();
        $this->assertSame(20.0, $rule->threshold);
        $this->assertFalse($rule->enabled);
    }

    public function test_deleting_a_rule_keeps_its_alert_history(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->artisan('kpi:evaluate', ['--no-notify' => true])->assertSuccessful();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('campaigns.rules.destroy', [$campaign, $rule]))
            ->assertRedirect();

        $this->assertSame(0, AlertRule::count());
        $this->assertSame(1, $campaign->alerts()->count());
        $this->assertNull($campaign->alerts()->first()->alert_rule_id);
    }

    public function test_a_rule_cannot_be_reached_through_another_campaign(): void
    {
        $mine = $this->campaign();
        $other = $this->campaign();
        $rule = $this->rule($other, KpiMetric::Cpl, 12);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('campaigns.rules.edit', [$mine, $rule]))->assertNotFound();
        $this->actingAs($admin)->put(route('campaigns.rules.update', [$mine, $rule]), $this->payload())->assertNotFound();
        $this->actingAs($admin)->delete(route('campaigns.rules.destroy', [$mine, $rule]))->assertNotFound();
    }

    public function test_viewers_can_read_but_not_change_rules(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12);
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)->get(route('campaigns.rules.index', $campaign))->assertOk()->assertSee('View only');
        $this->actingAs($viewer)->post(route('campaigns.rules.store', $campaign), $this->payload(['window' => 'yesterday']))->assertForbidden();
        $this->actingAs($viewer)->put(route('campaigns.rules.update', [$campaign, $rule]), $this->payload())->assertForbidden();
        $this->actingAs($viewer)->delete(route('campaigns.rules.destroy', [$campaign, $rule]))->assertForbidden();
        $this->actingAs($viewer)->get(route('campaigns.rules.edit', [$campaign, $rule]))->assertForbidden();
        $this->assertSame(1, $campaign->rules()->count());
    }

    public function test_the_editor_page_lists_rules_and_the_edit_form_is_prefilled(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Roas, 2.5, RuleWindow::Rolling3);

        $this->actingAs(User::factory()->analyst()->create())
            ->get(route('campaigns.rules.edit', [$campaign, $rule]))
            ->assertOk()->assertSee('Return on ad spend')->assertSee('value="2.5"', false)->assertSee('Edit rule');
    }
}
