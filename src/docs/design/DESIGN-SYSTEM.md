# CINEMA BOOKING DESIGN SYSTEM

- **Phiên bản:** 1.0.0
- **Dự án:** Hệ thống đặt vé xem phim sử dụng RESTful API
- **Phong cách:** Modern Cinematic & Minimalist
**Trạng thái:** Đặc tả đã áp dụng vào `src/frontend/htdocs/assets/css/`; trình duyệt thực tế và hosting chưa được nghiệm thu.

## 1. Mục tiêu và phạm vi

Xây dựng giao diện điện ảnh hiện đại, nhất quán, dễ sử dụng bằng PHP server-side rendering, HTML5, CSS3, JavaScript, jQuery và Bootstrap 3.4.1. Giao diện khách hàng sử dụng Dark Mode; giao diện quản trị sử dụng Light Mode với sidebar tối. Ngôn ngữ hiển thị là tiếng Việt.

- Khách hàng: tìm phim, rạp, suất chiếu, chọn ghế, đặt vé, thanh toán mô phỏng, xem vé và lịch sử.
- Nhân viên/quản trị viên: quản lý danh mục và xem đơn/vé theo quyền thực tế.
- Phạm vi: MVP đến Phase 05 và triển khai hosting cần thiết. Không bổ sung VIP membership, ưu đãi nâng cao, thuê rạp, hoàn tiền, SMS, thanh toán thật hay nghiệp vụ đã hoãn.
- Kiến trúc: Browser → PHP Frontend (InfinityFree) → PHP RESTful API (Render) → PostgreSQL (Supabase Main). Gmail API do backend sử dụng.
- Không thay đổi schema, hợp đồng API, cơ chế xác thực, phân quyền, logic đặt vé hoặc thanh toán chỉ vì yêu cầu giao diện.

### 1.1. Nguyên tắc thiết kế

1. Ưu tiên poster phim, lịch chiếu và hành động đặt vé; không để trang trí cạnh tranh với nội dung.
2. Một hành động chính rõ ràng trong từng khu vực; dùng màu đỏ chủ đạo có kiểm soát.
3. Khoảng trắng, phân cấp chữ, lưới và trạng thái nhất quán giữa các trang.
4. Dữ liệu động lấy từ API thực tế; không đưa dữ liệu minh họa vào giao diện production.
5. Thiết kế responsive, hỗ trợ bàn phím, đọc được tiếng Việt và không phụ thuộc riêng vào màu sắc.
6. Tận dụng PHP layout/component hiện có; không thêm framework frontend hoặc quy trình build.

## 2. Nhận diện và hệ thống màu

### 2.1. Brand và customer theme

| Token | HEX | Vai trò |
|---|---|---|
| Primary | `#E50914` | CTA, điều hướng đang chọn, ghế được chọn |
| Primary Hover | `#B20710` | Hover/active nút chính |
| Secondary | `#F5B942` | Điểm nhấn điện ảnh, giá, ghế VIP |
| Background | `#0F1117` | Nền trang khách hàng |
| Surface | `#191C24` | Card, navbar, input |
| Surface Elevated | `#242833` | Modal, dropdown, vùng nổi bật |
| Border | `#343946` | Viền, đường phân cách trang trí |
| Text Primary | `#F9FAFB` | Chữ chính trên nền tối |
| Text Secondary | `#9CA3AF` | Metadata, mô tả phụ |

### 2.2. Semantic colors

| Token | HEX | Sử dụng |
|---|---|---|
| Success | `#22C55E` | Thành công, vé đã phát hành |
| Warning | `#F59E0B` | Chờ xử lý, sắp hết hạn |
| Error/Danger | `#EF4444` | Lỗi, thao tác nguy hiểm |
| Information | `#3B82F6` | Thông tin, hướng dẫn |

### 2.3. Admin theme

| Token | HEX | Vai trò |
|---|---|---|
| Background | `#F4F6F9` | Nền workspace |
| Surface | `#FFFFFF` | Card, bảng, topbar |
| Sidebar | `#191C24` | Điều hướng quản trị |
| Border | `#E5E7EB` | Viền trang trí, phân cách |
| Text Primary | `#111827` | Nội dung chính |
| Text Secondary | `#64748B` | Nội dung phụ |

### 2.4. Quy tắc sử dụng và tương phản

- Màu đỏ dành cho CTA chính, mục đang chọn và trạng thái tương tác, không dùng tràn lan cho văn bản dài.
- Màu vàng dành cho điểm nhấn và giá trên nền tối; không dùng chữ vàng nhạt trên nền trắng.
- Màu semantic phải đi kèm nhãn hoặc biểu tượng. Không dùng màu đỏ thương hiệu để thay thế mọi thông báo lỗi.
- Bổ sung biến thể chữ semantic trên nền sáng: success `#166534`, warning `#92400E`, danger `#B91C1C`, info `#1D4ED8`.
- Dùng viền điều khiển có tương phản tốt hơn viền trang trí: đề xuất `#64748B` trên nền tối và `#64748B` trên nền sáng. Kiểm tra tương phản thực tế ở từng nền.
- Mục tiêu WCAG 2.2 AA: chữ thường tối thiểu 4.5:1, chữ lớn tối thiểu 3:1; thành phần điều khiển cần phân biệt trực quan tối thiểu 3:1 khi áp dụng. Không coi việc dùng token là bằng chứng đạt chuẩn.
- Focus ring phải nhìn rõ trên cả hai theme; đề xuất 2px, offset 2px, màu sáng `#F5B942` trong dark theme và `#1D4ED8` trong light theme.

## 3. Typography

