# Hướng Dẫn Sử Dụng Stable Diffusion Trong Ứng Dụng "Gương Soi Tương Lai"

## Giới Thiệu

Ứng dụng "Gương Soi Tương Lai" đã được nâng cấp để sử dụng Stable Diffusion - một mô hình AI tiên tiến giúp tạo ra hình ảnh chân thực về tác động của ma túy, rượu bia và thuốc lá lên khuôn mặt qua thời gian.

## Cách Sử Dụng

### 1. Yêu Cầu Cài Đặt

Để sử dụng tính năng Stable Diffusion, bạn có thể chọn một trong các phương pháp sau:

#### A. Sử dụng API Cloud (khuyến nghị cho người dùng)
- Không cần cài đặt thêm
- Yêu cầu API key (Hugging Face hoặc Replicate)

#### B. Sử dụng Stable Diffusion WebUI cục bộ (dành cho nhà phát triển)
- Cài đặt [Stable Diffusion WebUI](https://github.com/AUTOMATIC1111/stable-diffusion-webui)
- Kích hoạt API trong Web UI bằng cách thêm cờ `--api` khi khởi động
- Chạy WebUI trên localhost:7860

### 2. Cấu Hình API Key

Đối với API Cloud, bạn cần thêm API key vào ứng dụng:

```javascript
// Trong Console hoặc trong mã nguồn
const transformer = new AIFaceTransformer();
transformer.initialize('YOUR_API_KEY_HERE');
```

### 3. Cấu Trúc Thư Mục Mô Hình

Nếu bạn muốn sử dụng mô hình cục bộ, bạn cần đảm bảo cấu trúc thư mục như sau:

```
/models
  /stable-diffusion
    /realistic-vision-v5
      - model.ckpt
      - config.yaml
```

## Quy Trình Xử Lý

Khi người dùng tải lên hình ảnh, ứng dụng sẽ:

1. Phát hiện khuôn mặt trong ảnh
2. Chuẩn bị prompt phù hợp với hiệu ứng và thời gian được chọn
3. Thử kết nối với các API theo thứ tự ưu tiên:
   - GitHub Stable Diffusion API
   - Hugging Face API
   - Replicate API
   - Mô hình Stable Diffusion cục bộ
4. Hiển thị kết quả biến đổi
5. Fallback sang CSS filters nếu tất cả phương pháp AI thất bại

## Lưu Ý An Toàn

- Tất cả hình ảnh được xử lý cục bộ hoặc qua API bảo mật
- Không lưu trữ dữ liệu hình ảnh người dùng sau khi xử lý
- Đảm bảo thông tin cá nhân không bị rò rỉ

## Hạn Chế

- Kết quả có thể không hoàn hảo vì phụ thuộc vào chất lượng mô hình AI
- Yêu cầu kết nối internet tốt khi sử dụng API cloud
- Cần GPU mạnh nếu chạy mô hình cục bộ

## Liên Hệ Hỗ Trợ

Nếu bạn gặp vấn đề khi sử dụng tính năng này, vui lòng liên hệ:
- Email: support@vicongdongkhoemanh.org
- Website: [vicongdongkhoemanh.org](https://vicongdongkhoemanh.org) 