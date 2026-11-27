-- NexDesk MySQL 8+ schema and OPTIONAL local demonstration data.
-- Import into an empty database. Demo accounts all use: NexDeskDemo2026!
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','employee','technician') NOT NULL DEFAULT 'employee',
  department VARCHAR(100) NULL,
  phone VARCHAR(30) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role_active (role,is_active),
  INDEX idx_users_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stores a digest of IP + normalized email only; no credential or raw email.
CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_login_attempt_bucket_time (bucket_hash,attempted_at),
  INDEX idx_login_attempt_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(24) NOT NULL UNIQUE,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  priority ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  status ENUM('Open','Assigned','In Progress','Pending','Resolved','Closed') NOT NULL DEFAULT 'Open',
  created_by BIGINT UNSIGNED NOT NULL,
  assigned_to BIGINT UNSIGNED NULL,
  resolved_at DATETIME NULL,
  closed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tickets_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_tickets_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_tickets_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_tickets_status_created (status,created_at),
  INDEX idx_tickets_priority (priority),
  INDEX idx_tickets_category (category_id),
  INDEX idx_tickets_assigned (assigned_to,status),
  INDEX idx_tickets_creator (created_by,created_at),
  FULLTEXT INDEX ft_tickets_search (title,description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_assignments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id BIGINT UNSIGNED NOT NULL,
  technician_id BIGINT UNSIGNED NOT NULL,
  assigned_by BIGINT UNSIGNED NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  unassigned_at DATETIME NULL,
  CONSTRAINT fk_assign_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_tech FOREIGN KEY (technician_id) REFERENCES users(id),
  CONSTRAINT fk_assign_actor FOREIGN KEY (assigned_by) REFERENCES users(id),
  INDEX idx_assign_tech_active (technician_id,unassigned_at),
  INDEX idx_assign_ticket (ticket_id,assigned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_comments_ticket_date (ticket_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  ticket_id BIGINT UNSIGNED NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_notifications_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read_date (user_id,is_read,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  ticket_id BIGINT UNSIGNED NULL,
  target_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  details JSON NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_activity_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL,
  CONSTRAINT fk_activity_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_activity_date (created_at),
  INDEX idx_activity_ticket (ticket_id,created_at),
  INDEX idx_activity_actor (user_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- OPTIONAL SEED DATA for local demos only. These are clearly labeled accounts.
INSERT INTO categories (id,name,description) VALUES
 (1,'Hardware','Laptops, peripherals, and office equipment'),
 (2,'Software','Business applications and software access'),
 (3,'Network & Access','Connectivity, VPN, and account access'),
 (4,'Email & Collaboration','Email, calendar, and collaboration tools'),
 (5,'Other','Requests that do not fit another category');

INSERT INTO users (id,name,email,password_hash,role,department) VALUES
 (1,'Morgan Lee','admin.demo@nexdesk.local','$2y$12$SiBYTkvbZXWXQRJ/ui4S8.reIXjQsyP6BvRL.gu49Zcm1s10G1GRO','admin','IT Operations'),
 (2,'Jordan Patel','tech.demo@nexdesk.local','$2y$12$SiBYTkvbZXWXQRJ/ui4S8.reIXjQsyP6BvRL.gu49Zcm1s10G1GRO','technician','IT Operations'),
 (3,'Taylor Chen','employee.demo@nexdesk.local','$2y$12$SiBYTkvbZXWXQRJ/ui4S8.reIXjQsyP6BvRL.gu49Zcm1s10G1GRO','employee','Customer Success'),
 (4,'Avery Brooks','tech2.demo@nexdesk.local','$2y$12$SiBYTkvbZXWXQRJ/ui4S8.reIXjQsyP6BvRL.gu49Zcm1s10G1GRO','technician','IT Operations');

INSERT INTO tickets (id,ticket_number,title,description,category_id,priority,status,created_by,assigned_to,resolved_at,created_at,updated_at) VALUES
 (1,'NX-000001','VPN connection drops during calls','The VPN disconnects several times during video meetings. This started this morning on the office laptop. Please check the connection profile.','3','High','In Progress',3,2,NULL,UTC_TIMESTAMP() - INTERVAL 2 MONTH,UTC_TIMESTAMP() - INTERVAL 2 HOUR),
 (2,'NX-000002','Request access to design workspace','I need access to the shared design workspace for the quarterly launch materials.','2','Medium','Assigned',3,4,NULL,UTC_TIMESTAMP() - INTERVAL 1 MONTH,UTC_TIMESTAMP() - INTERVAL 8 HOUR),
 (3,'NX-000003','External monitor not detected','My external monitor is not detected after restarting the docking station. I have reconnected the cables.','1','Low','Open',3,NULL,NULL,UTC_TIMESTAMP() - INTERVAL 5 HOUR,UTC_TIMESTAMP() - INTERVAL 5 HOUR),
 (4,'NX-000004','Mailbox storage warning','The mailbox is close to its storage limit and I need help archiving older project mail.','4','Critical','Pending',3,2,NULL,UTC_TIMESTAMP() - INTERVAL 8 DAY,UTC_TIMESTAMP() - INTERVAL 1 DAY),
 (5,'NX-000005','Shared drive access restored','A shared folder was not visible after the team permissions changed. Access was restored and verified with the requester.','3','Medium','Resolved',3,2,UTC_TIMESTAMP() - INTERVAL 7 DAY,UTC_TIMESTAMP() - INTERVAL 14 DAY,UTC_TIMESTAMP() - INTERVAL 7 DAY);
INSERT INTO ticket_assignments (ticket_id,technician_id,assigned_by) VALUES (1,2,1),(2,4,1),(4,2,1),(5,2,1);
INSERT INTO comments (ticket_id,user_id,body,created_at) VALUES
 (1,3,'The issue happens on both office Wi-Fi and home Wi-Fi.',UTC_TIMESTAMP() - INTERVAL 2 HOUR),
 (1,2,'I am checking the VPN profile and connection logs now. I will update you shortly.',UTC_TIMESTAMP() - INTERVAL 1 HOUR),
 (4,2,'I moved archived project mail to the online archive and confirmed space is available.',UTC_TIMESTAMP() - INTERVAL 20 HOUR),
 (5,2,'I restored the correct group permission and confirmed the folder is accessible.',UTC_TIMESTAMP() - INTERVAL 7 DAY);