Font chính: **Be Vietnam Pro**; dự phòng: Arial, sans-serif. Dùng font cục bộ hợp lệ nếu có, giữ thông tin giấy phép, không bắt buộc tải qua CDN. Nếu font không sẵn có, fallback không được làm vỡ bố cục.

| Cấp chữ | Desktop | Mobile | Weight | Line-height đề xuất |
|---|---:|---:|---:|---:|
| Display | 40px | 28px | 700 | 1.2 |
| H1 | 32px | 24px | 700 | 1.25 |
| H2 | 24px | 20px | 600 | 1.35 |
| H3 | 20px | 20px | 600 | 1.4 |
| H4 | 16px | 16px | 600 | 1.45 |
| Body | 14px | 14px | 400 | 1.6 |
| Caption | 12px | 12px | 400 | 1.5 |
| Button | 14px | 14px | 600 | 1.4 |

- Mỗi trang có một H1 chính; các section dùng H2/H3 theo thứ bậc, không chọn heading chỉ vì kích thước.
- Không cắt dấu tiếng Việt; không viết hoa toàn bộ đoạn dài. Nhãn ngắn có thể viết hoa nếu phù hợp.
- Giá và bộ đếm dùng `font-variant-numeric: tabular-nums` nếu hỗ trợ.
- Giá tiền hiển thị VND, ví dụ `95.000 ₫`; ngày giờ theo `vi-VN`, múi giờ `Asia/Ho_Chi_Minh`. Không tự thay đổi giá hoặc mốc thời gian API.
- Ưu tiên 16px cho trường nhập trên mobile để tăng khả năng đọc và hạn chế zoom tự động của một số trình duyệt.

## 4. Spacing, layout và kích thước

### 4.1. Spacing scale

Đơn vị cơ sở 4px: `4, 8, 12, 16, 20, 24, 32, 40, 48, 64px`. Dùng 8px giữa icon và label, 12–16px giữa trường liên quan, 16–24px giữa card, 48–64px giữa section desktop, 32–40px giữa section mobile. Khoảng cách cụ thể là mặc định, không ép nội dung dài vào chiều cao cố định.

### 4.2. Bootstrap grid

| Breakpoint | Viewport | Container Bootstrap 3 | Quy tắc |
|---|---|---|---|
| xs | < 768px | Fluid, padding trang 16px | Điều hướng thu gọn, nội dung một cột khi cần |
| sm | ≥ 768px | 750px | Hai cột cho vùng nội dung thích hợp |
| md | ≥ 992px | 970px | Bố cục desktop, booking summary cạnh nội dung |
| lg | ≥ 1200px | 1170px | Giới hạn chiều rộng nội dung |

Dùng lưới 12 cột, gutter mặc định 30px. Không tạo lưới breakpoint xung đột với Bootstrap 3. Các poster grid đề xuất: 2 cột mobile, 3 cột tablet, 4 cột desktop. Nếu màn hình quá hẹp, chuyển 1 cột để nội dung vẫn đọc được.

### 4.3. Kích thước và hình dạng

| Thành phần | Quy chuẩn |
|---|---|
| Header customer | 72px desktop, 56px mobile (chiều cao tối thiểu) |
| Sidebar admin | 240px; thu gọn 64px trên desktop nếu cần |
| Admin topbar | 64px |
| Admin content padding | 24px desktop, 16px mobile |
| Dashboard card | min-height 120px |
| Table row | min-height 48–56px |
| Card padding | 16–24px |
| Button radius | 6px |
| Input radius | 6px |
| Card radius | 10px |
| Modal radius | 12px |
| Poster | 2:3, object-fit: cover |
| Banner | 16:9 cho tài sản ảnh; hero có thể crop responsive |
| Icon thông thường | 16–24px, nhất quán một bộ icon |
| Touch target | ưu tiên ≥ 44×44px, đặc biệt mobile |

### 4.4. Hiệu ứng

Shadow card `0 4px 16px rgba(0,0,0,.15)`; giao diện admin có thể dùng viền thay shadow. Transition nhanh 150ms, thường 250ms, ưu tiên opacity/background. Không lạm dụng gradient, blur, parallax, animation. Hỗ trợ `prefers-reduced-motion`.

## 5. CSS design tokens

Tập trung token tại `assets/css/tokens.css` (đường dẫn tương đối từ htdocs). Các token dưới đây bảo toàn bảng màu của đặc tả gốc và bổ sung một số token accessibility, couple seat và admin để triển khai nhất quán.

