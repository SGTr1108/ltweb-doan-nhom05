<?php

/*
|--------------------------------------------------------------------------
| Payment - Luy
|--------------------------------------------------------------------------
| PG11, API14-API17
|
| GET  /thanh-toan/ket-qua
| POST /thanh-toan/momo/khoi-tao
| POST /thanh-toan/momo/ipn
| GET  /thanh-toan/momo/return
| POST /admin/giao-dich/{id}/hoan-tien
|
| Payment initiation: auth, active, customer, throttle:payment.
| Refund: auth, active, admin, throttle:payment.
| IPN: exact CSRF exception; mandatory signature verification.
| Return query is not proof of payment.
*/
