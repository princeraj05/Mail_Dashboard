CREATE TABLE `sent_mails` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sender` VARCHAR(255) NOT NULL,
  `recipient` VARCHAR(255) NOT NULL,
  `subject` VARCHAR(255),
  `message` TEXT,
  `category` VARCHAR(50) DEFAULT 'inbox',
  `attachment` VARCHAR(255),
  `is_read` BOOLEAN DEFAULT 0,
  `sent_at` DATETIME
);
