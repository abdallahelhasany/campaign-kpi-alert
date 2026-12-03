<?php

namespace Database\Seeders;

use App\Actions\EvaluateCampaigns;
use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const HISTORY_DAYS = 45;

    public function run(EvaluateCampaigns $evaluate): void
    {
        User::factory()->admin()->create(['name' => 'Abdallah Elhasany', 'email' => 'admin@kpi.test']);
        User::factory()->analyst()->create(['name' => 'Nour Analyst', 'email' => 'analyst@kpi.test']);
        User::factory()->viewer()->create(['name' => 'Sara Viewer', 'email' => 'viewer@kpi.test']);

        $today = CarbonImmutable::today();

        // Each campaign tells a different story so every screen has something real to show.
        $stories = [
            ['Spring Sale, Meta', 'spring-meta', 'Meta Ads', 120, ['cpl' => 9.0, 'ctr' => 1.9, 'roas' => 3.4], fn (int $ago) => $ago <= 4 ? ['cpl' => 2.1, 'roas' => 0.35] : []],
            ['Brand Search, Google', 'brand-google', 'Google Ads', 80, ['cpl' => 6.5, 'ctr' => 5.2, 'roas' => 5.1], fn (int $ago) => ($ago >= 12 && $ago <= 18) ? ['cpl' => 2.4] : []],
            ['Webinar Leads, LinkedIn', 'webinar-linkedin', 'LinkedIn Ads', 150, ['cpl' => 24.0, 'ctr' => 0.9, 'roas' => 2.2], fn (int $ago) => $ago === 1 ? ['leads' => 0] : []],
            ['Retargeting, TikTok', 'retarget-tiktok', 'TikTok Ads', 60, ['cpl' => 7.5, 'ctr' => 1.4, 'roas' => 2.8], fn (int $ago) => []],
        ];

        foreach ($stories as [$name, $code, $platform, $budget, $base, $shock]) {
            $campaign = Campaign::create([
                'name' => $name, 'code' => $code, 'platform' => $platform, 'daily_budget' => $budget,
                'status' => 'active', 'notify_email' => 'ads-team@example.test',
            ]);

            for ($ago = self::HISTORY_DAYS; $ago >= 1; $ago--) {
                $this->metricRow($campaign, $today->subDays($ago), $ago, $budget, $base, $shock($ago));
            }

            $this->rules($campaign, $code);
        }

        // A brand new campaign with rules but no data yet: it must stay quiet, not look healthy or broken.
        $fresh = Campaign::create([
            'name' => 'Summer Launch, Meta', 'code' => 'summer-meta', 'platform' => 'Meta Ads',
            'daily_budget' => 200, 'status' => 'active', 'notify_email' => 'ads-team@example.test',
        ]);
        $this->rules($fresh, 'summer-meta');

        // Replay the last three weeks of daily runs so alert history, cooldowns and recoveries are real.
        for ($ago = 21; $ago >= 0; $ago--) {
            $evaluate->handle($today->subDays($ago), notify: false);
        }
    }

    /**
     * @param  array{cpl: float, ctr: float, roas: float}  $base
     * @param  array<string, float|int>  $shock
     */
    private function metricRow(Campaign $campaign, CarbonImmutable $date, int $ago, float $budget, array $base, array $shock): void
    {
        $wave = 1 + 0.12 * sin($ago * 1.7) + 0.05 * cos($ago * 0.6);
        $spend = round($budget * (0.96 + 0.08 * sin($ago * 2.3)), 2);
        $cpl = $base['cpl'] * $wave * ($shock['cpl'] ?? 1);
        $leads = $shock['leads'] ?? max(1, (int) round($spend / $cpl));
        $ctr = $base['ctr'] * $wave;
        $impressions = (int) round($spend * 140 * (1 + 0.1 * cos($ago)));
        $clicks = (int) round($impressions * $ctr / 100);
        $revenue = round($spend * $base['roas'] * $wave * ($shock['roas'] ?? 1), 2);

        CampaignMetric::create([
            'campaign_id' => $campaign->id,
            'date' => $date->toDateString(),
            'spend' => $spend,
            'impressions' => $impressions,
            'clicks' => $clicks,
            'leads' => $leads,
            'revenue' => $revenue,
        ]);
    }

    private function rules(Campaign $campaign, string $code): void
    {
        $limits = [
            'spring-meta' => [12.0, 1.2, 1.5],
            'brand-google' => [9.0, 3.0, 3.0],
            'webinar-linkedin' => [30.0, 0.6, 1.5],
            'retarget-tiktok' => [10.0, 0.9, 1.8],
            'summer-meta' => [15.0, 1.0, 2.0],
        ][$code];

        $campaign->rules()->createMany([
            ['metric' => KpiMetric::Cpl, 'window' => RuleWindow::Rolling3, 'threshold' => $limits[0], 'severity' => Severity::Warning, 'cooldown_days' => 3],
            ['metric' => KpiMetric::Ctr, 'window' => RuleWindow::Yesterday, 'threshold' => $limits[1], 'severity' => Severity::Warning, 'cooldown_days' => 3],
            ['metric' => KpiMetric::Roas, 'window' => RuleWindow::Rolling3, 'threshold' => $limits[2], 'severity' => Severity::Critical, 'cooldown_days' => 2],
            ['metric' => KpiMetric::PacingBehind, 'window' => RuleWindow::Rolling3, 'threshold' => 70, 'severity' => Severity::Warning, 'cooldown_days' => 3],
            ['metric' => KpiMetric::PacingAhead, 'window' => RuleWindow::Yesterday, 'threshold' => 130, 'severity' => Severity::Warning, 'cooldown_days' => 3],
            ['metric' => KpiMetric::ZeroLeads, 'window' => RuleWindow::Yesterday, 'threshold' => 1, 'severity' => Severity::Critical, 'cooldown_days' => 1],
        ]);
    }
}
