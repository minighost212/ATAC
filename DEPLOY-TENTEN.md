# 🚀 Hướng dẫn Deploy K91 lên Hosting Tenten

## 📋 Tổng quan

Hướng dẫn này sẽ giúp bạn deploy ứng dụng K91 lên hosting Tenten với auto-start cho các server AI.

## 🎯 Tính năng chính

- ✅ Tự động khởi động các server khi truy cập website
- ✅ Auto-restart khi server crash
- ✅ Monitoring dashboard để theo dõi trạng thái
- ✅ Health check tự động
- ✅ Logs tập trung
- ✅ Tương thích hosting shared (Tenten)

## 📁 Cấu trúc files mới

```
k91/
├── html/
│   ├── index.html (đã được tích hợp auto-start)
│   ├── auto-start-servers.php (PHP API để quản lý server)
│   ├── server-monitor.html (Dashboard theo dõi)
│   ├── .htaccess (Cấu hình Apache)
│   └── js/
├── config/
│   └── production.js (Cấu hình production)
├── logs/ (Sẽ tự tạo)
├── pids/ (Sẽ tự tạo)
├── process-manager.js (Process manager cho VPS)
└── env-example.txt (Template biến môi trường)
```

## 🎯 Bước 1: Chuẩn bị hosting Tenten

### 1.1. Yêu cầu hosting

- PHP >= 7.4
- Node.js (nếu hosting hỗ trợ)
- Python (nếu hosting hỗ trợ)
- Quyền thực thi shell commands

### 1.2. Kiểm tra hosting

Truy cập cPanel và kiểm tra:
- [ ] PHP version
- [ ] Node.js availability  
- [ ] Python availability
- [ ] Shell access
- [ ] File permissions

## 🚀 Bước 2: Upload files

### 2.1. Upload toàn bộ project

1. Nén toàn bộ thư mục `k91` thành file ZIP
2. Upload lên hosting Tenten qua File Manager
3. Giải nén trong thư mục `public_html` hoặc domain folder

### 2.2. Thiết lập permissions

```bash
chmod 755 html/auto-start-servers.php
chmod 755 process-manager.js
chmod 755 start-production.sh
chmod 777 logs (sẽ tự tạo)
chmod 777 pids (sẽ tự tạo)
```

## ⚙️ Bước 3: Cấu hình

### 3.1. Tạo file .env

```bash
# Copy từ template
cp env-example.txt .env
```

Chỉnh sửa file `.env`:

```env
# Production Settings
NODE_ENV=production
HOST=0.0.0.0
MAIN_PORT=3000
FACE_AI_PORT=3004
CHATBOT_PORT=5000

# Your domain
ALLOWED_ORIGINS=https://yourdomain.com,https://www.yourdomain.com

# API Keys (bắt buộc)
REPLICATE_API_TOKEN=your_replicate_api_token
OPENAI_API_KEY=your_openai_api_key  
GEMINI_API_KEY=your_gemini_api_key

# Logs
LOG_LEVEL=info
LOG_FILE=./logs/app.log
```

### 3.2. Cập nhật domain trong code

Mở `html/auto-start-servers.php` và cập nhật:

```php
// Thay đổi paths nếu cần
$rootPath = dirname(__DIR__); // Đảm bảo path đúng
```

## 🔧 Bước 4: Test trên localhost

Trước khi deploy, test local:

```bash
# Cài dependencies
npm run install-all

# Test auto-start
cd html
php -S localhost:8000

# Mở browser: http://localhost:8000
```

## 🌐 Bước 5: Deploy lên Tenten

### 5.1. Truy cập domain

Sau khi upload, truy cập: `https://yourdomain.com/html/`

### 5.2. Kiểm tra auto-start

1. Mở Developer Tools (F12)
2. Xem Console logs
3. Kiểm tra thông báo auto-start manager

### 5.3. Truy cập monitoring

Mở: `https://yourdomain.com/html/server-monitor.html`

## 📊 Bước 6: Monitoring và troubleshooting

### 6.1. Dashboard monitoring

- **URL**: `https://yourdomain.com/html/server-monitor.html`
- **Features**: 
  - Xem trạng thái real-time
  - Khởi động manual servers
  - Xem logs
  - Auto-refresh

### 6.2. API endpoints

- `GET auto-start-servers.php?action=status` - Xem trạng thái
- `GET auto-start-servers.php?action=start` - Khởi động tất cả
- `GET auto-start-servers.php?action=health` - Health check
- `GET auto-start-servers.php?action=auto-start` - Auto-start

### 6.3. Logs

Logs được lưu trong:
- `logs/auto-start.log` - Auto-start manager logs
- `logs/main_server.log` - Main server logs  
- `logs/face_ai_server.log` - Face AI logs
- `logs/chatbot_server.log` - Chatbot logs

## 🐛 Troubleshooting

### Vấn đề 1: Servers không khởi động

**Nguyên nhân**: Hosting không hỗ trợ Node.js/Python

**Giải pháp**:
1. Liên hệ Tenten hỗ trợ enable Node.js/Python
2. Hoặc sử dụng VPS thay vì shared hosting

### Vấn đề 2: PHP errors

**Nguyên nhân**: PHP version thấp hoặc missing extensions

**Giải pháp**:
1. Upgrade PHP >= 7.4
2. Enable extensions: `curl`, `json`, `mbstring`

### Vấn đề 3: CORS errors

**Nguyên nhân**: .htaccess không hoạt động

**Giải pháp**:
1. Kiểm tra mod_rewrite enabled
2. Cập nhật .htaccess permissions

### Vấn đề 4: File permissions

**Nguyên nhân**: Không đủ quyền ghi file

**Giải pháp**:
```bash
chmod 777 logs/
chmod 777 pids/
chmod 755 html/auto-start-servers.php
```

## 🔒 Bảo mật

### Quan trọng

1. **Không commit .env** vào git
2. **Bảo vệ API keys** 
3. **Chỉ expose cần thiết** qua public_html
4. **Regular backup** database và files

### Recommended structure

```
public_html/
├── html/ (public accessible)
├── logs/ (protected)
├── config/ (protected)  
└── .env (protected)
```

## 📞 Support

### Khi cần hỗ trợ

1. **Check logs** trước tiên
2. **Test locally** để tách biệt hosting issues
3. **Liên hệ Tenten support** cho hosting issues
4. **Check API quotas** cho AI services

### Useful commands

```bash
# Check PHP version
php -v

# Check Node.js
node -v

# Check Python  
python --version

# Test API endpoint
curl https://yourdomain.com/html/auto-start-servers.php?action=status
```

## 🎉 Hoàn thành

Sau khi hoàn tất, bạn sẽ có:

✅ Website hoạt động với domain  
✅ Các AI servers tự động khởi động  
✅ Monitoring dashboard  
✅ Auto-restart khi có lỗi  
✅ Logs tập trung  
✅ Production-ready setup  

**URL chính**: `https://yourdomain.com/html/`  
**Monitor**: `https://yourdomain.com/html/server-monitor.html`

---

🎯 **Lưu ý**: Hướng dẫn này dành cho hosting Tenten. Với VPS, bạn có thể sử dụng `process-manager.js` cho hiệu suất tốt hơn. 