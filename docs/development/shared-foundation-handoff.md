# LTW01 - Shared Foundation Handoff

## 1. Foundation status

The shared foundation is ready for feature development.

Verified baseline:

- 122 PHP files passed syntax checks.
- 54 automated tests passed with 261 assertions.
- Vite production build passed.
- MariaDB migrations and development seeders verified.
- Middleware, session, CSRF and rate limiting configured.

This is not final business acceptance or production readiness.

## 2. Team ownership

| Member | Feature ownership | Route modules |
|---|---|---|
| Luy | Catalog, search, payment, refund integration | catalog.php, payment.php |
| Linh | Cart, coupons, checkout, orders, inventory services | cart.php, orders.php |
| Tram | Authentication, account, reviews, delivery | auth.php, account.php, reviews.php, delivery.php |
| Sang | Administration, CRUD, statistics | admin.php |

Detailed ownership follows docs/analysis/06-task-assignment.md.

## 3. Suggested new feature branches

Create these branches from main after the foundation PR is merged.

| Member | Branch |
|---|---|
| Luy | feature/catalog-payment-luy-v2 |
| Linh | feature/cart-orders-linh-v2 |
| Tram | feature/auth-review-tram-v2 |
| Sang | feature/admin-sang-v2 |

Preserve all existing branches and commits.
Do not reset, delete or force-push old member branches.

## 4. Shared files

Coordinate changes before modifying:

- composer.json and composer.lock
- package.json and package-lock.json
- bootstrap/app.php
- app/Providers/AppServiceProvider.php
- routes/web.php
- config/bookstore.php
- database/migrations
- database/seeders/DatabaseSeeder.php
- resources/css/app.css
- resources/js/app.js
- app/Contracts
- app/DTOs
- api.http

Each member should primarily edit their own feature files.

## 5. Architecture

Route -> Middleware -> Controller -> FormRequest
      -> Service -> Eloquent Model -> Database

Use Blade for HTML and ApiResponse for JSON.

- Keep business logic out of Blade templates.
- Validate input on the server.
- Enforce authorization and resource ownership.
- Use transactions for multi-table business operations.
- Use integer VND amounts.
- Store timestamps in UTC.
- Display business dates in Asia/Ho_Chi_Minh.

## 6. Integration contracts

| ID | Provider | Consumer | Method |
|---|---|---|---|
| IC01 | Linh | Tram | hopNhatGioKhach |
| IC02 | Tram | Linh | tinhPhi |
| IC03 | Luy | Linh | khoiTaoMoMo |
| IC04 | Luy | Linh | taoYeuCau |
| IC05 | Linh | Sang | chuyenTrangThai |
| IC06 | Linh | Sang | dieuChinh |
| IC07 | Linh | Tram | timChiTietDonDaHoanTat |
| IC08 | Luy | Tram | laySanPhamLienQuan |
| IC09 | Tram | Luy | danhGias |
| IC10 | Linh | Luy | huyDonHetHan |

Implement the agreed interfaces in app/Contracts.
Register container bindings only when real services exist.
Coordinate DTO changes with both provider and consumer.

## 7. Security requirements

- Session authentication.
- Middleware: auth, active, customer, admin.
- CSRF protection for state-changing web requests.
- Only the exact MoMo IPN path is exempt from CSRF.
- Verify MoMo signatures and transaction evidence.
- Never trust client-side prices or payment return parameters.
- Never expose passwords, SQL errors or gateway secrets.
- Production requires HTTPS, secure cookies and APP_DEBUG=false.

## 8. Testing before every pull request

    npm.cmd run build
    php artisan test
    git diff --check
    git status --short

Add tests for the implemented feature.

Use a dedicated MariaDB test database for constraint,
transaction and concurrency tests.

Do not run destructive database commands on development
or production databases.

## 9. Remaining work

- Business controllers, services, requests and policies.
- Feature-specific Blade pages and Fetch interactions.
- Actual API01-API17 endpoint implementations.
- Real service bindings and integration acceptance.
- DTO field and method signature review by providers and consumers.
- IC01 durable replay protection.
- IC02 quote TTL and snapshot agreement.
- IC04 refund reason and request mapping.
- IC10 verified gateway evidence mapping.
- MariaDB concurrency and full constraint equivalence.
- MoMo sandbox payment and refund evidence.
- Full requirement-to-code traceability.
- Responsive browser, W3C and Lighthouse verification.
- Public HTTPS deployment and final security review.
- Fresh clone verification and foundation merge.

## 10. Git workflow

1. Synchronize main after the foundation PR is merged.
2. Create the assigned feature branch.
3. Implement small, independently testable changes.
4. Commit using the member's own Git identity.
5. Push the feature branch.
6. Open a pull request for review.
7. Resolve integration conflicts with the relevant owner.
8. Merge only after required checks pass.

Do not commit credentials or overwrite another member's work.
