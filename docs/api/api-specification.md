# LTW01 — API Specification V2

Trạng thái: hợp đồng đề xuất, chưa triển khai hoặc chạy test. URL/method lấy từ sitemap V2; tên trường JSON dưới đây là đề xuất cần đồng bộ FormRequest, Resource, IC và schema khi viết code. Không thêm endpoint ngoài phạm vi nếu chưa review.

## 1. Quy ước
Same-origin session, middleware web/session và CSRF cho mọi write của browser kể cả /api/v1; không đăng ký trùng prefix api. Chỉ IPN được miễn CSRF đúng đường dẫn, xác minh chữ ký gateway. Public read không trả dữ liệu cá nhân. Customer active và ownership; Admin active cho quản trị; guest cart theo session. Token cho api.http chưa chốt; ưu tiên cookie session + CSRF. Không tắt CSRF để test. Accept: application/json; Content-Type: application/json cho body JSON. HTTPS production.

```json
{"success":true,"message":"OK","data":{},"meta":{},"links":{}}
```
```json
{"success":false,"message":"Dữ liệu không hợp lệ","error":"VALIDATION_ERROR","errors":{"so_luong":["Số lượng không hợp lệ"]}}
```
200 đọc/cập nhật; 201 tạo; 204 xóa không body; 400 malformed; 401 chưa đăng nhập; 403 sai quyền; 404 không tồn tại/ẩn theo policy; 409 xung đột tồn kho/idempotency/trạng thái; 419 CSRF; 422 validation; 429 giới hạn; 500 lỗi chung; 503 dịch vụ tạm thời không sẵn sàng. Không trả stack trace. IPN/return theo giao thức gateway, không ép envelope JSON. Form HTML dùng PRG, flash và fallback không JS.

## 2. Danh mục endpoint
| API | Method | URL | Chủ trì | Quyền |
|---|---|---|---|---|
| API01 | GET | `/api/v1/san-pham` | Lũy | Public |
| API02 | GET | `/api/v1/san-pham/{id}` | Lũy | Public |
| API03 | GET | `/api/v1/gio-hang` | Linh | Guest/Customer |
| API04 | POST | `/api/v1/gio-hang` | Linh | Guest/Customer |
| API05 | PATCH | `/api/v1/gio-hang/{id}` | Linh | Guest/Customer owner |
| API06 | DELETE | `/api/v1/gio-hang/{id}` | Linh | Guest/Customer owner |
| API07 | POST | `/api/v1/ma-giam-gia/ap-dung` | Linh | Customer |
| API08 | DELETE | `/api/v1/ma-giam-gia/{id}` | Linh | Customer |
| API09 | GET | `/api/v1/san-pham/{id}/danh-gia` | Trâm | Public |
| API10 | POST | `/api/v1/san-pham/{id}/danh-gia` | Trâm | Customer đủ điều kiện |
| API11 | PATCH | `/api/v1/danh-gia/{id}` | Trâm | Owner đủ điều kiện |
| API12 | POST | `/api/v1/giao-hang/tinh-phi` | Trâm | Customer |
| API13 | GET | `/api/v1/admin/thong-ke` | Sang | Admin |
| API14 | POST | `/thanh-toan/momo/khoi-tao` | Lũy | Owner |
| API15 | POST | `/thanh-toan/momo/ipn` | Lũy | Gateway chữ ký |
| API16 | GET | `/thanh-toan/momo/return` | Lũy | Không tin query; owner để xem đơn |
| API17 (cấp mã) | POST | `/admin/giao-dich/{id}/hoan-tien/operation` | Lũy/Sang | Admin |
| API17 | POST | `/admin/giao-dich/{id}/hoan-tien` | Lũy/Sang | Admin |

## 3. Request/response và nghiệm thu
| API | Input đề xuất | Output / nghiệp vụ | Kiểm thử tối thiểu |
|---|---|---|---|
| API01 | q,danh_muc,hoc_phan,gia_min,gia_max,sort,page | Danh sách active, 12/trang, links/meta, rating/count; giữ filter | dấu/không dấu, hoa, hai filter, sort ổn định, page lỗi |
| API02 | id | Chi tiết active, học phần, rating/count, liên quan IC08 | 404 inactive, không lộ dữ liệu nội bộ |
| API03 | session/user | Cart lines, giá server, tổng tạm tính, cảnh báo | guest/customer, cart rỗng, giá thay đổi |
| API04 | san_pham_id,so_luong | 201/200 cart cập nhật; không giữ tồn | quantity biên, hết hàng, admin bị từ chối |
| API05 | id dòng,so_luong | Cart cập nhật, kiểm tra ownership | IDOR, số lượng 0/âm, vượt tồn |
| API06 | id dòng | 204; đọc lại cart nếu cần | IDOR, dòng không tồn tại |
| API07 | ma | Cart summary, mã hợp lệ theo loại; chưa giữ lượt đến checkout | hết hạn, min, cap, cùng loại, đã dùng |
| API08 | id mã | 204 bỏ mã khỏi cart, không thay lịch sử | sai owner/session, mã không áp dụng |
| API09 | id sản phẩm,page | Review công khai, phân trang | sản phẩm ẩn, không lộ email/địa chỉ |
| API10 | so_sao,noi_dung | 201 review, evidence do server chọn IC07 | 1–5, chưa mua, trùng đồng thời |
| API11 | id review,so_sao,noi_dung | 200 review, không đổi evidence | sai owner, rating biên |
| API12 | hinh_thuc_nhan_hang,dia_chi_id,khu_ky_tuc_xa_id | IC02 quote fee, distance, version, expiry | pickup/KTX/ngoài KTX, timeout, 10km, sai owner |
| API13 | tu_ngay,den_ngay | Dashboard 4 chỉ số: doanh thu, đơn hoàn tất, đơn chờ xác nhận, tồn thấp; chuỗi chart | admin, timezone VN, khoảng ngày, zero data |
| API14 | ma_don_hang | IC03 attempt ID/status/URL nếu hợp lệ | owner, zero, timeout, replay |
| API15 | payload MoMo theo sandbox thực | Xác minh chữ ký, merchant/order/request/amount; cập nhật idempotent | sai chữ ký/amount, replay, late/double success |
| API16 | query gateway không đáng tin | Redirect trang kết quả an toàn; không tự xác nhận thanh toán | guest/session hết hạn, giả query, sai owner |
| API17 | so_tien,ly_do,refund_operation_id | 201 tạo E19, 200 trả E19 cũ; không đồng nghĩa hoàn tiền xong | cap, replay, concurrent, timeout |

