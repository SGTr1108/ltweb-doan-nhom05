# LTW01 — Deployment Plan V2

Trạng thái: kế hoạch, chưa có hosting/URL HTTPS xác minh. Sang chủ trì SA01/CH13, Lũy payment, Linh DB, Trâm UI/report. Yêu cầu giảng viên: public HTTPS thật, không tunnel; online payment sandbox thật, không giả giao dịch.

## 1. Gate chọn hosting
PHP >=8.2 tương thích Laravel 12, Composer, MariaDB/InnoDB, SSH hoặc quy trình deploy tương đương, document root public/, TLS, cron mỗi phút, queue worker có giám sát, outbound HTTPS tới MoMo/Routing, inbound IPN public, storage writable, backup/restore. Xác minh chi phí và quyền trước chọn. Nếu thiếu worker/cron/IPN, không coi hosting đạt. Không công khai .env, vendor, storage private hoặc repo .git.

## 2. Chuẩn bị release
Merge PR đã review, tag/hash release, fresh clone, composer.lock/package-lock.json, test pass, npm build, backup DB/file, kế hoạch rollback. Tạo DB/user riêng quyền tối thiểu, utf8mb4 collation đã kiểm chứng. UTC lưu trữ; VN hiển thị. Tạo APP_KEY một lần khi cài mới, không regenerate khi redeploy. Secret qua môi trường hosting; APP_ENV=production, APP_DEBUG=false, APP_URL=https://<domain>, secure/HttpOnly/SameSite cookie, cấu hình proxy đúng. MoMo sandbox keys và routing key không commit. Cấu hình session/cache/queue theo foundation thực tế.

## 3. Lệnh mẫu trên server Linux (chưa chạy)
```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```
Chỉ migrate sau backup và review migration; không migrate:fresh/seed demo trên DB có dữ liệu. Seed demo trên môi trường mới theo kế hoạch đã duyệt, không fake payment. Nếu server không có Node, build artifact từ CI cùng commit. Kiểm tra route cache tương thích. Web root public/, quyền ghi storage/bootstrap/cache, không chmod 777. Cron `* * * * * cd /path/to/app && php artisan schedule:run` với log/monitor phù hợp; worker supervised, retry có kiểm soát, không retry tài chính mù. Cấu hình TLS renew, redirect HTTP→HTTPS, security headers/CSP phù hợp assets, rate limit.

## 4. Smoke và nghiệm thu
/ và /up, login/logout, catalog/search, cart, checkout COD, MoMo sandbox create/IPN/query/refund thật nếu hỗ trợ, routing, admin CRUD, dashboard, review, error pages, mobile/no-JS, W3C/Lighthouse. Kiểm tra queue/scheduler, logs không secrets, CSRF/ownership, HTTPS và callback URL. Ghi URL thật, commit, ngày, kết quả, ảnh/log đã che PII. Không đánh dấu PASS nếu chưa chạy.

## 5. Rollback và bàn giao
Nếu lỗi nghiêm trọng: ngừng ghi/maintenance phù hợp, bảo toàn giao dịch đang xử lý, rollback code về release trước; DB migration chỉ rollback nếu an toàn, nếu không restore backup theo kế hoạch và đối soát giao dịch phát sinh. Không xóa lịch sử tài chính. Kiểm tra lại worker/cache và smoke. Bàn giao README setup, tài khoản demo an toàn, URL HTTPS, Git hash, api.http, report/test evidence, video YouTube, tỷ lệ đóng góp thực tế có chữ ký. Hạn N1–N7 tương đối, chưa có ngày nộp chính thức.

## 6. Lũy và Sang · Điều kiện nghiệm thu MoMo còn mở

Tất cả mục dưới chờ xác minh trên hosting. Ghi ngày, release, kết quả và bằng chứng đã che thông tin nhạy cảm.

- [ ] PHP/Laravel tương thích lock, document root public, HTTPS công khai, proxy tin cậy nếu cần. Xác minh APP_DEBUG=false, SESSION_SECURE_COOKIE=true, HttpOnly, SameSite và phiên sau redirect.
- [ ] Database đúng môi trường, quyền tối thiểu. Thử backup, khôi phục và rollback có đối soát E18/E19.
- [ ] Cấp năm biến [MoMo](../../README.md) qua quản lý secret, xác minh URL return và IPN HTTPS public. Chỉ dùng tài khoản Sandbox được duyệt. Không ghi khóa, token, chữ ký, cookie hay dữ liệu khách vào log bàn giao.
- [ ] Thu bằng chứng riêng cho Create, Query, IPN, Refund và Query Refund thật. Đối chiếu đơn, số tiền, tham chiếu, replay và trạng thái cuối trong CSDL. Không đưa giao dịch thật vào production.
- [ ] Đăng ký cron mỗi phút, kiểm `momo:dispatch`, cache khóa chung, queue production có giám sát, restart worker sau deploy. Theo dõi backlog, timeout, failed_jobs và cảnh báo E19 treo.
- [ ] Đo cấu hình hiệu lực. Mã hiện đặt connect 5s, HTTP 30s, job 45s, tries 3, backoff 60/180s, unique TTL 600s. Database retry_after mặc định 90s. Xác minh giới hạn worker OS và tổng thời gian job trước khi phát lại. Queue chờ lâu có thể hết TTL, luôn giữ idempotency tại DB. Thử [recovery và concurrency](../development/group-integration-checklist.md) trong môi trường cô lập trước khi triển khai.