```css
:root {
  --color-primary: #E50914;
  --color-primary-hover: #B20710;
  --color-secondary: #F5B942;
  --color-on-primary: #FFFFFF;
  --color-background: #0F1117;
  --color-surface: #191C24;
  --color-surface-elevated: #242833;
  --color-border: #343946;
  --color-control-border: #64748B;
  --color-text-primary: #F9FAFB;
  --color-text-secondary: #9CA3AF;
  --color-success: #22C55E;
  --color-warning: #F59E0B;
  --color-danger: #EF4444;
  --color-info: #3B82F6;
  --color-focus: #F5B942;
  --color-sidebar: #191C24;
  --color-sidebar-text: #F9FAFB;
  --seat-standard: #CBD5E1;
  --seat-vip: #F5B942;
  --seat-couple: #C4B5FD;
  --seat-selected: #E50914;
  --seat-held: #F59E0B;
  --seat-sold: #3F4652;
  --seat-unavailable: #191C24;
  --font-family: "Be Vietnam Pro", Arial, sans-serif;
  --font-display: 40px;
  --font-h1: 32px;
  --font-h2: 24px;
  --font-h3: 20px;
  --font-h4: 16px;
  --font-body: 14px;
  --font-caption: 12px;
  --line-height: 1.6;
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-5: 20px;
  --space-6: 24px;
  --space-8: 32px;
  --space-10: 40px;
  --space-12: 48px;
  --space-16: 64px;
  --radius-sm: 4px;
  --radius-md: 6px;
  --radius-lg: 10px;
  --radius-xl: 12px;
  --header-height: 72px;
  --button-height: 40px;
  --input-height: 44px;
  --touch-target: 44px;
  --sidebar-width: 240px;
  --sidebar-collapsed-width: 64px;
  --admin-topbar-height: 64px;
  --shadow-card: 0 4px 16px rgba(0,0,0,.15);
  --transition-fast: 150ms ease;
  --transition-normal: 250ms ease;
}
body.admin-theme {
  --color-background: #F4F6F9;
  --color-surface: #FFFFFF;
  --color-surface-elevated: #FFFFFF;
  --color-border: #E5E7EB;
  --color-text-primary: #111827;
  --color-text-secondary: #64748B;
  --color-success: #166534;
  --color-warning: #92400E;
  --color-danger: #B91C1C;
  --color-info: #1D4ED8;
  --color-focus: #1D4ED8;
}
@media (max-width: 767px) {
  :root {
    --font-display: 28px;
    --font-h1: 24px;
    --font-h2: 20px;
    --header-height: 56px;
  }
}
@media (prefers-reduced-motion: reduce) {
  :root {
    --transition-fast: 0ms;
    --transition-normal: 0ms;
  }
}
```

## 6. Component library

Các class dưới đây là tên đề xuất. Agent ưu tiên tái sử dụng cấu trúc hiện hữu, không đổi route hoặc hợp đồng API để khớp tên class.

### 6.1. Button

| Variant | Nền / viền / chữ | Công dụng |
|---|---|---|
| Primary | Primary / Primary / trắng | Đặt vé, tiếp tục, lưu |
| Secondary | Trong suốt / viền tương phản / chữ chính | Xem trailer, xem chi tiết |
| Tertiary | Surface Elevated / không viền hoặc viền nhẹ / chữ chính | Quay lại, hành động phụ |
| Danger | Danger tương phản phù hợp / chữ tương phản | Xóa dữ liệu khi được phép |
| Disabled | Border hoặc nền trung tính / chữ phụ | Hết vé, không đủ điều kiện |

Small 32px, medium 40px, large 48px; padding ngang lần lượt 12/16/24px. Trên mobile ưu tiên tối thiểu 44px. Icon cách chữ 8px. Trạng thái default, hover, focus-visible, active, disabled, loading. Nút loading giữ chiều rộng, có nhãn “Đang xử lý…”, ngăn gửi lặp; chỉ mở khóa khi request kết thúc hoặc đã xử lý timeout. Dùng `<button type="button">` cho hành động cục bộ, `type="submit"` cho form, `<a>` cho điều hướng. Không giả lập nút bằng div.

### 6.2. Form controls

- Input/select: min-height 44px; radius 6px; padding 12px; label đặt trên trường; khoảng cách label–input 8px.
- Textarea: min-height 96px, cho phép resize dọc.
- Checkbox/radio: label có thể nhấn, vùng tương tác đủ lớn; dùng native control khi có thể.
- Password: nút hiện/ẩn có tên truy cập, không thay đổi giá trị đã nhập.
- Required, help text, validation error, disabled, read-only, focus, loading phải phân biệt được.
- Dùng label `for` khớp `id`, `aria-describedby` cho help/error; lỗi trường dùng `aria-invalid` khi có lỗi.
- Không chỉ dùng placeholder thay label. Không xóa dữ liệu hợp lệ khi submit thất bại. Không ghi mật khẩu/token vào log.
- Client validation hỗ trợ UX; server/API là nguồn quyết định cuối cùng.

### 6.3. Movie card

Class gợi ý `.movie-card`. Poster 2:3, fallback cục bộ; card radius 10px, padding phần thông tin 16px. Thứ tự: poster → tên phim → thể loại/phân loại độ tuổi → thời lượng/trạng thái → CTA. Tên phim có thể giới hạn 2 dòng ở danh sách nhưng phải đọc được tên đầy đủ ở trang chi tiết. Phim sắp chiếu chưa mở bán chỉ hiện “Chi tiết”; nút đặt vé chỉ khi API cho phép. Không dùng rating tự tạo hoặc poster mẫu sai phim.

### 6.4. Cinema card và screening time

Cinema card: tên rạp, địa chỉ/khu vực có thật từ API, hành động xem lịch chiếu. Nhóm lịch theo ngày, rạp và định dạng nếu dữ liệu hỗ trợ. Screening button: giờ bắt đầu rõ ràng, metadata định dạng, min-height 44px, padding 12px, gap 8px. Default viền, selected đỏ, unavailable disabled kèm lý do. Không hiển thị trạng thái còn vé nếu API không cung cấp hoặc chưa xác minh được. Khi đổi phim/rạp/ngày, reset lựa chọn phụ thuộc và hủy/bỏ qua response cũ.

### 6.5. Seat selection

Seat map là thành phần nghiệp vụ trọng tâm. Hiển thị màn hình ở đầu sơ đồ, nhãn hàng, số ghế, lối đi theo dữ liệu thực tế, chú thích trạng thái và summary.

