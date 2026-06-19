@echo off
echo ===================================
echo K91 Web Application - Production
echo ===================================

REM Kiểm tra Node.js
node --version > nul 2>&1
if %errorlevel% neq 0 (
    echo Error: Node.js không được tìm thấy!
    echo Vui lòng cài đặt Node.js trước khi chạy script này.
    pause
    exit /b 1
)

REM Kiểm tra Python
python --version > nul 2>&1
if %errorlevel% neq 0 (
    echo Error: Python không được tìm thấy!
    echo Vui lòng cài đặt Python trước khi chạy script này.
    pause
    exit /b 1
)

REM Kiểm tra file .env
if not exist ".env" (
    echo Warning: File .env không tồn tại!
    echo Sao chép từ env-example.txt và cấu hình API keys...
    if exist "env-example.txt" (
        copy "env-example.txt" ".env"
        echo File .env đã được tạo từ template.
        echo Vui lòng chỉnh sửa file .env với API keys của bạn.
        pause
    ) else (
        echo Error: File env-example.txt không tồn tại!
        pause
        exit /b 1
    )
)

echo Đang khởi động tất cả server...
echo.

REM Thiết lập biến môi trường
set NODE_ENV=production

REM Khởi động process manager
node process-manager.js

echo.
echo Tất cả server đã dừng.
pause 