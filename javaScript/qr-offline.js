/**
 * 🔧 QR Code Generator Offline - Không cần API
 * =====================================================
 * Tạo mã QR hoàn toàn offline cho thanh toán VietQR
 * Sử dụng thư viện QRious - Miễn phí và nhanh chóng
 * 
 * Cách sử dụng:
 * 1. Thêm thư viện: <script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
 * 2. Import file này: <script src="/javaScript/qr-offline.js"></script>
 * 3. Gọi: generateOfflineQR(amount, orderId, donorName, projectTitle)
 */

// ===== CẤU HÌNH NGÂN HÀNG - THAY ĐỔI THÔNG TIN THẬT TẠI ĐÂY =====
const BANK_CONFIG = {
    bankId: '970436',                    // Mã ngân hàng Vietcombank
    accountNumber: '1234567890',         // ⚠️ THAY ĐỔI BẰNG SỐ TÀI KHOẢN THẬT
    accountName: 'QUY VI CONG DONG KHOE MANH', // ⚠️ THAY ĐỔI BẰNG TÊN TÀI KHOẢN THẬT
    bankName: 'Vietcombank'              // Tên ngân hàng hiển thị
};

// Danh sách mã ngân hàng phổ biến
const BANK_CODES = {
    '970436': 'Vietcombank',
    '970418': 'BIDV', 
    '970422': 'VietinBank',
    '970415': 'Agribank',
    '970407': 'Techcombank',
    '970432': 'VPBank',
    '970405': 'Agribank',
    '970406': 'DongABank',
    '970408': 'GPBank',
    '970414': 'OceanBank',
    '970416': 'ACB',
    '970423': 'TPBank',
    '970426': 'MaritimeBank',
    '970427': 'VietABank',
    '970428': 'NamABank',
    '970429': 'SCB',
    '970437': 'HDBank',
    '970438': 'BaoVietBank',
    '970440': 'SeABank',
    '970441': 'VIB',
    '970443': 'SHB',
    '970445': 'LienVietPostBank',
    '970448': 'OCB',
    '970449': 'UOB',
    '970452': 'KienLongBank',
    '970454': 'VCCB',
    '970455': 'IBK',
    '970456': 'KEBHANAVIET',
    '970457': 'WooriBank',
    '970458': 'UnitedOverseas',
    '970460': 'HSBC'
};

/**
 * Tạo nội dung VietQR chuẩn
 * @param {string} bankId - Mã ngân hàng
 * @param {string} accountNumber - Số tài khoản
 * @param {number} amount - Số tiền (VNĐ)
 * @param {string} message - Nội dung chuyển khoản
 * @param {string} accountName - Tên chủ tài khoản
 * @returns {string} - Nội dung QR
 */
function createVietQRContent(bankId, accountNumber, amount, message, accountName) {
    // Định dạng chuẩn VietQR
    const qrData = {
        bankId: bankId,
        bankName: BANK_CODES[bankId] || 'Unknown Bank',
        accountNumber: accountNumber,
        accountName: accountName,
        amount: amount || 0,
        message: message || '',
        timestamp: new Date().toISOString()
    };
    
    // Tạo chuỗi QR theo format chuẩn
    const qrContent = `BANK:${qrData.bankId}|ACC:${qrData.accountNumber}|NAME:${qrData.accountName}|AMOUNT:${qrData.amount}|MSG:${qrData.message}|TIME:${qrData.timestamp}`;
    
    console.log('🔥 VietQR Content Generated:', qrData);
    return qrContent;
}

/**
 * Tạo QR Code từ nội dung - Sử dụng thư viện QRious
 * @param {string} content - Nội dung QR
 * @param {string|HTMLElement} target - ID element hoặc element target
 * @param {Object} options - Tùy chọn QR
 * @returns {boolean} - Thành công hay không
 */