| Loại/trạng thái | Màu | Dấu hiệu bổ sung | Hành vi |
|---|---|---|---|
| Standard | `#CBD5E1` | Mã ghế | Chọn nếu available |
| VIP | `#F5B942` | Nhãn V trong chú giải hoặc accessible name | Chọn nếu available |
| Couple (nếu API hỗ trợ) | `#C4B5FD` | Nhãn đôi/biểu tượng | Chọn theo đơn vị API quy định |
| Selected | `#E50914` | Tick hoặc viền nổi, `aria-pressed=true` | Có thể bỏ chọn |
| Held | `#F59E0B` | Biểu tượng khóa/nhãn đang giữ | Không chọn nếu thuộc người khác |
| Sold | `#3F4652` | Dấu × hoặc nhãn đã bán | Không chọn |
| Unavailable | `#191C24` | Viền/hoa văn/nhãn không khả dụng | Không chọn |

- Seat type và availability là hai thuộc tính khác nhau; trạng thái khả dụng ưu tiên hơn màu loại ghế. Nếu là hold của chính khách hàng, hiển thị riêng theo thông tin API, không suy diễn quyền sở hữu.
- Desktop đề xuất seat cell 36–44px, gap 6–8px; mobile dùng vùng cuộn ngang riêng cho sơ đồ khi cần thay vì làm toàn trang overflow. Duy trì vị trí hàng và lối đi; không bọc hàng ghế tùy ý.
- Từng ghế có accessible name, ví dụ “D5, VIP, còn trống”; điều khiển chọn dùng button. Legend không chỉ có màu.
- Tối đa 8 ghế, thời hạn giữ mặc định 10 phút theo quyết định dự án trước đây; khi API/config hiện hành khác, lấy giá trị backend làm chuẩn và ghi rõ khác biệt. Không dùng timer phía trình duyệt để tự quyết định ghế hết hạn.
- Chọn ghế cục bộ chưa đồng nghĩa đã giữ. Sau request giữ ghế thành công, hiển thị hold thực tế và thời hạn do server trả về.
- Nếu HTTP 409 hoặc API báo xung đột: thông báo ghế vừa thay đổi, tải lại trạng thái, giữ các lựa chọn hợp lệ nếu có thể; không tự đặt ghế khác.
- Countdown tính từ mốc hết hạn server, đồng bộ lại khi tab được mở; hết hạn thì vô hiệu hóa CTA phù hợp và yêu cầu xác minh lại trạng thái. Không tự giải phóng ghế có thanh toán chưa xác định.
- Summary: phim, rạp, phòng, suất chiếu, mã ghế, số ghế, giá theo API. Giá minh họa trước khi hold phải được phân biệt với giá xác nhận.

### 6.6. Booking stepper

Bốn bước: **Suất chiếu → Chọn ghế → Thanh toán → Vé điện tử**. Bước đã hoàn thành có tick, bước hiện tại có `aria-current="step"`, bước chưa đến có nhãn rõ ràng. Không cho nhảy bước nếu chưa đủ điều kiện. Mobile có thể rút gọn nhãn nhưng vẫn hiển thị số bước. Khi quay lại phải bảo toàn hoặc xác minh hold theo quy tắc backend.

### 6.7. Booking summary và payment

Summary desktop đặt bên cạnh nội dung chính (gợi ý 8/4 cột), mobile đặt sau nội dung hoặc dùng CTA cố định không che nội dung. Hiển thị chi tiết ghế, đơn giá, tổng tiền từ API, hạn giữ ghế và nút tiếp tục. Không cộng thêm phụ phí ngoài hợp đồng API.

Thanh toán phải ghi rõ **“Thanh toán mô phỏng – không chuyển tiền thật”**. Không yêu cầu số thẻ hoặc thông tin ngân hàng thật. Trạng thái SUCCESS, PENDING, FAILED phải hiển thị theo API, không tự chuyển PENDING thành FAILED khi request timeout. Ngăn submit lặp; giữ idempotency key theo triển khai backend. Nếu chưa rõ kết quả, hướng dẫn kiểm tra lại trạng thái đơn thay vì trả tiền lần nữa.

### 6.8. Electronic ticket

Card vé có header thương hiệu đỏ, poster nhỏ 2:3, tên phim, rạp, phòng, ngày giờ, mã ghế, số tiền, trạng thái, mã đơn và mã vé. QR chỉ hiển thị khi hệ thống có giá trị vé thực tế hoặc cơ chế tạo QR được hỗ trợ; không dùng icon QR giả như mã quét hợp lệ. Một vé cho mỗi ghế theo quy tắc backend. Nếu email chưa gửi thành công, vẫn hiển thị vé đã phát hành hợp lệ và trạng thái email nếu API có trả về. Không lộ token, dữ liệu cá nhân không cần thiết hoặc vé của người khác. Print stylesheet nền sáng, chữ tối, giữ mã vé đọc được, bỏ navbar và CTA khi in.

### 6.9. Admin data table

Card nền trắng, heading, CTA thêm mới nếu có quyền, toolbar tìm kiếm/lọc, bảng, pagination. Hàng 48–56px tối thiểu; căn số tiền về phải; header cột rõ ràng. Dùng icon kèm nhãn hoặc accessible name cho sửa/xóa. Không tạo thao tác xóa nếu API không hỗ trợ. Mobile cho phép cuộn ngang trong vùng bảng có nhãn, không tràn toàn trang. Khi không có dữ liệu hiển thị empty state, không dựng bản ghi giả. Pagination phản ánh metadata API. Giữ bộ lọc khi chuyển trang; reset trang khi thay đổi bộ lọc.

### 6.10. Status, alert, modal và feedback

