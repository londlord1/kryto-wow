-- Вариант 27: ПВЗ — Посылки + Клиенты
-- Выполнять ВНУТРИ уже выбранной БД if0_43773799_db_name
-- (InfinityFree не разрешает CREATE DATABASE / USE)

CREATE TABLE IF NOT EXISTS clients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(255) NOT NULL,
  phone VARCHAR(50) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parcels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL,
  tracking_number VARCHAR(100) NOT NULL,
  status ENUM('Ожидает выдачи','Выдана','Возврат')
    NOT NULL DEFAULT 'Ожидает выдачи',
  arrival_date DATE NOT NULL,
  issued_at DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tracking (tracking_number),
  KEY idx_status (status),
  KEY idx_client (client_id),
  CONSTRAINT fk_parcels_client
    FOREIGN KEY (client_id) REFERENCES clients(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO clients (full_name, phone, email) VALUES
('Иванов Иван',  '+79990000001', 'ivan@example.com'),
('Петрова Анна', '+79990000002', 'anna@example.com'),
('Сидоров Пётр', '+79990000003', NULL);

INSERT INTO parcels (client_id, tracking_number, status, arrival_date, issued_at) VALUES
(1, 'TRK-001', 'Ожидает выдачи', CURDATE() - INTERVAL 3 DAY,  NULL),
(1, 'TRK-002', 'Выдана',         CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 8 DAY),
(2, 'TRK-003', 'Ожидает выдачи', CURDATE() - INTERVAL 9 DAY,  NULL),
(2, 'TRK-004', 'Возврат',        CURDATE() - INTERVAL 15 DAY, NULL),
(3, 'TRK-005', 'Ожидает выдачи', CURDATE() - INTERVAL 1 DAY,  NULL);

-- Сводный запрос: JOIN + GROUP BY + HAVING + агрегаты
SELECT
  c.id,
  c.full_name,
  COUNT(p.id) AS total_parcels,
  SUM(CASE WHEN p.status = 'Ожидает выдачи' THEN 1 ELSE 0 END) AS awaiting_count,
  ROUND(AVG(DATEDIFF(COALESCE(p.issued_at, CURDATE()), p.arrival_date)), 1) AS avg_storage_days,
  MAX(DATEDIFF(COALESCE(p.issued_at, CURDATE()), p.arrival_date)) AS max_storage_days
FROM clients c
JOIN parcels p ON p.client_id = c.id
GROUP BY c.id, c.full_name
HAVING SUM(CASE WHEN p.status = 'Ожидает выдачи' THEN 1 ELSE 0 END) > 0
ORDER BY awaiting_count DESC, c.full_name;
