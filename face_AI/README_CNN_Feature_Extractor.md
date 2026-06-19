# CNN Feature Extractor cho Face AI

## Giới thiệu

CNN Feature Extractor là một module sử dụng Mạng nơ-ron tích chập (Convolutional Neural Network) để phân tích và trích xuất các đặc trưng lão hóa và tổn thương mô từ khuôn mặt. Module này giúp mô phỏng tác động của ma túy, rượu bia, thuốc lá đối với cơ thể người theo thời gian một cách chính xác hơn.

## Tính năng chính

### 1. Phân tích đặc trưng lão hóa chung
- **Nếp nhăn**: Phát hiện và đánh giá mức độ nếp nhăn trên khuôn mặt
- **Da chảy xệ**: Đánh giá độ đàn hồi và độ săn chắc của da
- **Đốm nâu/đốm tuổi**: Phát hiện các vết đốm do lão hóa
- **Kết cấu da**: Phân tích độ thô ráp, mịn màng của da
- **Lỗ chân lông**: Đánh giá kích thước lỗ chân lông

### 2. Phân tích tổn thương do ma túy
- **Vết loét trên mặt**: Đếm số lượng và đánh giá mức độ nghiêm trọng
- **Má hóp**: Đo lường mức độ teo cơ mặt
- **Răng hư hỏng**: Đánh giá tình trạng răng miệng
- **Da nhợt nhạt**: Phân tích màu sắc da bất thường
- **Quầng thâm mắt**: Đánh giá mức độ thâm quầng

### 3. Phân tích tổn thương do rượu
- **Mũi đỏ (rhinophyma)**: Phát hiện và đánh giá mức độ
- **Mạch máu nổi**: Đếm và phân tích mạch máu spider
- **Sưng phù mặt**: Đo lường độ phù nề
- **Vàng da/mắt**: Phát hiện dấu hiệu tổn thương gan
- **Mao mạch vỡ**: Phân tích tình trạng mạch máu

### 4. Phân tích tổn thương do thuốc lá
- **Nếp nhăn quanh miệng**: Đếm số lượng và độ sâu
- **Răng ố vàng**: Đánh giá mức độ ố vàng
- **Da xỉn màu**: Phân tích độ sáng và màu sắc da
- **Da như da thuộc**: Đánh giá kết cấu da
- **Môi thâm**: Phát hiện sự thay đổi màu môi

## Cách hoạt động

### 1. Kiến trúc CNN
```javascript
// Input layer - ảnh 224x224 với 3 kênh màu
Conv2D(32 filters, 3x3) -> ReLU -> MaxPool(2x2)
Conv2D(64 filters, 3x3) -> ReLU -> MaxPool(2x2)  
Conv2D(128 filters, 3x3) -> ReLU -> MaxPool(2x2)
Flatten -> Dropout(0.5) -> Dense(256) -> Dense(output_features)
```

### 2. Quy trình xử lý
1. **Tiền xử lý ảnh**: Resize về 224x224, normalize về [0,1]
2. **Trích xuất đặc trưng**: Sử dụng CNN để phát hiện các pattern
3. **Phân tích màu sắc và texture**: Tính toán các chỉ số cơ bản
4. **Tạo feature vector**: Kết hợp các đặc trưng thành vector
5. **Tính điểm tổn thương**: Đánh giá mức độ nghiêm trọng
6. **Tạo báo cáo**: Xuất báo cáo chi tiết với các khuyến nghị

### 3. Trọng số theo thời gian
- **5 năm**: 0.3 (tổn thương nhẹ)
- **10 năm**: 0.6 (tổn thương trung bình)
- **15 năm**: 0.8 (tổn thương nặng)
- **20 năm**: 1.0 (tổn thương rất nặng)

## Tích hợp với AI Face Transformer

CNN Feature Extractor được tích hợp chặt chẽ với AIFaceTransformer để:

1. **Tăng cường prompt**: Thêm chi tiết cụ thể về tổn thương vào prompt gửi đến AI
2. **Tạo visual indicators**: Chỉ định vùng cần tập trung biến đổi
3. **Kiểm soát intensity**: Điều chỉnh mức độ biến đổi dựa trên phân tích

### Ví dụ tăng cường prompt:
```
Prompt gốc: "realistic portrait showing drug effects after 10 years"

Prompt sau khi tăng cường: "realistic portrait showing drug effects after 10 years, 
12 visible facial sores and lesions, severe muscle wasting in cheeks (85% atrophy), 
extremely pale and unhealthy skin tone, prominent wrinkles on forehead and around eyes"
```

## Báo cáo phân tích

### Cấu trúc báo cáo:
- **Summary**: Tóm tắt tình trạng tổng thể
- **Details**: Chi tiết từng loại tổn thương
- **Recommendations**: Khuyến nghị y tế
- **Visual Indicators**: Chỉ báo cho việc render

### Ví dụ báo cáo:
```
Summary: Sau 10 năm sử dụng ma túy, khuôn mặt cho thấy dấu hiệu tổn thương nặng.

Details:
- Vết loét trên mặt: 12 vết, mức độ nghiêm trọng
- Má hóp: mức độ rất nghiêm trọng
- Nếp nhăn: đáng kể
- Kết cấu da: nghiêm trọng

Visual Indicators:
- Nếp nhăn (75%) - Vùng: trán, khóe mắt, miệng
- Vết loét: 12 vết - Vùng: má, trán, cằm
```

## Cách sử dụng

### 1. Khởi tạo
```javascript
const cnnExtractor = new CNNFeatureExtractor();
await cnnExtractor.initialize();
```

### 2. Trích xuất đặc trưng
```javascript
const features = await cnnExtractor.extractFeatures(imageElement, 'drug-effects', 10);
```

### 3. Tạo báo cáo
```javascript
const report = cnnExtractor.generateDamageReport(features, 'drug-effects', 10);
console.log(report.summary);
```

## Yêu cầu hệ thống

- TensorFlow.js 1.7.4 trở lên
- Face-api.js 0.22.1
- Trình duyệt hỗ trợ WebGL

## Hạn chế và phát triển tương lai

### Hạn chế hiện tại:
- Model chưa được train với dữ liệu thực (sử dụng rule-based simulation)
- Chỉ hỗ trợ ảnh 2D
- Độ chính xác phụ thuộc vào chất lượng ảnh đầu vào

### Kế hoạch phát triển:
1. Thu thập dataset y tế để train model thực
2. Tích hợp 3D face reconstruction
3. Thêm phân tích video real-time
4. Mở rộng cho các loại chất gây nghiện khác
5. Tạo mobile app với TensorFlow Lite

## Lưu ý y tế

Đây là công cụ mô phỏng cho mục đích giáo dục và phòng chống tệ nạn xã hội. Kết quả không thay thế cho chẩn đoán y tế chuyên nghiệp. Nếu bạn hoặc người thân có vấn đề về sử dụng chất gây nghiện, vui lòng tìm kiếm sự giúp đỡ từ các chuyên gia y tế. 