| Component | Quy chuẩn |
|---|---|
| Status label | Chữ + màu semantic; không dịch enum sai nghĩa |
| Alert | Heading ngắn, nội dung rõ, hành động khôi phục nếu có |
| Modal | Radius 12px, padding 24px, quản lý focus, Escape khi phù hợp, trả focus về nút mở |
| Confirmation | Nêu đối tượng và hậu quả, nút hủy dễ thấy, chỉ xác nhận thao tác thật sự có ảnh hưởng |
| Loading | Skeleton hoặc spinner nhẹ, `aria-busy`; không hiển thị số liệu giả |
| Empty | Giải thích chưa có dữ liệu, CTA phù hợp nếu có |
| Error | Thông báo tiếng Việt, retry khi phù hợp; không lộ SQL/stack trace/token |
| Pagination | Nút trước/sau, trang hiện tại, disabled đúng điều kiện |
| Breadcrumb | Phản ánh vị trí thực tế, dùng nav có nhãn |

Phân biệt lỗi validation, chưa đăng nhập, không đủ quyền, không tìm thấy, xung đột ghế, rate limit và lỗi máy chủ theo response thực tế. Không tự động retry request ghi nếu chưa có cơ chế idempotency phù hợp.

## 7. Layout và điều hướng

### 7.1. Customer shell

Header: logo chữ Cinema Booking (tên thương hiệu đề xuất, giữ tên hiện có nếu đã chốt), menu Trang chủ / Phim / Rạp / Lịch chiếu / Quy định, khu vực đăng nhập hoặc tài khoản. Chỉ hiện liên kết hợp lệ và phù hợp vai trò. Mobile sử dụng navbar collapse Bootstrap 3, trạng thái mở/đóng và focus rõ ràng. Footer chứa thông tin dự án, các liên kết đang có; không tạo thông tin liên hệ hoặc chính sách thương mại giả.

Trang chủ theo thứ tự: header → hero → đặt vé nhanh → phim đang chiếu → phim sắp chiếu → rạp chiếu phim → footer. Hero sử dụng phim nổi bật hợp lệ từ API; nếu API không có trường nổi bật, chọn theo quy tắc ổn định từ danh sách đang chiếu hoặc dùng banner thương hiệu trung tính. Không tự tạo API mới cho banner. CTA đặt vé chỉ mở khi có suất phù hợp.

```text
+-----------------------------------------------------------+
| LOGO      Trang chủ | Phim | Rạp | Lịch chiếu    Tài khoản |
+-----------------------------------------------------------+
| HERO: Tên phim, metadata, mô tả ngắn    [Ảnh phim]          |
| [Đặt vé] [Trailer nếu có]                                 |
+-----------------------------------------------------------+
| Đặt vé nhanh: [Phim] [Rạp] [Suất chiếu] [Đặt ngay]          |
+-----------------------------------------------------------+
| Phim đang chiếu                                           |
| [Poster + CTA] [Poster + CTA] [Poster + CTA] [Poster + CTA] |
| Phim sắp chiếu                                            |
| [Poster + Chi tiết] ...                                   |
| Rạp chiếu phim                                            |
+-----------------------------------------------------------+
| Footer                                                    |
+-----------------------------------------------------------+
```

### 7.2. Admin shell

Sidebar tối 240px, topbar sáng 64px, nền workspace `#F4F6F9`. Nội dung có tiêu đề trang, breadcrumb khi cần, action chính, vùng dữ liệu. Trên mobile sidebar chuyển thành menu thu gọn có thể đóng bằng bàn phím; không giữ sidebar cố định làm hẹp workspace.

```text
+----------------+------------------------------------------+
| CINEMA BOOKING | Topbar / Breadcrumb / Tài khoản          |
| Tổng quan      +------------------------------------------+
| Người dùng     | Tổng quan                                |
| Phim           | [Phim] [Rạp] [Suất chiếu] [Đơn vé]         |
| Thể loại       |                                          |
| Rạp chiếu      | Đơn gần đây (nếu API hỗ trợ)              |
| Phòng và ghế   | [Tìm kiếm] [Bộ lọc]                       |
| Suất chiếu     | +--------------------------------------+ |
| Giá vé         | | Bảng dữ liệu thực tế                  | |
| Đơn và vé      | +--------------------------------------+ |
| Quy định       | [Phân trang]                             |
+----------------+------------------------------------------+
```

Chỉ hiển thị số liệu dashboard có nguồn API thực tế; nếu không có endpoint thống kê, dùng liên kết quản lý hoặc thông tin hiện có, không tạo số liệu giả. STAFF chỉ thấy và thao tác trong phạm vi rạp được backend cấp quyền. Ẩn menu không thay thế kiểm tra quyền trên server.

## 8. Danh mục màn hình và đặc tả

Các mã C/A dùng cho kiểm kê thiết kế, không phải route mới hay task ID roadmap. Đối chiếu route thực tế trước khi triển khai; màn hình có thể kết hợp nhiều chức năng trong cùng trang nếu kiến trúc hiện tại phù hợp.

### 8.1. Customer screens

