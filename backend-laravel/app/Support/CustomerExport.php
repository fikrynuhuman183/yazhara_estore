<?php

namespace App\Support;

use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every storefront customer as a CSV file that opens in Excel, for the
 * "Download CSV" button on the admin's Customers page.
 */
class CustomerExport
{
    public const HEADINGS = ['Name', 'Mobile', 'Email', 'Address line 1', 'Address line 2', 'City', 'District', 'Registered'];

    public function __construct(private CustomerAccounts $accounts) {}

    public function download(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $file = fopen('php://output', 'w');
            // Tells Excel the file is UTF-8, so names in Sinhala or Tamil show correctly.
            fwrite($file, "\u{FEFF}");
            fputcsv($file, self::HEADINGS, escape: '');

            foreach (User::query()->orderBy('id')->lazy() as $user) {
                fputcsv($file, array_map($this->cell(...), $this->row($user)), escape: '');
            }

            fclose($file);
        }, 'yazhara-customers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<int, ?string>
     */
    public function row(User $user): array
    {
        $customer = $this->accounts->present($user);
        $address = $customer['address'];

        return [
            $customer['name'],
            $this->localMobile($customer['phone']),
            $customer['email'],
            $address['line_1'] ?? null,
            $address['line_2'] ?? null,
            $address['city'] ?? null,
            $address['district'] ?? null,
            $user->created_at?->format('Y-m-d H:i'),
        ];
    }

    /** "+94771234567" as "077 123 4567": the spaces stop Excel dropping the leading 0. */
    private function localMobile(?string $phone): ?string
    {
        if (! $phone || ! str_starts_with($phone, '+94')) {
            return $phone;
        }

        $local = '0'.substr($phone, 3);

        return substr($local, 0, 3).' '.substr($local, 3, 3).' '.substr($local, 6);
    }

    /** Customers type their own names and addresses; never let Excel run one as a formula. */
    private function cell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
