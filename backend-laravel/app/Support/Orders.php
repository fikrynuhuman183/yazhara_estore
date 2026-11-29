<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lunar\Facades\Payments;
use Lunar\Facades\ShippingManifest;
use Lunar\Models\Country;
use Lunar\Models\Order;
use Lunar\Models\OrderLine;
use Lunar\Models\ProductVariant;
use Throwable;

/**
 * Storefront orders. A cash on delivery order is a Lunar order placed with
 * the offline payment driver: it appears in the admin under Orders with the
 * status "New (Cash on Delivery)", and its reference (YAZ-000123) is the
 * invoice number. Staff mark it Dispatched, then Completed, from the order.
 */
class Orders
{
    /** Keep in step with BUSINESS.whatsapp in the storefront's src/lib/business.js. */
    public const WHATSAPP = '+94 77 720 8444';

    /** Items listed by name in the SMS; the rest are counted. */
    private const SMS_ITEMS = 3;

    public function __construct(private SavedItems $saved, private SmsSender $sms) {}

    /**
     * Places the order, takes the items out of stock and texts the invoice.
     *
     * @param  array<int, array{variant_id: int, quantity: int}>  $lines  one line per variant
     * @param  array{name: string, address_line_1: string, address_line_2?: ?string, city: string, district: string, postcode: string}  $address
     *
     * @throws ValidationException when an item is no longer sold or not enough is in stock
     */
    public function placeCashOnDelivery(User $user, array $lines, array $address): Order
    {
        $order = DB::transaction(function () use ($user, $lines, $address): Order {
            $quantities = collect($lines)->pluck('quantity', 'variant_id');
            // Locked so two orders cannot both take the last bottle.
            $variants = ProductVariant::with(['product', 'values'])
                ->whereIn('id', $quantities->keys())
                ->lockForUpdate()
                ->get();

            foreach ($variants as $variant) {
                $this->ensureAvailable($variant, $quantities[$variant->id]);
            }

            $cart = $this->saved->replaceCart($user, $lines);

            $details = [
                ...CustomerAccounts::splitName($address['name']),
                'line_one' => $address['address_line_1'],
                'line_two' => $address['address_line_2'] ?? null,
                'city' => $address['city'],
                'state' => $address['district'],
                'postcode' => $address['postcode'],
                'country_id' => Country::where('iso2', 'LK')->value('id'),
                'contact_phone' => $user->phone,
                'contact_email' => $user->email,
            ];
            $cart->setShippingAddress($details);
            $cart->setBillingAddress($details);
            // The manifest keeps options from earlier carts; the charge depends on the customer.
            ShippingManifest::clearOptions();
            $cart->setShippingOption(
                ShippingManifest::getOption($cart, DeliveryCharge::IDENTIFIER)
            );

            $payment = Payments::driver('cash-on-delivery')->cart($cart)->authorize();

            // Pre-orders take stock below zero: the bottles owed.
            foreach ($variants as $variant) {
                $variant->decrement('stock', $quantities[$variant->id]);
            }

            return Order::findOrFail($payment->orderId);
        });

        try {
            $this->sms->send($user->phone, $this->smsText($order));
        } catch (Throwable $exception) {
            // The order is placed either way; the invoice is also on screen.
            report($exception);
        }

        return $order;
    }

    /**
     * The order as the storefront's invoice shows it.
     *
     * @return array{reference: string, placed_at: string, payment_method: string, lines: array<int, array{name: string, option: ?string, quantity: int, total: float}>, sub_total: float, delivery: float, total: float, address: array<string, ?string>}
     */
    public function present(Order $order): array
    {
        $address = $order->shippingAddress;

        return [
            'reference' => $order->reference,
            'placed_at' => $order->placed_at->toIso8601String(),
            'payment_method' => 'Cash on delivery',
            'lines' => $order->productLines->map(fn (OrderLine $line) => [
                'name' => $line->description,
                'option' => $line->option,
                'quantity' => (int) $line->quantity,
                'total' => $line->sub_total->decimal(),
            ])->values()->all(),
            'sub_total' => $order->sub_total->decimal(),
            'delivery' => $order->shipping_total->decimal(),
            'total' => $order->total->decimal(),
            'address' => [
                'name' => trim("{$address->first_name} {$address->last_name}"),
                'line_1' => $address->line_one,
                'line_2' => $address->line_two,
                'city' => $address->city,
                'district' => $address->state,
                'postcode' => $address->postcode,
                'phone' => $address->contact_phone,
            ],
        ];
    }

    public function smsText(Order $order): string
    {
        $lines = $order->productLines;
        $items = $lines->take(self::SMS_ITEMS)
            ->map(fn (OrderLine $line) => trim("{$line->quantity} x {$line->description} {$line->option}"));

        if ($lines->count() > self::SMS_ITEMS) {
            $items->push('+ '.($lines->count() - self::SMS_ITEMS).' more');
        }

        return implode("\n", [
            'Thank you for your Yazhara order!',
            "Invoice no: {$order->reference}",
            ...$items,
            'Total: LKR '.number_format($order->total->decimal(), 2).' (cash on delivery)',
            'Questions? WhatsApp '.self::WHATSAPP,
        ]);
    }

    private function ensureAvailable(ProductVariant $variant, int $quantity): void
    {
        $name = trim($variant->getDescription().' '.$variant->getOption());

        if (! $variant->isPurchasable()) {
            throw ValidationException::withMessages([
                'cart' => "{$name} is no longer available. Please remove it from your cart.",
            ]);
        }

        // At zero stock a size is still sold as a pre-order, unless staff mark it out of stock.
        if (Availability::of($variant) === Availability::OUT_OF_STOCK) {
            throw ValidationException::withMessages([
                'cart' => "{$name} is out of stock. Please remove it from your cart.",
            ]);
        }
    }

    /** Puts a cancelled order's bottles back in stock, and takes them again if it is un-cancelled. */
    public function restockOnCancel(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $direction = match (true) {
            $order->status === 'cancelled' => 1,
            $order->getOriginal('status') === 'cancelled' => -1,
            default => 0,
        };

        if ($direction === 0) {
            return;
        }

        foreach ($order->productLines as $line) {
            if ($line->purchasable_type === (new ProductVariant)->getMorphClass()) {
                ProductVariant::whereKey($line->purchasable_id)->increment('stock', $direction * $line->quantity);
            }
        }
    }
}
