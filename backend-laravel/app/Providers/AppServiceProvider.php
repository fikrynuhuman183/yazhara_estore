<?php

namespace App\Providers;

use App\Filament\Extensions\CustomerResourceExtension;
use App\Filament\Extensions\ListCustomersExtension;
use App\Filament\Extensions\ProductResourceExtension;
use App\Filament\Resources\AuthenticityCodeResource;
use App\Filament\Resources\StockPurchaseResource;
use App\Models\ComboItem;
use App\Models\FragranceProfile;
use App\Support\DeliveryCharge;
use App\Support\Orders;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;
use Lunar\Admin\Filament\Resources\CustomerResource;
use Lunar\Admin\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Lunar\Admin\Filament\Resources\ProductResource;
use Lunar\Admin\Support\Facades\LunarPanel;
use Lunar\Base\ShippingModifiers;
use Lunar\Models\Order;
use Lunar\Models\Product;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Lunar's Filament admin panel, served at /{ADMIN_PATH}, with the
        // fragrance pages added to the product editor.
        LunarPanel::panel(fn (Panel $panel) => $panel
            ->path(config('app.admin_path'))
            ->resources([
                AuthenticityCodeResource::class,
                StockPurchaseResource::class,
            ]))
            ->extensions([
                CustomerResource::class => CustomerResourceExtension::class,
                ListCustomers::class => ListCustomersExtension::class,
                ProductResource::class => ProductResourceExtension::class,
            ])
            ->register();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app(ShippingModifiers::class)->add(DeliveryCharge::class);

        Order::updated(fn (Order $order) => app(Orders::class)->restockOnCancel($order));

        Product::resolveRelationUsing(
            'fragranceProfile',
            fn (Product $product) => $product->hasOne(FragranceProfile::class, 'product_id'),
        );

        Product::resolveRelationUsing(
            'comboItems',
            fn (Product $product) => $product->hasMany(ComboItem::class, 'product_id')->orderBy('rank'),
        );
    }
}
