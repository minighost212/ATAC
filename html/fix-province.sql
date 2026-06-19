-- Khắc phục lỗi thiếu bảng provinces
-- File: fix_provinces_table.sql

-- Tạo bảng provinces nếu chưa tồn tại
CREATE TABLE IF NOT EXISTS provinces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT 'Tên tỉnh/thành phố',
    code VARCHAR(10) NOT NULL UNIQUE COMMENT 'Mã tỉnh/thành phố',
    region VARCHAR(50) NOT NULL COMMENT 'Vùng miền (Bắc, Trung, Nam)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_provinces_code (code),
    INDEX idx_provinces_region (region)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng tỉnh thành Việt Nam';

-- Thêm cột province_code vào bảng projects nếu chưa có
ALTER TABLE projects 
ADD COLUMN province_code VARCHAR(10) DEFAULT NULL COMMENT 'Mã tỉnh/thành phố' AFTER location;

-- Thêm index cho province_code
ALTER TABLE projects 
ADD INDEX idx_projects_province (province_code);

-- Thêm foreign key constraint
ALTER TABLE projects 
ADD CONSTRAINT fk_projects_province 
FOREIGN KEY (province_code) REFERENCES provinces(code) ON DELETE SET NULL;

-- Thêm dữ liệu 63 tỉnh thành Việt Nam
INSERT IGNORE INTO provinces (name, code, region) VALUES
-- Miền Bắc
('Hà Nội', 'VN01', 'Bắc'),
('Hà Giang', 'VN02', 'Bắc'),  
('Cao Bằng', 'VN03', 'Bắc'),
('Bắc Kạn', 'VN04', 'Bắc'),
('Tuyên Quang', 'VN05', 'Bắc'),
('Lào Cai', 'VN06', 'Bắc'),
('Điện Biên', 'VN07', 'Bắc'),
('Lai Châu', 'VN08', 'Bắc'),
('Sơn La', 'VN09', 'Bắc'),
('Yên Bái', 'VN10', 'Bắc'),
('Hòa Bình', 'VN11', 'Bắc'),
('Thái Nguyên', 'VN12', 'Bắc'),
('Lạng Sơn', 'VN13', 'Bắc'),
('Quảng Ninh', 'VN14', 'Bắc'),
('Bắc Giang', 'VN15', 'Bắc'),
('Phú Thọ', 'VN16', 'Bắc'),
('Vĩnh Phúc', 'VN17', 'Bắc'),
('Bắc Ninh', 'VN18', 'Bắc'),
('Hải Dương', 'VN19', 'Bắc'),
('Hải Phòng', 'VN20', 'Bắc'),
('Hưng Yên', 'VN21', 'Bắc'),
('Thái Bình', 'VN22', 'Bắc'),
('Hà Nam', 'VN23', 'Bắc'),
('Nam Định', 'VN24', 'Bắc'),
('Ninh Bình', 'VN25', 'Bắc'),

-- Miền Trung
('Thanh Hóa', 'VN26', 'Trung'),
('Nghệ An', 'VN27', 'Trung'),
('Hà Tĩnh', 'VN28', 'Trung'),
('Quảng Bình', 'VN29', 'Trung'),
('Quảng Trị', 'VN30', 'Trung'),
('Thừa Thiên Huế', 'VN31', 'Trung'),
('Đà Nẵng', 'VN32', 'Trung'),
('Quảng Nam', 'VN33', 'Trung'),
('Quảng Ngãi', 'VN34', 'Trung'),
('Bình Định', 'VN35', 'Trung'),
('Phú Yên', 'VN36', 'Trung'),
('Khánh Hòa', 'VN37', 'Trung'),
('Ninh Thuận', 'VN38', 'Trung'),
('Bình Thuận', 'VN39', 'Trung'),
('Kon Tum', 'VN40', 'Trung'),
('Gia Lai', 'VN41', 'Trung'),
('Đắk Lắk', 'VN42', 'Trung'),
('Đắk Nông', 'VN43', 'Trung'),
('Lâm Đồng', 'VN44', 'Trung'),

-- Miền Nam  
('Bình Phước', 'VN45', 'Nam'),
('Tây Ninh', 'VN46', 'Nam'),
('Bình Dương', 'VN47', 'Nam'),
('Đồng Nai', 'VN48', 'Nam'),
('Bà Rịa - Vũng Tàu', 'VN49', 'Nam'),
('Hồ Chí Minh', 'VNSG', 'Nam'),
('Long An', 'VN50', 'Nam'),
('Tiền Giang', 'VN51', 'Nam'),
('Bến Tre', 'VN52', 'Nam'),
('Trà Vinh', 'VN53', 'Nam'),
('Vĩnh Long', 'VN54', 'Nam'),
('Đồng Tháp', 'VN55', 'Nam'),
('An Giang', 'VN56', 'Nam'),
('Kiên Giang', 'VN57', 'Nam'),
('Cần Thơ', 'VN58', 'Nam'),
('Hậu Giang', 'VN59', 'Nam'),
('Sóc Trăng', 'VN60', 'Nam'),
('Bạc Liêu', 'VN61', 'Nam'),
('Cà Mau', 'VN62', 'Nam');

-- Cập nhật một số dự án có sẵn với province_code
UPDATE projects SET province_code = 'VN01' WHERE title LIKE '%Hà Nội%' OR location LIKE '%Hà Nội%';
UPDATE projects SET province_code = 'VNSG' WHERE title LIKE '%TP.HCM%' OR location LIKE '%Hồ Chí Minh%' OR location LIKE '%Sài Gòn%';
UPDATE projects SET province_code = 'VN06' WHERE title LIKE '%Sapa%' OR location LIKE '%Sapa%' OR location LIKE '%Lào Cai%';
UPDATE projects SET province_code = 'VN42' WHERE title LIKE '%Đắk Lắk%' OR location LIKE '%Đắk Lắk%';

COMMIT;
