<?php

/*
|--------------------------------------------------------------------------
| Cart and Coupons - Linh
|--------------------------------------------------------------------------
| PG04, API03-API08
|
| GET    /gio-hang
| GET    /api/v1/gio-hang
| POST   /api/v1/gio-hang
| PATCH  /api/v1/gio-hang/{id}
| DELETE /api/v1/gio-hang/{id}
| POST   /api/v1/ma-giam-gia/ap-dung
| DELETE /api/v1/ma-giam-gia/{id}
|
| Cart: guest/customer only; reject admin and disabled accounts.
| Coupons: auth, active, customer.
| Verify cart ownership and server-side prices.
*/
