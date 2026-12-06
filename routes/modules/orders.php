<?php

/*
|--------------------------------------------------------------------------
| Checkout and Orders - Linh
|--------------------------------------------------------------------------
| PG09, PG10, PG12, PG13
|
| GET /dat-hang
| GET /dat-hang/ket-qua/{ma}
| GET /don-hang
| GET /don-hang/{ma}
|
| Middleware: auth, active, customer.
| Checkout submission: throttle:checkout.
| Enforce ownership and idempotency.
*/
