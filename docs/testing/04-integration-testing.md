# LTW01 - Integration Testing Guidelines

## 1. Scope

Shared foundation verification is not business acceptance.
API01-API17 and IC01-IC10 require feature-level tests.

Sources:
- docs/api/api-specification.md
- docs/design/06-integration-contracts.md
- docs/testing/02-test-plan.md

## 2. Database safety

- Development: ltw01_bookstore.
- MariaDB integration tests: ltw01_bookstore_test.
- Verify the effective database connection before destructive tests.
- Never run migrate:fresh or destructive tests on development/production.
- SQLite tests do not prove MariaDB CHECK, locking or concurrency behavior.
- Use isolated fixtures and separate connections for concurrency tests.

## 3. Test conventions

- Unit tests: tests/Unit.
- HTTP feature tests: tests/Feature.
- Database integration tests: tests/Integration.
- Arrange, Act, Assert.
- Each test must have a clear requirement and expected result.
- Cover valid flows, invalid flows, boundaries and authorization.
- Record actual PASS/FAIL, not planned results.
- Re-run relevant tests after every fix.

## 4. Shared API conventions

- Use ApiResponse and BusinessException.
- Session authentication and CSRF remain enabled.
- Test guest, customer, admin and disabled accounts.
- Verify ownership on the server.
- Check status codes and JSON envelope.
- Preserve Retry-After and Allow headers.
- HTTP 204 must have an empty body.
- HTTP 500 must not disclose secrets or internal exception details.
- MoMo IPN follows the gateway protocol, not a generic envelope.

## 5. Integration acceptance

| Contract | Required evidence |
|---|---|
| IC01 | Merge, rollback, durable replay protection |
| IC02 | Pickup, dorm, distance, ownership, quote expiry |
| IC03 | Committed order, sandbox, timeout, IPN replay |
| IC04 | Durable refund request, cap, rollback, reconciliation |
| IC05 | Valid state transitions, cancellation, physical return |
| IC06 | Stock delta, log, rollback, concurrent checkout |
| IC07 | Completed purchase evidence, ownership, duplicate review |
| IC08 | Active category/product, stable limit, eager loading |
| IC09 | Average/count, zero reviews, rating update |
| IC10 | Verified expiry, IPN race, one-time stock restoration |

## 6. Manual HTTP testing

Use api.http with VS Code REST Client or an equivalent client.

- Start the local Laravel application.
- Use a dedicated test account and disposable test data.
- Replace example IDs with actual owned test resources.
- Use cookies and CSRF token from the same authenticated session.
- Keep customer and admin sessions separate.
- Do not commit credentials, cookies, tokens or gateway secrets.
- Run individual requests only after the endpoint is implemented.
- API15 is an invalid-payload test, not payment-success evidence.
- API17 remains disabled until its request contract is confirmed.
- Never treat HTTP 200 alone as proof of correct business behavior.

## 7. Regression commands

    npm.cmd run build
    php artisan test
    php artisan route:list

Run MariaDB-specific tests separately with verified test configuration.

## 8. Test evidence template

| Test ID | FR/BR/IC/API | Preconditions | Input | Expected | Actual | Result |
|---|---|---|---|---|---|---|
| Example | IC06 | Isolated fixture | Invalid stock delta | Reject; no mutation | Not run | NOT RUN |

## 9. Pending decisions

- IC01 durable replay marker.
- IC02 quote TTL and snapshot fields.
- IC04 refund reason mapping and API17 request fields.
- IC10 verified gateway evidence mapping.
- Provider/consumer review of DTO fields.
- MariaDB concurrency and real MoMo sandbox acceptance.

No pending item is considered passed by this document.