function generateQRFromContent(content, target, options = {}) {
    try {
        // Cấu hình mặc định
        const defaultOptions = {
            size: 200,
            level: 'M',
            foreground: '#000000',
            background: '#ffffff',
            padding: 20
        };
        
        const qrOptions = { ...defaultOptions, ...options };
        
        // Lấy element target
        let targetElement;
        if (typeof target === 'string') {
            targetElement = document.getElementById(target);
            if (!targetElement) {
                // Nếu không tìm thấy element, tạo canvas mới
                targetElement = document.createElement('canvas');
                targetElement.id = target;
                console.warn(`⚠️ Element #${target} không tìm thấy, tạo canvas mới`);
            }
        } else {
            targetElement = target;
        }
        
        // Kiểm tra xem target có phải là canvas không
        if (targetElement.tagName !== 'CANVAS') {
            // Nếu không phải canvas, tạo canvas mới và thay thế
            const canvas = document.createElement('canvas');
            canvas.id = targetElement.id;
            canvas.className = targetElement.className;
            canvas.style.cssText = targetElement.style.cssText;
            
            targetElement.parentNode.replaceChild(canvas, targetElement);
            targetElement = canvas;
        }
        
        // Tạo QR Code bằng QRious
        const qr = new QRious({
            element: targetElement,
            value: content,
            size: qrOptions.size,
            level: qrOptions.level,
            foreground: qrOptions.foreground,
            background: qrOptions.background,
            padding: qrOptions.padding
        });
        
        console.log('✅ QR Code generated successfully!');
        return true;
        
    } catch (error) {
        console.error('❌ Error generating QR Code:', error);
        
        // Fallback: Tạo QR bằng cách khác nếu QRious không hoạt động
        if (typeof QRCode !== 'undefined') {
            try {
                console.log('🔄 Trying fallback QR generation...');
                const qrcode = new QRCode(targetElement, {
                    text: content,
                    width: options.size || 200,
                    height: options.size || 200,
                    colorDark: options.foreground || '#000000',
                    colorLight: options.background || '#ffffff'
                });
                console.log('✅ Fallback QR generated!');
                return true;
            } catch (fallbackError) {
                console.error('❌ Fallback QR generation failed:', fallbackError);
            }
        }
        
        return false;
    }
}

/**
 * Tạo mã QR offline cho giao dịch - FUNCTION CHÍNH
 * @param {number} amount - Số tiền ủng hộ
 * @param {string} orderId - Mã đơn hàng
 * @param {string} donorName - Tên người ủng hộ
 * @param {string} projectTitle - Tên dự án
 * @param {string} targetElementId - ID element để hiển thị QR (mặc định: 'vnpayQrImage')
 * @returns {boolean} - Thành công hay không
 */
function generateOfflineQR(amount, orderId, donorName, projectTitle, targetElementId = 'vnpayQrImage') {
    try {
        console.log('🚀 Generating Offline QR for transaction:', {
            amount, orderId, donorName, projectTitle
        });
        
        // Tạo nội dung thanh toán
        const paymentMessage = `${orderId} ${projectTitle.substring(0, 50)}`;
        
        // Tạo nội dung VietQR
        const qrContent = createVietQRContent(
            BANK_CONFIG.bankId,
            BANK_CONFIG.accountNumber,
            amount,
            paymentMessage,
            BANK_CONFIG.accountName
        );
        
        // Tạo QR Code
        const success = generateQRFromContent(qrContent, targetElementId, {
            size: 200,
            level: 'M',
            padding: 10
        });
        
        if (success) {
            // Cập nhật thông tin hiển thị (nếu có)
            updateQRDisplayInfo(amount, orderId, projectTitle);
            
            // Trigger custom event để thông báo QR đã được tạo
            const event = new CustomEvent('qrGenerated', {
                detail: {
                    amount, orderId, donorName, projectTitle,
                    bankInfo: BANK_CONFIG,
                    qrContent: qrContent
                }
            });
            document.dispatchEvent(event);
            
            console.log('✅ Offline QR generation completed successfully!');
            return true;
        } else {
            throw new Error('QR generation failed');
        }
        
    } catch (error) {
        console.error('❌ Error in generateOfflineQR:', error);
        
        // Fallback: Hiển thị thông báo lỗi
        showQRError(error.message);
        return false;
    }
}

/**
 * Cập nhật thông tin hiển thị QR
 */
function updateQRDisplayInfo(amount, orderId, projectTitle) {
    try {
        // Cập nhật alt text cho QR
        const qrElement = document.getElementById('vnpayQrImage');
        if (qrElement) {
            qrElement.alt = `QR thanh toán ${formatCurrency(amount)} - ${orderId}`;
            qrElement.title = `Quét để thanh toán ${formatCurrency(amount)} cho dự án: ${projectTitle}`;
        }
        
        // Cập nhật thông tin VNPAY nếu có
        updateVNPayInfo(amount, orderId);
        
    } catch (error) {
        console.error('Error updating QR display info:', error);
    }
}

/**
 * Cập nhật thông tin VNPAY
 */
