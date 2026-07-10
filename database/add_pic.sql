CREATE TABLE IF NOT EXISTS pic (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Alter aktivitas table to add 'pic' to tipe_user ENUM
ALTER TABLE aktivitas MODIFY COLUMN tipe_user ENUM('admin', 'peserta', 'pic') NOT NULL;

-- Insert a default PIC user (Password: password)
INSERT IGNORE INTO pic (nama, email, password) VALUES ('PIC Utama', 'pic@magang.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
