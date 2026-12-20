<?php

return [
    // Must stay first: sets the per-school cache prefix before anything uses the cache.
    App\Providers\TenantConfigServiceProvider::class,
    App\Providers\AppServiceProvider::class,
    App\Providers\TenancyServiceProvider::class,
];
