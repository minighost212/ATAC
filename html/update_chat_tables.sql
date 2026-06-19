-- ================================================
-- SCRIPT CẬP NHẬT DATABASE CHO HỆ THỐNG REACTIONS TIN NHẮN CHAT
-- ================================================

USE community_db;

-- Xóa bảng message_likes cũ nếu có
DROP TABLE IF EXISTS message_likes;

-- Tạo bảng message_reactions mới
CREATE TABLE IF NOT EXISTS message_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type ENUM('like', 'love', 'haha', 'sad', 'angry', 'wow') NOT NULL DEFAULT 'like',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_message_reaction (message_id, user_id),
    INDEX idx_message_id (message_id),
    INDEX idx_user_id (user_id),
    INDEX idx_reaction_type (reaction_type),
    CONSTRAINT fk_message_reactions_message FOREIGN KEY (message_id) REFERENCES chat_messages(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm một số dữ liệu test cho message reactions
INSERT IGNORE INTO message_reactions (message_id, user_id, reaction_type) VALUES 
(1, 2, 'like'), (1, 3, 'love'), (1, 4, 'haha'),
(2, 1, 'like'), (2, 3, 'wow'),
(3, 1, 'love'), (3, 2, 'like'), (3, 4, 'sad'), (3, 5, 'angry');

SELECT 'Cập nhật database thành công!' AS status;
SELECT 'Hệ thống reactions đã được cài đặt với 6 loại biểu cảm' AS info;
SELECT '👍 Like | ❤️ Love | 😂 Haha | 😮 Wow | 😢 Sad | 😡 Angry' AS reactions_available;

-- Hiển thị thống kê
SELECT 
    (SELECT COUNT(*) FROM message_reactions) AS total_reactions,
    (SELECT COUNT(DISTINCT reaction_type) FROM message_reactions) AS reaction_types_used,
    (SELECT COUNT(*) FROM chat_messages) AS total_messages,
    (SELECT COUNT(*) FROM chat_groups) AS total_groups,
    (SELECT COUNT(*) FROM chat_members) AS total_members;

-- Hiển thị thống kê reactions theo loại
SELECT 
    reaction_type,
    COUNT(*) as count,
    CASE reaction_type
        WHEN 'like' THEN '👍'
        WHEN 'love' THEN '❤️'
        WHEN 'haha' THEN '😂'
        WHEN 'wow' THEN '😮'
        WHEN 'sad' THEN '😢'
        WHEN 'angry' THEN '😡'
    END as emoji
FROM message_reactions 
GROUP BY reaction_type 
ORDER BY count DESC; 