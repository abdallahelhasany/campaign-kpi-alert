<?php

namespace Tests\Feature;

use App\Models\CampaignMetric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class IngestApiTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpToday();
        config(['kpi.ingest_token' => 'secret-token']);
    }

    private function row(string $code, int $daysAgo = 1, array $override = []): array
    {
        return $override + [
            'campaign' => $code, 'date' => $this->today->subDays($daysAgo)->toDateString(),
            'spend' => 120.5, 'impressions' => 18400, 'clicks' => 310, 'leads' => 12, 'revenue' => 980,
        ];
    }

    private function post_rows(array $rows, string $token = 'secret-token')
    {
        return $this->withToken($token)->postJson('/api/v1/metrics', ['rows' => $rows]);
    }

    public function test_requires_the_bearer_token(): void
    {
        $this->campaign(['code' => 'spring']);

        $this->postJson('/api/v1/metrics', ['rows' => [$this->row('spring')]])->assertUnauthorized();
        $this->post_rows([$this->row('spring')], 'wrong')->assertUnauthorized();
        $this->assertSame(0, CampaignMetric::count());
    }

    public function test_the_endpoint_is_closed_when_no_token_is_configured(): void
    {
        config(['kpi.ingest_token' => '']);
        $this->campaign(['code' => 'spring']);

        $this->post_rows([$this->row('spring')], '')->assertUnauthorized();
    }

    public function test_stores_rows_for_several_campaigns(): void
    {
        $a = $this->campaign(['code' => 'a']);
        $b = $this->campaign(['code' => 'b']);

        $this->post_rows([$this->row('a'), $this->row('b')])
            ->assertOk()->assertExactJson(['created' => 2, 'updated' => 0]);

        $this->assertSame(1, $a->metrics()->count());
        $this->assertEquals(120.5, $b->metrics()->first()->spend);
    }

    public function test_sending_the_same_day_again_updates_instead_of_duplicating(): void
    {
        $this->campaign(['code' => 'a']);

        $this->post_rows([$this->row('a')])->assertOk();
        $this->post_rows([$this->row('a', 1, ['leads' => 20])])
            ->assertOk()->assertExactJson(['created' => 0, 'updated' => 1]);

        $this->assertSame(1, CampaignMetric::count());
        $this->assertSame(20, CampaignMetric::first()->leads);
    }

    public function test_one_bad_row_rejects_the_whole_batch_and_names_the_row(): void
    {
        $this->campaign(['code' => 'a']);

        $this->post_rows([$this->row('a', 2), $this->row('a', 1, ['spend' => -5])])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rows.1'])
            ->assertJsonMissingValidationErrors(['rows.0']);

        $this->assertSame(0, CampaignMetric::count());
    }

    public function test_row_validation_rules(): void
    {
        $this->campaign(['code' => 'a']);

        $cases = [
            'unknown campaign' => $this->row('nope'),
            'future date' => $this->row('a', -1),
            'bad date format' => $this->row('a', 1, ['date' => '10/12/2026']),
            'clicks above impressions' => $this->row('a', 1, ['clicks' => 99999]),
            'negative leads' => $this->row('a', 1, ['leads' => -1]),
            'fractional leads' => $this->row('a', 1, ['leads' => 1.5]),
            'text spend' => $this->row('a', 1, ['spend' => 'lots']),
            'missing revenue' => array_diff_key($this->row('a'), ['revenue' => 1]),
        ];

        foreach ($cases as $name => $row) {
            $this->post_rows([$row])->assertUnprocessable();
            $this->assertSame(0, CampaignMetric::count(), $name);
        }
    }

    public function test_duplicate_rows_in_one_batch_are_rejected(): void
    {
        $this->campaign(['code' => 'a']);

        $this->post_rows([$this->row('a'), $this->row('a')])
            ->assertUnprocessable()->assertJsonValidationErrors(['rows.1']);
    }

    public function test_rows_payload_is_required_and_capped(): void
    {
        $this->post_rows([])->assertUnprocessable()->assertJsonValidationErrors(['rows']);

        config(['kpi.max_ingest_rows' => 2]);
        $this->post_rows([$this->row('a'), $this->row('a', 2), $this->row('a', 3)])
            ->assertUnprocessable()->assertJsonValidationErrors(['rows']);
    }
}
