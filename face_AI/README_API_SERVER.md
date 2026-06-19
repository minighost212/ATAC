# Hướng dẫn khắc phục lỗi "Failed to fetch" trong Face AI

## Nguyên nhân của lỗi

Lỗi "Failed to fetch" xảy ra khi ứng dụng web không thể kết nối trực tiếp đến các API như Replicate và Hugging Face do các hạn chế CORS (Cross-Origin Resource Sharing) hoặc các vấn đề về bảo mật.

## Giải pháp

Chúng ta đã tạo một server trung gian (proxy server) để giải quyết vấn đề này. Server này sẽ nhận các yêu cầu từ ứng dụng web và chuyển tiếp chúng đến các API, sau đó trả kết quả về cho ứng dụng web.

## Cài đặt và khởi động server

1. **Cài đặt Node.js**: Tải và cài đặt Node.js từ [nodejs.org](https://nodejs.org/)

2. **Cài đặt các thư viện cần thiết**:
   ```bash
   cd server
   npm install
   ```

3. **Tạo file .env trong thư mục server**:
   Tạo file có tên `.env` với nội dung sau:
   ```
   PORT=3000
   REPLICATE_API_TOKEN=r8_your_replicate_api_key_here
   HUGGINGFACE_API_TOKEN=hf_your_huggingface_api_key_here
   ```
   Thay thế `your_replicate_api_key_here` và `your_huggingface_api_key_here` bằng API key thật của bạn.

4. **Khởi động server**:
   ```bash
   cd server
   node server.js
   ```
   Bạn sẽ thấy thông báo: `Server đang chạy tại http://localhost:3000`

## Sử dụng ứng dụng Face AI

1. **Đảm bảo server đang chạy** trước khi mở ứng dụng Face AI

2. **Mở ứng dụng Face AI** trong trình duyệt web

3. **Nhập API key** (nếu có) và sử dụng ứng dụng như bình thường

## Xử lý sự cố

Nếu vẫn gặp lỗi "Failed to fetch":

1. **Kiểm tra server**: Đảm bảo server đang chạy và không có lỗi trong terminal
2. **Kiểm tra cổng**: Đảm bảo cổng 3000 không bị chặn hoặc đang được sử dụng bởi ứng dụng khác
3. **Kiểm tra API key**: Đảm bảo API key trong file .env và trong ứng dụng là hợp lệ
4. **Kiểm tra console**: Xem thông báo lỗi chi tiết trong Console của trình duyệt (F12)

## Phát triển nâng cao

- Bạn có thể chỉnh sửa file `server/server.js` để thêm các tính năng mới
- Chỉnh sửa cấu hình CORS trong biến `corsOptions` nếu cần thiết
- Thêm xác thực hoặc giới hạn tốc độ gọi API nếu cần

---

© 2024 Face AI Project 