function updateVNPayInfo(amount, orderId) {
    try {
        const fee = Math.round(amount * 0.011); // Phí 1.1%
        const totalAmount = parseInt(amount) + fee;
        
        // Cập nhật các element VNPAY nếu tồn tại
        const elements = {
            'vnpayOrderAmount': `${formatCurrency(totalAmount)}`,
            'vnpayBaseAmount': `${formatCurrency(amount)}`,
            'vnpayFee': `${formatCurrency(fee)}`,
            'vnpayOrderId': orderId
        };
        
        Object.entries(elements).forEach(([id, value]) => {
            const el = document.getElementById(id);
            if (el) {
                if (id.includes('Amount') || id.includes('Fee')) {
                    el.innerHTML = `${value}<sup>VND</sup>`;
                } else {
                    el.textContent = value;
                }
            }
        });
        
    } catch (error) {
        console.error('Error updating VNPAY info:', error);
    }
}

/**
 * Hiển thị lỗi QR
 */
function showQRError(errorMessage) {
    const qrElement = document.getElementById('vnpayQrImage');
    if (qrElement) {
        // Tạo canvas với thông báo lỗi
        if (qrElement.tagName !== 'CANVAS') {
            const canvas = document.createElement('canvas');
            canvas.id = qrElement.id;
            canvas.className = qrElement.className;
            canvas.width = 200;
            canvas.height = 200;
            qrElement.parentNode.replaceChild(canvas, qrElement);
        }
        
        const canvas = document.getElementById('vnpayQrImage');
        const ctx = canvas.getContext('2d');
        
        // Vẽ background đỏ
        ctx.fillStyle = '#ff6b6b';
        ctx.fillRect(0, 0, 200, 200);
        
        // Vẽ text lỗi
        ctx.fillStyle = 'white';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('❌ Lỗi tạo QR', 100, 90);
        ctx.font = '12px Arial';
        ctx.fillText(errorMessage, 100, 110);
        ctx.fillText('Vui lòng thử lại', 100, 130);
    }
}

/**
 * Format tiền tệ
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
}

/**
 * Tạo QR cho WiFi
 */
function generateWiFiQR(ssid, password, security = 'WPA', targetElementId = 'wifiQR') {
    const wifiContent = `WIFI:T:${security};S:${ssid};P:${password};;`;
    return generateQRFromContent(wifiContent, targetElementId);
}

/**
 * Tạo QR cho URL
 */
function generateURLQR(url, targetElementId = 'urlQR') {
    return generateQRFromContent(url, targetElementId);
}

/**
 * Tạo QR cho vCard (thông tin liên hệ)
 */
function generateContactQR(contact, targetElementId = 'contactQR') {
    const vcard = `BEGIN:VCARD
VERSION:3.0
FN:${contact.name || ''}
TEL:${contact.phone || ''}
EMAIL:${contact.email || ''}
ORG:${contact.organization || ''}
URL:${contact.website || ''}
END:VCARD`;
    
    return generateQRFromContent(vcard, targetElementId);
}

/**
 * Download QR Code as image
 */
function downloadQRImage(elementId, filename = 'qr-code', format = 'png') {
    try {
        const canvas = document.getElementById(elementId);
        if (!canvas || canvas.tagName !== 'CANVAS') {
            console.error('Element is not a canvas');
            return false;
        }
        
        const link = document.createElement('a');
        link.download = `${filename}-${Date.now()}.${format}`;
        
        if (format === 'png') {
            link.href = canvas.toDataURL('image/png');
        } else if (format === 'jpg' || format === 'jpeg') {
            link.href = canvas.toDataURL('image/jpeg', 0.9);
        } else {
            link.href = canvas.toDataURL();
        }
        
        link.click();
        return true;
    } catch (error) {
        console.error('Error downloading QR:', error);
        return false;
    }
}

/**
 * Kiểm tra thư viện QRious có tồn tại không
 */
function checkQRLibrary() {
    if (typeof QRious === 'undefined') {
        console.warn('⚠️ QRious library chưa được load. Thêm script: <script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>');
        return false;
    }
    return true;
}

// Auto-check khi file được load
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 QR Offline Generator loaded!');
    
    // Kiểm tra thư viện
    if (checkQRLibrary()) {
        console.log('✅ QRious library is ready!');
    } else {
        console.error('❌ QRious library is missing!');
    }
    
    // Log cấu hình hiện tại
    console.log('🏦 Bank Config:', BANK_CONFIG);
});

// Export functions cho sử dụng global
window.QROffline = {
    generateOfflineQR,
    generateQRFromContent,
    createVietQRContent,
    generateWiFiQR,
    generateURLQR,
    generateContactQR,
    downloadQRImage,
    formatCurrency,
    BANK_CONFIG,
    BANK_CODES
};

console.log('📦 QR Offline Generator module loaded successfully!');
