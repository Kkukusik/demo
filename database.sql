CREATE DATABASE IF NOT EXISTS demo_exam_service
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE demo_exam_service;

DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  login VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'operator') NOT NULL DEFAULT 'operator'
) ENGINE=InnoDB;

CREATE TABLE requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  device VARCHAR(120) NOT NULL,
  problem TEXT NOT NULL,
  status ENUM('new', 'in_progress', 'done', 'cancelled') NOT NULL DEFAULT 'new',
  master_name VARCHAR(120) DEFAULT NULL,
  comment TEXT DEFAULT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_requests_users
    FOREIGN KEY (created_by) REFERENCES users(id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO users (full_name, login, password_hash, role) VALUES
('Администратор', 'admin', '$2y$10$ItucWpUyLKYeccvzcBALZ.6V0xbkDiCzlVbnUwRgNV2tn8U5Xnao2', 'admin'),
('Оператор', 'operator', '$2y$10$eQieXGedY8RTIGdeYavapeCU.Bb6DyCuwfzuLohNUv36FsulUI5Ri', 'operator');

INSERT INTO requests (client_name, phone, device, problem, status, master_name, comment, image_path, created_by) VALUES
('Иван Петров', '+7 900 111-22-33', 'Ноутбук Lenovo', 'Не включается после обновления', 'new', '', 'Клиент просит срочный ремонт', NULL, 2),
('Мария Соколова', '+7 901 555-44-33', 'Принтер Canon', 'Печатает с полосами', 'in_progress', 'Андрей Ким', 'Заменить картридж и проверить ролики', NULL, 2),
('ООО Альфа', '+7 495 100-20-30', 'Системный блок', 'Сильно шумит вентилятор', 'done', 'Ирина Волкова', 'Проведена чистка, заменена термопаста', NULL, 1);
