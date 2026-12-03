<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use App\Models\Alert;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class AlertHistoryTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpToday();
    }

    private function alert(Campaign $campaign, array $override = []): Alert
    {
        return Alert::create($override + [
            'campaign_id' => $campaign->id, 'type' => AlertType::Breach, 'severity' => Severity::Warning,
            'metric' => KpiMetric::Cpl, 'window' => RuleWindow::Yesterday, 'value' => 15, 'threshold' => 12,
            'window_start' => '2026-12-08', 'window_end' => '2026-12-08', 'fired_on' => '2026-12-09',
            'message' => 'Message '.uniqid(), 'context' => [],
        ]);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get(route('alerts.index'))->assertRedirect(route('login'));
    }

    public function test_lists_newest_first(): void
    {
        $campaign = $this->campaign();
        $old = $this->alert($campaign, ['fired_on' => '2026-12-01', 'message' => 'Older one']);
        $new = $this->alert($campaign, ['fired_on' => '2026-12-09', 'message' => 'Newer one']);

        $this->actingAs(User::factory()->viewer()->create())->get(route('alerts.index'))
            ->assertOk()->assertSeeInOrder(['Newer one', 'Older one']);
    }

    public function test_filters(): void
    {
        $a = $this->campaign(['name' => 'Alpha']);
        $b = $this->campaign(['name' => 'Bravo']);
        $this->alert($a, ['message' => 'alpha-cpl']);
        $this->alert($b, ['message' => 'bravo-ctr', 'metric' => KpiMetric::Ctr]);
        $this->alert($b, ['message' => 'bravo-recovery', 'type' => AlertType::Recovery]);
        $this->alert($a, ['message' => 'alpha-critical', 'severity' => Severity::Critical, 'fired_on' => '2026-11-20']);
        $user = User::factory()->viewer()->create();

        $this->actingAs($user)->get(route('alerts.index', ['campaign_id' => $b->id]))
            ->assertSee('bravo-ctr')->assertSee('bravo-recovery')->assertDontSee('alpha-cpl');

        $this->actingAs($user)->get(route('alerts.index', ['metric' => 'ctr']))
            ->assertSee('bravo-ctr')->assertDontSee('alpha-cpl')->assertDontSee('bravo-recovery');

        $this->actingAs($user)->get(route('alerts.index', ['type' => 'recovery']))
            ->assertSee('bravo-recovery')->assertDontSee('bravo-ctr');

        $this->actingAs($user)->get(route('alerts.index', ['severity' => 'critical']))
            ->assertSee('alpha-critical')->assertDontSee('alpha-cpl');

        $this->actingAs($user)->get(route('alerts.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertSee('alpha-cpl')->assertDontSee('alpha-critical');

        $this->actingAs($user)->get(route('alerts.index', ['campaign_id' => $a->id, 'severity' => 'warning']))
            ->assertSee('alpha-cpl')->assertDontSee('alpha-critical')->assertDontSee('bravo-ctr');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $user = User::factory()->viewer()->create();

        $this->actingAs($user)->get(route('alerts.index', ['type' => 'nonsense']))->assertSessionHasErrors('type');
        $this->actingAs($user)->get(route('alerts.index', ['campaign_id' => 999]))->assertSessionHasErrors('campaign_id');
        $this->actingAs($user)->get(route('alerts.index', ['from' => '2026-12-10', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
    }

    public function test_paginates_and_keeps_filters_in_the_links(): void
    {
        $campaign = $this->campaign();
        foreach (range(1, 25) as $i) {
            $this->alert($campaign, ['message' => "row-{$i}"]);
        }

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('alerts.index', ['campaign_id' => $campaign->id]))
            ->assertOk()->assertSee('Page 1 of 2')->assertSee('campaign_id='.$campaign->id.'&amp;page=2', false);
    }

    public function test_shows_the_numbers_behind_an_alert(): void
    {
        $campaign = $this->campaign();
        $this->alert($campaign, ['context' => ['totals' => ['spend' => 150, 'clicks' => 200, 'leads' => 10, 'revenue' => 300]]]);

        $this->actingAs(User::factory()->viewer()->create())->get(route('alerts.index'))
            ->assertSee('15.00 USD')->assertSee('12.00 USD')->assertSee('Spend 150.00, clicks 200, leads 10, revenue 300.00');
    }

    public function test_empty_state(): void
    {
        $this->actingAs(User::factory()->viewer()->create())->get(route('alerts.index'))->assertSee('No alerts match');
    }
}
