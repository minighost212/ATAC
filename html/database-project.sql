-- Thêm bảng projects vào database community_db
USE community_db;

-- Tạo bảng projects để lưu thông tin dự án gây quỹ
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL COMMENT 'Tên dự án',
    description TEXT COMMENT 'Mô tả chi tiết dự án',
    short_description VARCHAR(500) COMMENT 'Mô tả ngắn hiển thị trên card',
    category ENUM('TreEm', 'YTe', 'KhanCap', 'GiaoDuc', 'MoiTruong', 'CongDong') NOT NULL DEFAULT 'CongDong' COMMENT 'Danh mục dự án',
    status ENUM('ongoing', 'completed', 'paused', 'cancelled') NOT NULL DEFAULT 'ongoing' COMMENT 'Trạng thái dự án',
    goal_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Số tiền mục tiêu (VNĐ)',
    current_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Số tiền đã quyên góp được (VNĐ)',
    image_url VARCHAR(500) COMMENT 'Link ảnh đại diện dự án',
    organization VARCHAR(255) COMMENT 'Tổ chức thực hiện',
    start_date DATE COMMENT 'Ngày bắt đầu dự án',
    end_date DATE COMMENT 'Ngày kết thúc dự án',
    created_by INT COMMENT 'ID người tạo dự án',
    is_urgent BOOLEAN DEFAULT FALSE COMMENT 'Dự án khẩn cấp',
    is_featured BOOLEAN DEFAULT FALSE COMMENT 'Dự án nổi bật',
    location VARCHAR(255) COMMENT 'Địa điểm thực hiện dự án',
    contact_info TEXT COMMENT 'Thông tin liên hệ (JSON format)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_projects_status (status),
    INDEX idx_projects_category (category),
    INDEX idx_projects_featured (is_featured),
    INDEX idx_projects_created (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng lưu thông tin dự án gây quỹ';

-- Tạo bảng project_donations để lưu thông tin các lần quyên góp
CREATE TABLE project_donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    donor_name VARCHAR(255) COMMENT 'Tên người quyên góp',
    donor_email VARCHAR(255) COMMENT 'Email người quyên góp',
    amount DECIMAL(15,2) NOT NULL COMMENT 'Số tiền quyên góp',
    message TEXT COMMENT 'Lời nhắn từ người quyên góp',
    payment_method ENUM('momo', 'zalopay', 'vnpay', 'paypal', 'stripe', 'bank_transfer') COMMENT 'Phương thức thanh toán',
    transaction_id VARCHAR(100) COMMENT 'Mã giao dịch',
    status ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái thanh toán',
    is_anonymous BOOLEAN DEFAULT FALSE COMMENT 'Quyên góp ẩn danh',
    donated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_donations_project (project_id),
    INDEX idx_donations_status (status),
    INDEX idx_donations_date (donated_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng lưu thông tin quyên góp cho dự án';

-- Tạo bảng project_updates để lưu các cập nhật tiến độ dự án
CREATE TABLE project_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    title VARCHAR(255) NOT NULL COMMENT 'Tiêu đề cập nhật',
    content TEXT NOT NULL COMMENT 'Nội dung cập nhật',
    image_url VARCHAR(500) COMMENT 'Ảnh minh họa',
    created_by INT COMMENT 'Người tạo cập nhật',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_updates_project (project_id),
    INDEX idx_updates_date (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng lưu cập nhật tiến độ dự án';

-- Thêm một số dự án mẫu để test
INSERT INTO projects (title, description, short_description, category, goal_amount, current_amount, image_url, organization, start_date, end_date, is_featured, location) VALUES
('Tiếp sức đến trường 2025', 
 'Chương trình hỗ trợ học phí, sách vở và dụng cụ học tập cho trẻ em có hoàn cảnh khó khăn trên toàn quốc. Với mục tiêu giúp 1000 em nhỏ có cơ hội tiếp tục việc học.',
 'Hỗ trợ học phí và dụng cụ học tập cho trẻ em khó khăn',
 'TreEm', 200000000, 7974000, 
 'https://i.vrace.com.vn/2025/03/24/Thumbnail5x31400x840px2-1742808133.png?w=860&h=0&q=100&dpr=1&rt=auto&g=no&s=hfXXGywkZPxNUdExOffbvw',
 'Quỹ Vì trẻ em khuyết tật Việt Nam',
 '2024-07-01', '2025-03-15', TRUE, 'Toàn quốc'),

('Chung tay cứu lấy đôi mắt bé Lê Huỳnh Gia Khánh',
 'Bé Gia Khánh 5 tuổi bị u não ép dây thần kinh thị giác, cần phẫu thuật gấp để giữ lại thị lực. Chi phí điều trị khoảng 30 triệu đồng.',
 'Phẫu thuật cứu thị lực cho bé 5 tuổi',
 'YTe', 30000000, 27657100,
 'https://web.dci.edu.vn/wp-content/uploads/2021/10/GIUP-DO-NGUOI-KHAC.jpg',
 'Quỹ Từ thiện Nắng bước tuổi thơ',
 '2024-06-15', '2024-12-31', TRUE, 'Bệnh viện Nhi Trung ương'),

('Cứu gương mặt cho em bé',
 'Cậu bé 8 tuổi bị biến dạng khuôn mặt do bệnh lý bẩm sinh, cần phẫu thuật tạo hình để có cuộc sống bình thường.',
 'Phẫu thuật tạo hình khuôn mặt cho trẻ em',
 'KhanCap', 20000000, 12288500,
 'https://kenh14cdn.com/203336854389633024/2022/11/12/cau-be-bao-ve-em-khoi-cho-du-2-14562159-1668237997601392951622.jpg',
 'Quỹ Tấm Lòng Đắk Lắk',
 '2024-07-10', '2024-11-30', FALSE, 'Đắk Lắk'),

('Xây dựng trường học vùng cao',
 'Xây dựng điểm trường mới cho trẻ em vùng cao Sapa, thay thế ngôi trường cũ đã xuống cấp nghiêm trọng.',
 'Xây trường học cho trẻ em vùng cao',
 'GiaoDuc', 500000000, 85000000,
 'https://images.unsplash.com/photo-1497486751825-1233686d5d80?q=80&w=2070',
 'Hội thiện nguyện Sa Pa',
 '2024-03-01', '2025-02-28', TRUE, 'Sapa, Lào Cai');

-- Tạo view để tính toán thống kê dự án
CREATE VIEW project_stats AS
SELECT 
    p.id,
    p.title,
    p.category,
    p.status,
    p.goal_amount,
    p.current_amount,
    ROUND((p.current_amount / p.goal_amount) * 100, 1) as completion_percentage,
    COUNT(pd.id) as total_donations,
    p.created_at
FROM projects p
LEFT JOIN project_donations pd ON p.id = pd.project_id AND pd.status = 'completed'
GROUP BY p.id;

-- Tạo trigger để tự động cập nhật current_amount khi có donation mới
DELIMITER //
CREATE TRIGGER update_project_amount_after_donation
    AFTER UPDATE ON project_donations
    FOR EACH ROW
BEGIN
    IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
        UPDATE projects 
        SET current_amount = (
            SELECT COALESCE(SUM(amount), 0) 
            FROM project_donations 
            WHERE project_id = NEW.project_id AND status = 'completed'
        )
        WHERE id = NEW.project_id;
    END IF;
END //
DELIMITER ;

-- Tạo trigger để cập nhật status dự án khi đạt mục tiêu
DELIMITER //
CREATE TRIGGER check_project_completion
    AFTER UPDATE ON projects
    FOR EACH ROW
BEGIN
    IF NEW.current_amount >= NEW.goal_amount AND OLD.status = 'ongoing' THEN
        UPDATE projects 
        SET status = 'completed'
        WHERE id = NEW.id;
    END IF;
END //
DELIMITER ;

COMMIT;
