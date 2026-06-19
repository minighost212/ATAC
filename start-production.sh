#!/bin/bash

echo "==================================="
echo "K91 Web Application - Production"
echo "==================================="

# Kiểm tra Node.js
if ! command -v node &> /dev/null; then
    echo "Error: Node.js không được tìm thấy!"
    echo "Vui lòng cài đặt Node.js trước khi chạy script này."
    exit 1
fi

# Kiểm tra Python
if ! command -v python3 &> /dev/null && ! command -v python &> /dev/null; then
    echo "Error: Python không được tìm thấy!"
    echo "Vui lòng cài đặt Python trước khi chạy script này."
    exit 1
fi

# Kiểm tra file .env
if [ ! -f ".env" ]; then
    echo "Warning: File .env không tồn tại!"
    if [ -f "env-example.txt" ]; then
        echo "Sao chép từ env-example.txt..."
        cp env-example.txt .env
        echo "File .env đã được tạo từ template."
        echo "Vui lòng chỉnh sửa file .env với API keys của bạn."
        echo "Nhấn Enter để tiếp tục sau khi cấu hình xong..."
        read
    else
        echo "Error: File env-example.txt không tồn tại!"
        exit 1
    fi
fi

echo "Đang khởi động tất cả server..."
echo

# Thiết lập biến môi trường
export NODE_ENV=production

# Khởi động process manager
node process-manager.js

echo
echo "Tất cả server đã dừng." 