### API17 — Bàn giao cho Sang (F01)

Điều chỉnh đã duyệt sau khi phát hiện contract V2 thiếu định danh thao tác. Server cấp mã cho từng lần hoàn độc lập. Server bỏ qua `khoa_nghiep_vu` từ client. Chỉ gửi khóa cũ sẽ nhận 422.

Cả hai POST dùng session admin đang hoạt động, CSRF, `Accept: application/json` và giới hạn payment chung 10 lần/phút. Xử lý 401 khi chưa đăng nhập, 403 khi thiếu quyền, 419 khi sai CSRF, 404 khi thiếu giao dịch và 429 khi vượt giới hạn.

1. Khi admin bắt đầu một thao tác mới, gọi endpoint cấp mã một lần với ID giao dịch E18. Khóa nút trong lúc chờ. HTTP 200 trả `data.refund_operation_id` và `data.expires_at` (ISO 8601, 15 phút). Không ghi E19, không gọi MoMo. Giữ mã trong trạng thái thao tác, tránh URL và log.
2. Khi xác nhận, POST vào đường dẫn gốc với body JSON gồm `refund_operation_id`, `so_tien` (VND nguyên 1.000–50.000.000) và `ly_do` (bắt buộc, tối đa 500 ký tự). Lưu nguyên mã và payload cho mọi lần thử lại, kể cả mất phản hồi hoặc timeout.
3. HTTP 201 ghi nhận yêu cầu mới. HTTP 200 trả yêu cầu đã có. Cả hai trả `data.id`, `ma_hoan_tien`, `so_tien_yeu_cau` và `trang_thai` trong data. Hiển thị trạng thái thực tế. **201 chưa xác nhận hoàn thành.** Khi chờ xử lý hoặc cần đối soát, giữ nguyên thao tác. Khi đã hoàn tất, replay vẫn trả bản ghi cũ.
4. HTTP 409 khi đổi số tiền/lý do đã ghi nhận, không đủ điều kiện hoặc vượt hạn mức. Dừng và kiểm tra yêu cầu cũ. HTTP 422 khi dữ liệu hoặc mã sai, kể cả sai admin/giao dịch. Mã hết hạn vẫn replay được nếu đã ghi nhận và xác thực được. Với 422 `REFUND_OPERATION_EXPIRED`, chưa có E19 cho mã đó. Chỉ cấp lại sau khi admin xác nhận bắt đầu lại. Nếu mất mã hoặc không xác thực được, đối soát trước.
5. Chỉ xin mã mới cho thao tác độc lập do admin chủ động bắt đầu. Hai mã khác nhau có thể hoàn cùng số tiền và lý do nếu còn hạn mức. Server không nhận biết hai lần bắt đầu riêng do bấm nhầm.

## 4. Quy tắc dữ liệu và tích hợp
Tiền VND nguyên, kiểm tra overflow; không nhận giá/tổng/role/status từ client. Cart không reserve tồn; checkout transaction giữ kho/coupon, idempotency key và request hash. E12 accepted pointer là nguồn duy nhất; không dùng cờ E18. Return không xác nhận thanh toán; IPN/query xác minh. Không gọi gateway khi giữ DB lock. Review chỉ đơn hoàn tất, evidence đúng user/product. Thống kê doanh thu đơn hoàn tất đã thanh toán hoặc zero, gồm phí giao hàng, ngày hoàn tất theo VN; tồn thấp <=5; bán chạy theo số lượng đơn hoàn tất. Dữ liệu thời gian UTC, hiển thị VN.

## 5. Fetch và api.http
Fetch tối thiểu search, cart, coupon, quote, review, stats; giữ HTML fallback, loading/empty/error, aria-live; hủy request search cũ hoặc bỏ response lỗi thời. Tạo api.http ở giai đoạn 5.11 với biến baseUrl, cookie/CSRF lấy từ session test, không commit secret. Mỗi endpoint có happy path và negative path; IPN dùng fixture chữ ký test và sandbox thật riêng. Chưa có kết quả chạy. Đối chiếu FR89–96 và IC01–10 ở 5.2.9.
