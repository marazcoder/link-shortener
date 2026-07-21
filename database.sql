-- ============================================
-- Link Kısaltma Servisi - Veritabanı Yapısı
-- ============================================

CREATE DATABASE IF NOT EXISTS `link_shortener` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE `link_shortener`;

-- Kısaltılmış linkler
CREATE TABLE IF NOT EXISTS `links` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `original_url` TEXT NOT NULL,
    `short_code` VARCHAR(10) NOT NULL UNIQUE,
    `title` VARCHAR(255) DEFAULT NULL,
    `clicks` INT DEFAULT 0,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- Tıklama kayıtları
CREATE TABLE IF NOT EXISTS `clicks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `link_id` INT NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `referer` VARCHAR(500) DEFAULT NULL,
    `country` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`link_id`) REFERENCES `links`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Örnek veriler
INSERT INTO `links` (`original_url`, `short_code`, `title`, `clicks`) VALUES
('https://github.com', 'gh', 'GitHub', 156),
('https://google.com', 'ggl', 'Google', 243),
('https://stackoverflow.com', 'so', 'Stack Overflow', 89),
('https://youtube.com', 'yt', 'YouTube', 312),
('https://developer.mozilla.org', 'mdn', 'MDN Web Docs', 67);
