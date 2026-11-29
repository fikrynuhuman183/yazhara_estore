<?php

namespace Tests\Feature;

use App\Models\AuthenticityCode;
use App\Support\AuthenticityCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_known_code_is_authentic_and_each_check_is_counted(): void
    {
        AuthenticityCode::factory()->create(['code' => 'E1234567890']);

        $this->postJson('/api/authenticity', ['code' => 'E1234567890'])
            ->assertOk()
            ->assertJsonPath('status', 'authentic')
            ->assertJsonPath('scans', 1);

        // Typed in lower case with spaces, it is the same code.
        $this->postJson('/api/authenticity', ['code' => ' e 12345-67890 '])
            ->assertJsonPath('status', 'authentic')
            ->assertJsonPath('scans', 2);
    }

    public function test_a_code_checked_more_than_five_times_gets_a_warning(): void
    {
        AuthenticityCode::factory()->create(['code' => 'S1234567890']);

        foreach (range(1, 5) as $check) {
            $this->postJson('/api/authenticity', ['code' => 'S1234567890'])
                ->assertJsonPath('status', 'authentic');
        }

        $this->postJson('/api/authenticity', ['code' => 'S1234567890'])
            ->assertJsonPath('status', 'warning')
            ->assertJsonPath('scans', 6);
    }

    public function test_an_unknown_code_is_not_found(): void
    {
        $this->postJson('/api/authenticity', ['code' => 'E0000000000'])
            ->assertOk()
            ->assertExactJson(['status' => 'not-found']);

        $this->assertSame(0, AuthenticityCode::count());
    }

    public function test_csv_import_adds_new_codes_and_keeps_existing_counts(): void
    {
        $existing = AuthenticityCode::factory()->create(['code' => 'E1111111111']);
        $existing->forceFill(['scans' => 3])->save();

        $path = tempnam(sys_get_temp_dir(), 'codes');
        file_put_contents($path, "\u{FEFF}Serial number\nE1111111111\ne2222222222\nS3333333333,S4444444444\nE2222222222\n\n");

        $result = app(AuthenticityCodes::class)->import($path, 'labels.csv');
        unlink($path);

        $this->assertSame(['added' => 3, 'existing' => 1, 'skipped' => 1], $result);
        $this->assertSame(4, AuthenticityCode::count());
        $this->assertSame(3, $existing->refresh()->scans);
        $this->assertSame('labels.csv', AuthenticityCode::where('code', 'S4444444444')->value('batch'));
    }
}
