<?php

namespace Tests\Feature;

use App\Support\CustomerAccounts;
use App\Support\CustomerExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Lunar\Admin\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Lunar\Admin\Models\Staff;
use Lunar\Models\Country;
use Tests\TestCase;

class CustomerExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Country::factory()->create(['iso2' => 'LK']);
    }

    public function test_customers_are_exported_with_their_details(): void
    {
        $this->register('Nimal Perera', '+94771234567');
        // A name typed to look like a spreadsheet formula.
        $this->register('=HYPERLINK("http://x")', '+94779999999');

        $lines = array_map('str_getcsv', explode("\n", trim($this->csv())));

        $this->assertSame("\u{FEFF}Name", $lines[0][0]);
        $this->assertSame(['Nimal Perera', '077 123 4567', 'nimal@example.com', '12 Galle Road', '', 'Colombo 3', 'Colombo'], array_slice($lines[1], 0, 7));
        $this->assertSame('\'=HYPERLINK("http://x")', $lines[2][0]);
    }

    public function test_staff_download_the_file_from_the_customers_page(): void
    {
        $this->register('Nimal Perera', '+94771234567');
        $this->actingAs(Staff::factory()->create(['admin' => true]), 'staff');

        Livewire::test(ListCustomers::class)
            ->callAction('download_customers')
            ->assertFileDownloaded('yazhara-customers-'.now()->format('Y-m-d').'.csv');
    }

    private function register(string $name, string $phone): void
    {
        app(CustomerAccounts::class)->register([
            'name' => $name,
            'phone' => $phone,
            'email' => $phone === '+94771234567' ? 'nimal@example.com' : null,
            'password' => 'password123',
            'address_line_1' => '12 Galle Road',
            'city' => 'Colombo 3',
            'district' => 'Colombo',
        ]);
    }

    private function csv(): string
    {
        ob_start();
        app(CustomerExport::class)->download()->sendContent();

        return ob_get_clean();
    }
}
