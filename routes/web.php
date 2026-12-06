<?php

/*
|--------------------------------------------------------------------------
| LTW01 Route Modules
|--------------------------------------------------------------------------
| All modules use Laravel's web middleware group.
| Same-origin JSON endpoints retain session and CSRF protection.
*/

require __DIR__.'/modules/catalog.php';
require __DIR__.'/modules/auth.php';
require __DIR__.'/modules/account.php';
require __DIR__.'/modules/cart.php';
require __DIR__.'/modules/orders.php';
require __DIR__.'/modules/reviews.php';
require __DIR__.'/modules/delivery.php';
require __DIR__.'/modules/payment.php';
require __DIR__.'/modules/admin.php';
