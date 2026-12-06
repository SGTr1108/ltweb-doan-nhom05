<?php

/*
|--------------------------------------------------------------------------
| Authentication - Tram
|--------------------------------------------------------------------------
| PG05, PG06
|
| GET /dang-nhap
| GET /dang-ky
|
| Login submission: guest, throttle:login.
| Registration submission: guest, throttle:register.
| Logout: POST with CSRF protection.
| Regenerate session after authentication.
| IC01: merge guest cart for customer only.
*/
