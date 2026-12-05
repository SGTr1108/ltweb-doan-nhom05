# LTW01 — Rà soát nhánh thành viên

Nguồn: Terminal 05/12/2026 092745, đánh giá bước 5.1; không fetch mới hoặc chạy test nhánh trong lần soạn này.

| Nhánh | Commit lịch sử | Nhận xét |
|---|---|---|
| main / origin/main | b6f9e34 | Laravel foundation PR2 |
| origin/feature/auth-review-tram | 9e3027b | 76 file thay đổi; auth/review/API |
| origin/feature/quan-tri-sang | 5b25ac3 | 53 file thay đổi; CRUD/admin/dashboard |
| Linh | chưa thấy commit riêng trong snapshot | Không kết luận chưa làm việc |
| docs/ltw01-v2 | b6f9e34 + working tree docs | Chưa commit tài liệu |

## Các điểm cần đối chiếu trước tái sử dụng
Schema tiếng Anh cũ không tương thích V2 tiếng Việt; học phần N–N thay cho N–1, coupon hai loại, thiếu trường nghiệp vụ. CSRF exception rộng api/* cần thu hẹp chỉ IPN. Auth min6 cần đồng bộ policy mật khẩu V2; review cần edit, ownership/evidence và chống trùng đồng thời. Không merge nguyên nhánh cũ vào foundation; không xóa nhánh, reset --hard, force push hoặc ghi đè attribution. Đây là nhận xét tĩnh lịch sử, chưa chứng minh lỗi runtime.

## Quy trình tiếp nhận
```powershell
git fetch origin
git branch -avv
git log --oneline origin/main..origin/feature/auth-review-tram
git diff --stat origin/main...origin/feature/auth-review-tram
git diff --stat origin/main...origin/feature/quan-tri-sang
```
Review từng file với tác giả; sau foundation tạo nhánh feature mới từ main, port phần tương thích bằng commit của chính thành viên, ghi nguồn PR cũ. Không cherry-pick mù migration/routes/config. Review ownership, FormRequest, Policy, transaction, schema, route, UI, tests. PR nhỏ, mô tả task/FR/BR, output test, ảnh UI, migration impact; người khác review, leader merge sau pass. Giữ ít nhất hai nhánh và lịch sử commit cá nhân. Không gán DONE khi chưa chạy test.
