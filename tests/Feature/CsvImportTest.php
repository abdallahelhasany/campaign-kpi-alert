<?php

namespace Tests\Feature;

use App\Models\CampaignMetric;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class CsvImportTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpToday();
    }

    private function csv(string $content, string $name = 'metrics.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function upload(User $user, string $content, string $name = 'metrics.csv')
    {
        return $this->actingAs($user)->post(route('import.store'), ['file' => $this->csv($content, $name)]);
    }

    public function test_imports_valid_rows(): void
    {
        $campaign = $this->campaign(['code' => 'spring']);
        $csv = "campaign,date,spend,impressions,clicks,leads,revenue\n"
            ."spring,2026-12-08,100.50,10000,200,10,500\n"
            ."spring,2026-12-09,90,9000,180,9,450\n";

        $this->upload(User::factory()->analyst()->create(), $csv)
            ->assertRedirect(route('import.create'))
            ->assertSessionHas('import_result', fn ($r) => $r['created'] === 2 && $r['updated'] === 0 && $r['errors'] === []);

        $this->assertSame(2, $campaign->metrics()->count());
    }

    public function test_bad_rows_are_reported_with_line_numbers_and_good_rows_still_load(): void
    {
        $campaign = $this->campaign(['code' => 'spring']);
        $csv = "campaign,date,spend,impressions,clicks,leads,revenue\n"
            ."spring,2026-12-08,100,10000,200,10,500\n"
            ."spring,2026-12-09,abc,9000,180,9,450\n"
            ."ghost,2026-12-09,50,5000,50,5,100\n"
            ."spring,2026-12-07,80,100,500,1,10\n";

        $response = $this->upload(User::factory()->admin()->create(), $csv);

        $result = session('import_result');
        $this->assertSame(1, $result['created']);
        $this->assertSame([3, 4, 5], array_keys($result['errors']));
        $this->assertStringContainsString('Unknown campaign code "ghost"', $result['errors'][4][0]);
        $this->assertSame(1, $campaign->metrics()->count());

        $this->followRedirects($response)->assertSee('Line 3')->assertSee('Line 5');
    }

    public function test_importing_the_same_file_twice_does_not_duplicate_and_corrects_values(): void
    {
        $campaign = $this->campaign(['code' => 'spring']);
        $user = User::factory()->analyst()->create();
        $header = "campaign,date,spend,impressions,clicks,leads,revenue\n";

        $this->upload($user, $header."spring,2026-12-08,100,10000,200,10,500\n");
        $this->upload($user, $header."spring,2026-12-08,100,10000,200,14,500\n")
            ->assertSessionHas('import_result', fn ($r) => $r['created'] === 0 && $r['updated'] === 1);

        $this->assertSame(1, $campaign->metrics()->count());
        $this->assertSame(14, $campaign->metrics()->first()->leads);
    }

    public function test_accepts_semicolons_bom_and_blank_lines(): void
    {
        $campaign = $this->campaign(['code' => 'spring']);
        $csv = "\xEF\xBB\xBFcampaign;date;spend;impressions;clicks;leads;revenue\r\n\r\nspring;2026-12-08;100;10000;200;10;500\r\n";

        $this->upload(User::factory()->analyst()->create(), $csv);

        $this->assertSame(1, $campaign->metrics()->count());
    }

    public function test_missing_columns_are_rejected_with_a_clear_message(): void
    {
        $this->campaign(['code' => 'spring']);

        $this->upload(User::factory()->analyst()->create(), "campaign,date,spend\nspring,2026-12-08,100\n")
            ->assertSessionHasErrors(['file' => 'Missing columns: impressions, clicks, leads, revenue. Expected: campaign, date, spend, impressions, clicks, leads, revenue.']);

        $this->assertSame(0, CampaignMetric::count());
    }

    public function test_empty_and_header_only_files_are_rejected(): void
    {
        $user = User::factory()->analyst()->create();

        $this->upload($user, "\n")->assertSessionHasErrors('file');
        $this->upload($user, "campaign,date,spend,impressions,clicks,leads,revenue\n")
            ->assertSessionHasErrors(['file' => 'The file has a header but no data rows.']);
    }

    public function test_wrong_file_type_is_rejected(): void
    {
        $this->actingAs(User::factory()->analyst()->create())
            ->post(route('import.store'), ['file' => UploadedFile::fake()->create('photo.png', 10, 'image/png')])
            ->assertSessionHasErrors('file');
    }

    public function test_viewers_cannot_import(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)->get(route('import.create'))->assertForbidden();
        $this->upload($viewer, "campaign,date,spend,impressions,clicks,leads,revenue\n")->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('import.create'))->assertRedirect(route('login'));
    }
}
