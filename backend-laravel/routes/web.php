<?php

use Illuminate\Support\Facades\Route;

// Nothing is served at the root; the storefront is a separate site.
Route::get('/', fn () => abort(404));
