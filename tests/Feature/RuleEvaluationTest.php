<?php

namespace Tests\Feature;

use App\Actions\EvaluateCampaigns;
use App\Enums\AlertType;
use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use App\Models\Alert;
use App\Models\Campaign;
use App\Notifications\AlertNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class RuleEvaluationTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpToday();
        Notification::fake();
    }

    private function run_for(int $daysFromToday = 0, ?Campaign $campaign = null)
    {
        return app(EvaluateCampaigns::class)->handle($this->today->addDays($daysFromToday), $campaign);
    }

    public function test_cpl_breach_fires_with_the_numbers_that_triggered_it(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]); // CPL 15 > 12

        $summary = $this->run_for();

        $this->assertSame(1, $summary->counts['breach']);
        $alert = Alert::sole();
        $this->assertSame(AlertType::Breach, $alert->type);
        $this->assertSame(15.0, $alert->value);
        $this->assertSame(12.0, $alert->threshold);
        $this->assertSame('2026-12-09', $alert->window_start->toDateString());
        $this->assertSame('2026-12-09', $alert->window_end->toDateString());
        $this->assertEquals(150, $alert->context['totals']['spend']);
        $this->assertSame(10, $alert->context['totals']['leads']);
        $this->assertStringContainsString('CPL is 15.00', $alert->message);
        $this->assertSame('2026-12-10', $rule->fresh()->breached_since->toDateString());
        $this->assertNotNull($alert->notified_at);
    }

    public function test_a_kpi_inside_its_limit_stays_silent(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 100, 'leads' => 10]); // CPL 10

        $summary = $this->run_for();

        $this->assertSame(1, $summary->counts['ok']);
        $this->assertSame(0, Alert::count());
        Notification::assertNothingSent();
    }

    public function test_exactly_on_the_limit_is_not_a_breach(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 10);
        $this->metric($campaign, 1, ['spend' => 100, 'leads' => 10]);

        $this->run_for();

        $this->assertSame(0, Alert::count());
    }

    public function test_cooldown_suppresses_a_repeat_while_still_breached(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12, extra: ['cooldown_days' => 3]);
        foreach ([1, 0, -1, -2, -3] as $daysAgo) {
            $this->metric($campaign, $daysAgo, ['spend' => 150, 'leads' => 10]);
        }

        $this->assertSame(1, $this->run_for(0)->counts['breach']);
        $this->assertSame(1, $this->run_for(1)->counts['suppressed']);
        $this->assertSame(1, $this->run_for(2)->counts['suppressed']);
        $this->assertSame(1, Alert::count());

        // Day three is the end of the cooldown: one reminder, then quiet again.
        $this->assertSame(1, $this->run_for(3)->counts['reminder']);
        $this->assertSame(1, $this->run_for(4)->counts['suppressed']);
        $this->assertSame([AlertType::Breach, AlertType::Reminder], Alert::orderBy('id')->get()->pluck('type')->all());
    }

    public function test_running_the_command_twice_on_the_same_day_does_not_double_alert(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);

        $this->artisan('kpi:evaluate')->assertSuccessful();
        $this->artisan('kpi:evaluate')->assertSuccessful();

        $this->assertSame(1, Alert::count());
        Notification::assertSentOnDemandTimes(AlertNotification::class, 1);
    }

    public function test_recovery_notice_goes_out_once_when_the_kpi_clears(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->run_for(0);

        $this->metric($campaign, 0, ['spend' => 100, 'leads' => 10]); // CPL 10, fixed
        $this->metric($campaign, -1, ['spend' => 100, 'leads' => 10]);
        $this->assertSame(1, $this->run_for(1)->counts['recovery']);
        $this->assertSame(1, $this->run_for(1)->counts['ok']);
        $this->assertSame(1, $this->run_for(2)->counts['ok']);

        $this->assertSame([AlertType::Breach, AlertType::Recovery], Alert::orderBy('id')->get()->pluck('type')->all());
        $this->assertNull($rule->fresh()->breached_since);
        Notification::assertSentOnDemandTimes(AlertNotification::class, 2);
    }

    public function test_a_new_breach_after_recovery_alerts_again(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->metric($campaign, 0, ['spend' => 100, 'leads' => 10]);
        $this->metric($campaign, -1, ['spend' => 200, 'leads' => 10]);

        $this->run_for(0);
        $this->run_for(1);
        $this->run_for(2);

        $this->assertSame(
            [AlertType::Breach, AlertType::Recovery, AlertType::Breach],
            Alert::orderBy('id')->get()->pluck('type')->all(),
        );
    }

    public function test_rolling_three_day_window_maths(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Rolling3);
        // Window is Dec 7, 8, 9. Dec 6 is outside it and must not count.
        $this->metric($campaign, 4, ['spend' => 9999, 'leads' => 1]);
        $this->metric($campaign, 3, ['spend' => 100, 'leads' => 10]);
        $this->metric($campaign, 2, ['spend' => 100, 'leads' => 5]);
        $this->metric($campaign, 1, ['spend' => 100, 'leads' => 5]);

        $this->run_for();

        $alert = Alert::sole();
        $this->assertSame(15.0, $alert->value); // 300 / 20
        $this->assertSame('2026-12-07', $alert->window_start->toDateString());
        $this->assertSame('2026-12-09', $alert->window_end->toDateString());
    }

    public function test_yesterday_and_rolling_rules_are_judged_on_their_own_windows(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Yesterday);
        $this->rule($campaign, KpiMetric::Cpl, 12, RuleWindow::Rolling3);
        $this->metric($campaign, 3, ['spend' => 50, 'leads' => 10]);
        $this->metric($campaign, 2, ['spend' => 50, 'leads' => 10]);
        $this->metric($campaign, 1, ['spend' => 200, 'leads' => 10]); // yesterday 20, rolling 300/30 = 10

        $this->run_for();

        $alert = Alert::sole();
        $this->assertSame(RuleWindow::Yesterday, $alert->window);
    }

    public function test_zero_lead_day_fires_as_critical(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::ZeroLeads, 1);
        $this->metric($campaign, 1, ['spend' => 80, 'leads' => 0]);

        $this->run_for();

        $alert = Alert::sole();
        $this->assertSame(Severity::Critical, $alert->severity);
        $this->assertSame(0.0, $alert->value);
        $this->assertStringContainsString('No leads', $alert->message);
    }

    public function test_zero_leads_with_no_spend_is_not_an_alert(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::ZeroLeads, 1);
        $this->metric($campaign, 1, ['spend' => 0, 'leads' => 0, 'impressions' => 0, 'clicks' => 0]);

        $summary = $this->run_for();

        $this->assertSame(1, $summary->counts['not_evaluable']);
        $this->assertSame(0, Alert::count());
    }

    public function test_a_campaign_with_no_data_stays_silent_and_keeps_its_state(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12);

        $this->assertSame(1, $this->run_for()->counts['no_data']);
        $this->assertSame(0, Alert::count());
        $this->assertNull($rule->fresh()->last_evaluated_on);

        // A breached rule whose data stops arriving is not reported as recovered.
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->run_for();
        $this->assertSame(1, $this->run_for(5)->counts['no_data']);
        $this->assertSame(1, Alert::count());
        $this->assertTrue($rule->fresh()->isBreached());
    }

    public function test_cpl_with_zero_leads_is_not_computable_and_does_not_recover(): void
    {
        $campaign = $this->campaign();
        $rule = $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        $this->run_for(0);
        $this->metric($campaign, 0, ['spend' => 100, 'leads' => 0]);

        $this->assertSame(1, $this->run_for(1)->counts['not_evaluable']);
        $this->assertTrue($rule->fresh()->isBreached());
        $this->assertSame(1, Alert::count());
    }

    public function test_ctr_roas_and_pacing_rules(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Ctr, 2);            // 150/10000 = 1.5% < 2
        $this->rule($campaign, KpiMetric::Roas, 2);           // 100/40 = 2.5, fine
        $this->rule($campaign, KpiMetric::PacingBehind, 70);  // 40% of plan < 70
        $this->metric($campaign, 1, ['spend' => 40, 'clicks' => 150, 'revenue' => 100]);

        $summary = $this->run_for();

        $this->assertSame(2, $summary->counts['breach']);
        $this->assertSame(1, $summary->counts['ok']);
        $this->assertEqualsCanonicalizing(
            [KpiMetric::Ctr, KpiMetric::PacingBehind],
            Alert::all()->pluck('metric')->all(),
        );
    }

    public function test_pacing_ahead_and_behind_fire_on_opposite_sides(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::PacingAhead, 120);
        $this->rule($campaign, KpiMetric::PacingBehind, 70);
        $this->metric($campaign, 1, ['spend' => 160]);

        $this->run_for();

        $alert = Alert::sole();
        $this->assertSame(KpiMetric::PacingAhead, $alert->metric);
        $this->assertSame(160.0, $alert->value);
    }

    public function test_rolling_pacing_compares_against_three_days_of_plan(): void
    {
        $campaign = $this->campaign(['daily_budget' => 100]);
        $this->rule($campaign, KpiMetric::PacingBehind, 70, RuleWindow::Rolling3);
        $this->metric($campaign, 3, ['spend' => 100]);
        // Two days are missing entirely: 100 of 300 planned.

        $this->run_for();

        $this->assertEqualsWithDelta(33.3333, Alert::sole()->value, 0.001);
    }

    public function test_severity_rises_to_critical_when_far_past_the_limit(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 10);
        $this->metric($campaign, 1, ['spend' => 160, 'leads' => 10]); // 16 vs 10 = 60% over

        $this->run_for();

        $this->assertSame(Severity::Critical, Alert::sole()->severity);
    }

    public function test_severity_stays_at_the_rule_level_for_a_small_breach(): void
    {
        $campaign = $this->campaign();
        $this->rule($campaign, KpiMetric::Cpl, 10);
        $this->metric($campaign, 1, ['spend' => 110, 'leads' => 10]);

        $this->run_for();

        $this->assertSame(Severity::Warning, Alert::sole()->severity);
    }

    public function test_disabled_rules_and_paused_campaigns_are_skipped(): void
    {
        $active = $this->campaign();
        $this->rule($active, KpiMetric::Cpl, 12, extra: ['enabled' => false]);
        $this->metric($active, 1, ['spend' => 150, 'leads' => 10]);

        $paused = $this->campaign(['status' => 'paused']);
        $this->rule($paused, KpiMetric::Cpl, 12);
        $this->metric($paused, 1, ['spend' => 150, 'leads' => 10]);

        $summary = $this->run_for();

        $this->assertSame(0, $summary->rules);
        $this->assertSame(0, Alert::count());
    }

    public function test_notification_goes_to_the_campaign_email_or_the_default_recipients(): void
    {
        config(['kpi.default_recipients' => ['team@example.test']]);
        $own = $this->campaign(['notify_email' => 'owner@example.test']);
        $fallback = $this->campaign(['notify_email' => null]);
        foreach ([$own, $fallback] as $campaign) {
            $this->rule($campaign, KpiMetric::Cpl, 12);
            $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);
        }

        $this->run_for();

        Notification::assertSentOnDemand(AlertNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === ['owner@example.test']);
        Notification::assertSentOnDemand(AlertNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === ['team@example.test']);
    }

    public function test_no_recipients_still_records_the_alert(): void
    {
        config(['kpi.default_recipients' => []]);
        $campaign = $this->campaign(['notify_email' => null]);
        $this->rule($campaign, KpiMetric::Cpl, 12);
        $this->metric($campaign, 1, ['spend' => 150, 'leads' => 10]);

        $this->run_for();

        $this->assertNull(Alert::sole()->notified_at);
        Notification::assertNothingSent();
    }

    public function test_the_command_validates_its_options(): void
    {
        $this->artisan('kpi:evaluate', ['--date' => 'not-a-date'])->assertExitCode(2);
        $this->artisan('kpi:evaluate', ['--campaign' => 'missing'])->assertFailed();
    }

    public function test_the_command_can_target_one_campaign_and_a_date(): void
    {
        $one = $this->campaign(['code' => 'one']);
        $two = $this->campaign(['code' => 'two']);
        foreach ([$one, $two] as $c) {
            $this->rule($c, KpiMetric::Cpl, 12);
            $this->metric($c, 1, ['spend' => 150, 'leads' => 10]);
        }

        $this->artisan('kpi:evaluate', ['--campaign' => 'one', '--date' => '2026-12-10', '--no-notify' => true])->assertSuccessful();

        $this->assertSame([$one->id], Alert::pluck('campaign_id')->all());
        Notification::assertNothingSent();
    }
}