| Mã | Màn hình | Thành phần và hành động chính | Trạng thái cần có |
|---|---|---|---|
| C01 | Trang chủ | Hero, quick booking, movie grid, cinema list | Loading từng vùng, API lỗi, không có phim |
| C02 | Danh sách phim | Tabs đang/sắp chiếu, search, thể loại, card, phân trang | Không kết quả, filter active, ảnh lỗi |
| C03 | Chi tiết phim | Poster, tên, metadata, mô tả, trailer, CTA đặt vé | Phim không tồn tại/ẩn, chưa mở bán |
| C04 | Danh sách rạp | Chọn tỉnh, cinema cards | Chưa chọn tỉnh, không có rạp, lỗi |
| C05 | Chi tiết rạp | Thông tin rạp, ngày, phim và suất | Không có suất, suất không mở bán |
| C06 | Đăng nhập | Email, mật khẩu, hiện/ẩn, quên mật khẩu | Sai thông tin, chưa xác minh, rate limit |
| C07 | Đăng ký | Form theo API, hướng dẫn xác minh email | Validation, email đã tồn tại, gửi thành công |
| C08 | Khôi phục mật khẩu | Yêu cầu email, đặt lại bằng link | Link hết hạn/đã dùng, phản hồi trung tính |
| C09 | Hồ sơ | Thông tin cá nhân, đổi mật khẩu/email nếu có | Read-only/loading, xác minh lại email |
| C10 | Chọn suất chiếu | Phim/rạp/ngày, nhóm giờ chiếu, stepper | Hết suất, không còn khả dụng |
| C11 | Chọn ghế | Seat map, legend, summary, hold | Xung đột, hết hạn, giới hạn số ghế |
| C12 | Xác nhận đặt vé | Thông tin đơn, ghế, giá, liên hệ, CTA | Hold hết hạn, giá thay đổi, submit lỗi |
| C13 | Thanh toán mô phỏng | Tổng tiền, trạng thái, nút xác nhận | Processing, pending, success, failed |
| C14 | Kết quả thanh toán | Thông báo trạng thái, kiểm tra đơn, CTA phù hợp | Không xác định, retry an toàn |
| C15 | Vé điện tử | Ticket card, mã vé, QR nếu có, in vé | Vé chưa phát hành, không có quyền |
| C16 | Lịch sử đặt vé | Danh sách đơn, trạng thái, chi tiết, phân trang | Không có đơn, lỗi tải, loading |
| C17 | Quy định rạp | Nội dung quy định từ API, nhóm theo phạm vi | Không có nội dung, lỗi tải |

### 8.2. Admin screens

| Mã | Màn hình | Nội dung | Hành động theo quyền/API |
|---|---|---|---|
| A01 | Dashboard | Số liệu có nguồn, liên kết quản lý, đơn gần đây nếu có | Xem chi tiết |
| A02 | Người dùng | Danh sách, role, trạng thái, phạm vi rạp | Tìm/lọc, chỉnh sửa được phép |
| A03 | Phim | Poster, tên, thể loại, thời lượng, ngày, công bố | Thêm/sửa/ẩn theo API |
| A04 | Thể loại | Tên, mã, liên kết phim nếu có | CRUD theo ràng buộc |
| A05 | Rạp | Tỉnh, tên, địa chỉ, trạng thái | CRUD theo quyền |
| A06 | Phòng chiếu | Rạp, phòng, thông tin sức chứa nếu có | CRUD, chọn rạp |
| A07 | Ghế và loại ghế | Phòng, hàng, số ghế, loại | Quản lý theo API, không tự đổi ghế đã bán |
| A08 | Suất chiếu | Phim, phòng, thời gian, trạng thái | Thêm/sửa, báo lỗi trùng lịch |
| A09 | Giá vé | Giá cơ bản, loại ghế hoặc giá theo suất | Cập nhật theo cơ chế hiện hữu |
| A10 | Đơn đặt vé | Mã đơn, thời gian, số tiền, trạng thái | Lọc, xem chi tiết; không tùy ý xác nhận tiền |
| A11 | Vé điện tử | Mã vé, đơn, phim, suất, ghế, trạng thái | Xem/lọc, không phát hành tùy tiện |
| A12 | Quy định | Tiêu đề, nội dung, phạm vi, trạng thái | CRUD theo API |

### 8.3. Luồng điều hướng chính

```mermaid
flowchart TD
    H[Trang chủ] --> M[Danh sách phim]
    H --> C[Danh sách rạp]
    M --> D[Chi tiết phim]
    C --> S[Chọn suất chiếu]
    D --> S
    S --> A{Đã xác thực theo yêu cầu API?}
    A -->|Chưa| L[Đăng nhập hoặc đăng ký]
    L --> S
    A -->|Có| E[Chọn và giữ ghế]
    E --> B[Xác nhận đơn]
    B --> P[Thanh toán mô phỏng]
    P --> R{Trạng thái API}
    R -->|SUCCESS| T[Vé điện tử]
    R -->|PENDING| W[Kiểm tra trạng thái đơn]
    R -->|FAILED| F[Hiển thị lỗi và hướng xử lý]
    T --> Y[Lịch sử đặt vé]
```

Đây là sơ đồ UX khái niệm, không thay thế state machine nghiệp vụ. Không áp đặt thứ tự xác thực khác hợp đồng hiện tại. Link quay lại sau đăng nhập phải là đường dẫn nội bộ hợp lệ, tránh open redirect.

## 9. Responsive và accessibility

| Viewport kiểm thử | Kết quả mong muốn |
|---|---|
| 360px | Không tràn trang; menu thu gọn; form một cột; seat map cuộn riêng |
| 390px | Card, CTA, giá và mã ghế dễ đọc; không che nội dung bởi footer/CTA sticky |
| 768px | Grid tablet; toolbar có thể xuống dòng; booking summary thích ứng |
| 1024px | Nội dung và sidebar không chồng lấn; bảng có vùng cuộn khi cần |
| 1440px | Container 1170px cho customer; admin sử dụng workspace hợp lý |

- HTML `lang="vi"`, heading semantic, landmark header/nav/main/footer, skip link đến nội dung chính.
- Tất cả hành động thực hiện được bằng bàn phím; focus không bị che và thứ tự tab hợp lý.
- Icon trang trí dùng `aria-hidden`; nút icon có tên truy cập. Poster có alt phù hợp; ảnh trang trí alt rỗng.
- Thông báo trạng thái động dùng `role="status"` hoặc live region thích hợp; lỗi quan trọng dùng thông báo có thể nhận biết. Không đọc countdown mỗi giây qua screen reader.
- Modal quản lý focus và đóng hợp lý; không khóa bàn phím ngoài modal khi modal đã đóng.
- Kiểm tra zoom 200%, nội dung dài, tên phim tiếng Việt, lỗi API, ảnh tải thất bại và kết nối chậm.
- Hỗ trợ reduced motion; không autoplay trailer có âm thanh; không bắt buộc carousel tự chạy.
- Kiểm tra tương phản cho chữ, nút, trạng thái và focus; mục tiêu AA không đồng nghĩa đã chứng nhận tuân thủ.

