<?php

namespace Tests\Feature;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Models\User;
use App\Services\Kpi\TrendChartBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpToday();
    }

    public function test_dashboard_shows_window_kpis_and_the_chart_with_its_limit(): void
    {
        $campaign = $this->campaign(['name' => 'Spring Sale']);
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Yesterday);
        foreach (range(1, 5) as $ago) {
            $this->metric($campaign, $ago, ['spend' => 100 + $ago * 10, 'leads' => 10]);
        }

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('campaigns.show', $campaign))
            ->assertOk()
            ->assertSee('Spring Sale')
            ->assertSee('<svg class="chart"', false)
            ->assertSee('limit 12.00 USD')
            ->assertSee('11.00')   // yesterday CPL: 110 / 10
            ->assertSee('Rolling 3 days');
    }

    public function test_chart_series_uses_the_same_window_maths_as_the_evaluator(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Rolling3);
        $this->metric($campaign, 3, ['spend' => 100, 'leads' => 10]);
        $this->metric($campaign, 2, ['spend' => 100, 'leads' => 5]);
        $this->metric($campaign, 1, ['spend' => 100, 'leads' => 5]);

        $chart = app(TrendChartBuilder::class)->build($rule->load('campaign'), $this->today, 5);

        // Window ending Dec 9 covers Dec 7, 8, 9: 300 spend, 20 leads.
        $last = collect($chart['points'])->last();
        $this->assertSame('2026-12-09', $last['date']);
        $this->assertSame(15.0, $last['value']);
        $this->assertTrue($last['breached']);
        // Window ending Dec 7 only has Dec 7: 100 / 10.
        $first = collect($chart['points'])->firstWhere('date', '2026-12-07');
        $this->assertSame(10.0, $first['value']);
        $this->assertFalse($first['breached']);
    }

    public function test_days_without_data_leave_gaps_instead_of_zeros(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Yesterday);
        $this->metric($campaign, 5);
        $this->metric($campaign, 1);

        $chart = app(TrendChartBuilder::class)->build($rule->load('campaign'), $this->today, 7);

        $this->assertCount(2, $chart['points']);
        $this->assertSame(2, substr_count($chart['path'], 'M'));
    }

    public function test_chart_geometry_keeps_points_and_limit_inside_the_plot(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Yesterday);
        foreach ([1, 2, 3] as $ago) {
            $this->metric($campaign, $ago, ['spend' => 100 * $ago, 'leads' => 5]);
        }

        $chart = app(TrendChartBuilder::class)->build($rule->load('campaign'), $this->today, 10);

        foreach ($chart['points'] as $point) {
            $this->assertGreaterThanOrEqual($chart['plot']['top'], $point['y']);
            $this->assertLessThanOrEqual($chart['plot']['bottom'], $point['y']);
        }
        $this->assertGreaterThan($chart['plot']['top'], $chart['threshold_y']);
        $this->assertLessThan($chart['plot']['bottom'], $chart['threshold_y']);
    }

    public function test_a_campaign_with_no_data_shows_empty_states_not_errors(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('campaigns.show', $campaign))
            ->assertOk()
            ->assertSee('No data for this window')
            ->assertSee('No data in the last 30 days')
            ->assertSee('Not evaluated yet')
            ->assertSee('none yet');
    }

    public function test_a_campaign_without_rules_prompts_for_one(): void
    {
        $campaign = $this->campaign();

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('campaigns.show', $campaign))
            ->assertOk()->assertSee('No rules yet');
    }

    public function test_selecting_a_rule_tab_changes_the_chart_and_ignores_foreign_rule_ids(): void
    {
        $campaign = $this->campaign();
        $cpl = $this->rule($campaign, KpiMetric::Cpl, 12);
        $roas = $this->rule($campaign, KpiMetric::Roas, 2);
        $other = $this->rule($this->campaign(), KpiMetric::Ctr, 1);
        $this->metric($campaign, 1);
        $user = User::factory()->viewer()->create();

        $this->actingAs($user)->get(route('campaigns.show', [$campaign, 'rule' => $roas->id]))
            ->assertSee('ROAS trend against its limit of 2.00x');
        $this->actingAs($user)->get(route('campaigns.show', [$campaign, 'rule' => $other->id]))
            ->assertSee('CPL trend against its limit of 12.00 USD');
    }

    public function test_breached_rules_are_flagged_on_the_dashboard_and_the_list(): void
    {
        $campaign = $this->campaign(['name' => 'Alarm Campaign']);
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->artisan('kpi:evaluate', ['--no-notify' => true])->assertSuccessful();
        $user = User::factory()->viewer()->create();

        $this->actingAs($user)->get(route('campaigns.show', $campaign))->assertSee('Breached since Dec 10');
        $this->actingAs($user)->get(route('campaigns.index'))->assertSee('1 in breach');
    }

    public function test_evaluate_now_runs_the_rules_for_that_campaign(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);

        $this->actingAs(User::factory()->viewer()->create())
            ->post(route('campaigns.evaluate', $campaign))->assertForbidden();
        $this->assertSame(0, $campaign->alerts()->count());

        $this->actingAs(User::factory()->analyst()->create())
            ->post(route('campaigns.evaluate', $campaign))
            ->assertRedirect(route('campaigns.show', $campaign))
            ->assertSessionHas('status', fn ($s) => str_contains($s, '1 new alert'));
        $this->assertSame(1, $campaign->alerts()->count());
    }
}