## 10. Dữ liệu, an toàn và hiệu năng giao diện

- API là nguồn dữ liệu duy nhất cho phim, rạp, suất, ghế, giá, đơn, payment và ticket. Không dùng fallback là dữ liệu nghiệp vụ giả; fallback ảnh được phép.
- Mọi nội dung động phải escape theo ngữ cảnh HTML/attribute/JavaScript; không render HTML từ API chưa được xử lý an toàn. Không cho URL ảnh/trailer có scheme nguy hiểm; giữ cơ chế proxy allowlist hiện có.
- Bảo toàn PHP session, CSRF, Bearer token phía server và kiểm tra quyền backend. Không đưa token vào localStorage, URL, DOM hay log trình duyệt.
- Không cache các trang tài khoản, đặt vé hoặc dữ liệu riêng tư ngoài quy tắc bảo mật hiện hữu. Không lộ stack trace và lỗi SQL cho khách hàng.
- Poster có kích thước khai báo để giảm layout shift; lazy-load ảnh ngoài viewport, ưu tiên ảnh hero. Dùng fallback local. Không tải font hoặc icon từ nhiều CDN không cần thiết.
- Tránh polling quá dày; chỉ refresh trạng thái khi cần và theo hợp đồng API. Hủy hoặc bỏ qua response lỗi thời khi người dùng thay đổi filter.
- Tận dụng Bootstrap 3 và jQuery đã có, không chỉnh trực tiếp vendor files. Không bổ sung npm, React, Vue, Tailwind, Bootstrap 5, build pipeline hoặc dịch vụ ngoài phạm vi.

## 11. Tổ chức mã nguồn và triển khai InfinityFree

Giữ `src/frontend/htdocs/` là thư mục mã nguồn website duy nhất; không tạo thêm `src/deploy/`, bản build hoặc bản sao frontend. Cấu trúc sau là gợi ý, điều chỉnh theo mã nguồn thực tế:

```text
src/frontend/
├── htdocs/
│   ├── .htaccess
│   ├── index.php
│   ├── api.php
│   ├── bootstrap.php
│   ├── config/
│   ├── lib/
│   ├── layouts/
│   ├── pages/
│   ├── components/
│   └── assets/
│       ├── css/
│       │   ├── tokens.css
│       │   ├── base.css
│       │   ├── layout.css
│       │   ├── components.css
│       │   ├── customer.css
│       │   ├── admin.css
│       │   └── responsive.css
│       ├── js/
│       ├── img/
│       └── vendor/
└── tests/
```

Thứ tự CSS: Bootstrap vendor → tokens → base → layout → components → theme/page → responsive. Có thể gộp file nhỏ để tránh quá nhiều request; token phải tập trung một nơi. Scope theme bằng `body.admin-theme` và customer tương ứng, tránh rò rỉ style từ sidebar sang giao diện khách hàng. Đặt class theo chức năng, ví dụ `.movie-card`, `.booking-stepper`, `.seat-map`, `.admin-table`; hạn chế inline CSS và `!important`.

### 11.1. CSS minh họa triển khai

```css
body {
  background: var(--color-background);
  color: var(--color-text-primary);
  font: var(--font-body)/var(--line-height) var(--font-family);
}
.btn-cinema-primary {
  min-height: var(--button-height);
  padding: 8px 16px;
  border: 1px solid var(--color-primary);
  border-radius: var(--radius-md);
  background: var(--color-primary);
  color: var(--color-on-primary);
  font-weight: 600;
}
.btn-cinema-primary:hover {
  background: var(--color-primary-hover);
  border-color: var(--color-primary-hover);
  color: var(--color-on-primary);
}
.btn-cinema-primary:focus-visible,
.seat-button:focus-visible,
.form-control:focus-visible {
  outline: 2px solid var(--color-focus);
  outline-offset: 2px;
}
.movie-card {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  overflow: hidden;
}
.movie-card__poster {
  display: block;
  width: 100%;
  aspect-ratio: 2 / 3;
  object-fit: cover;
}
.seat-map-scroll, .admin-table-scroll {
  max-width: 100%;
  overflow-x: auto;
}
@media (max-width: 767px) {
  .btn-cinema-primary { min-height: var(--touch-target); }
  .form-control { font-size: 16px; }
}
```

Ví dụ trên là mẫu khởi đầu, không phải bản vá đã kiểm thử. Agent cần thích ứng với Bootstrap 3, trình duyệt mục tiêu và markup hiện có. Không thay thế native focus khi chưa cung cấp focus indicator tương đương.

### 11.2. Quy tắc hosting

- Toàn bộ runtime frontend nằm trong `src/frontend/htdocs/`; tests nằm ngoài document root.
- Chỉ sao chép **nội dung bên trong** htdocs lên htdocs của InfinityFree, gồm cả `.htaccess`, không tạo `htdocs/htdocs/`.
- Cấu hình URL Render trong một file frontend hiện hữu, không lưu mật khẩu PostgreSQL, Google OAuth secret/refresh token hoặc backend `.env` trong document root.
- Bảo vệ config, lib, pages, layouts, components và bootstrap nội bộ khỏi truy cập HTTP trực tiếp; PHP include vẫn phải hoạt động. Kiểm tra thực tế trên Apache/InfinityFree trước nghiệm thu.
- Không đưa backend, migration, seeds, test, backup, log nhạy cảm hoặc credential JSON lên frontend hosting.

## 12. Kế hoạch áp dụng cho Agent

1. Kiểm kê route, template, layout, CSS, JS, API client và test hiện tại; lập bảng màn hình C01–C17/A01–A12 đối chiếu thực tế.
2. Tạo token và base styles; thiết lập hai theme; chuẩn hóa header, footer, sidebar và form.
3. Áp dụng component thư viện cho homepage, movie/cinema/screening pages và tài khoản.
4. Hoàn thiện UX booking: seat map, hold countdown, summary, payment, tickets, history. Bảo toàn logic backend.
5. Áp dụng admin shell, bảng dữ liệu, filter, form và trạng thái theo quyền.
6. Kiểm tra responsive, keyboard, contrast, loading/error/empty, tài nguyên tĩnh và hồi quy nghiệp vụ.
7. Cập nhật tài liệu, giữ toàn bộ frontend trong htdocs; xác minh hosting khi có quyền truy cập.

Không yêu cầu triển khai một hệ thống nghiệp vụ mới để minh họa thiết kế. Nếu endpoint hoặc dữ liệu không tồn tại, ghi rõ giới hạn, sử dụng UI phù hợp với chức năng đã có. Các thay đổi nghiệp vụ ngoài phạm vi cần phê duyệt riêng.

## 13. Checklist nghiệm thu

### 13.1. Visual và UX

- [ ] Màu, chữ, khoảng cách, radius và button nhất quán với token.
- [ ] Customer dark theme, admin light theme; sidebar admin tối.
- [ ] Homepage, poster, chi tiết phim và lịch chiếu có phân cấp rõ ràng.
- [ ] Không còn inline style trùng lặp không cần thiết hoặc CSS xung đột.
- [ ] Tất cả màn hình hiện có được rà soát theo danh mục C/A.
- [ ] Responsive ở 360, 390, 768, 1024, 1440px; không tràn toàn trang.
- [ ] Keyboard, visible focus, labels, alt text, tương phản và giảm chuyển động được kiểm tra.
- [ ] Loading, empty, error, disabled, success và validation có trạng thái rõ.

### 13.2. Booking và quản trị

- [ ] Phim/rạp/suất/ghế/giá lấy từ API, không dùng dữ liệu nghiệp vụ giả.
- [ ] Chọn ghế theo trạng thái thực tế, có legend và nhận biết ngoài màu.
- [ ] Hold countdown dựa trên server; xử lý hết hạn và xung đột.
- [ ] Thanh toán ghi rõ mô phỏng, ngăn gửi lặp; PENDING không bị hiểu sai.
- [ ] Vé và lịch sử hiển thị đúng chủ sở hữu, QR hợp lệ nếu hỗ trợ.
- [ ] Admin CRUD và xem đơn/vé đúng phạm vi quyền; không hiển thị thống kê giả.
- [ ] Kiểm thử hồi quy tài khoản, đặt vé, thanh toán, vé, quản trị.

### 13.3. Kỹ thuật và hosting

- [ ] PHP lint, frontend smoke và security suite chạy lại; ghi kết quả thật.
- [ ] Tài nguyên Bootstrap/jQuery/font/ảnh tải đúng, routing và PHP include hoạt động.
- [ ] Không thay đổi schema, API contract hoặc business logic ngoài bản sửa lỗi được phép.
- [ ] Không có secret hoặc private file trong htdocs; kiểm tra HTTP access restrictions.
- [ ] Upload trực tiếp htdocs, không cần build hay sao chép trung gian.
- [ ] Nếu đã deploy, xác minh HTTPS, API Render và E2E trên InfinityFree.

## 14. Deliverables và báo cáo

- Website khách hàng và quản trị được áp dụng design system trong mã nguồn hiện hữu.
- Bộ CSS token và reusable components.
- Tệp `src/docs/design/DESIGN-SYSTEM.md` là đặc tả duy nhất, đồng bộ với code; không tạo nhiều bản trùng lặp.
- Cập nhật `INFINITYFREE.md` nếu thay đổi đường dẫn hoặc hướng dẫn cấu hình.
- Báo cáo ngắn bằng tiếng Việt: màn hình đã áp dụng, file thay đổi, kiểm thử, ảnh minh chứng (nếu có), giới hạn và thao tác thủ công còn lại.

Ảnh minh chứng đề xuất cho Chương 3: trang chủ desktop/mobile, chi tiết phim, lịch chiếu, chọn ghế, thanh toán mô phỏng, vé điện tử, lịch sử, dashboard và bảng quản trị. Chỉ chụp dữ liệu thử nghiệm phù hợp, che thông tin cá nhân và token. Không ghi đã kiểm thử hoặc đã deploy nếu chưa thực hiện.

## 15. Ghi chú về nguồn và quyết định bổ sung

Tài liệu chuyển thể hệ thống thiết kế Phần II đã đề xuất trong cuộc trao đổi: giữ phong cách, hai theme, bảng màu, Be Vietnam Pro, spacing, breakpoints, component và danh mục màn hình. Các quy định chi tiết về accessibility, couple seat màu tím nhạt, trạng thái tương tác, responsive, tổ chức CSS, kiểm thử và hosting là phần mở rộng đề xuất để Agent triển khai nhất quán. Không có ảnh tham khảo web nhúng trong Markdown; wireframe văn bản và Mermaid được dùng để dễ đọc, chỉnh sửa và quản lý trong Git. Chưa kiểm tra trực tiếp mã nguồn phiên bản mới nhất, nên đường dẫn CSS, tên class và cách ánh xạ màn hình cần được Agent xác minh trước khi áp dụng.
