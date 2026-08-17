-- ============================================================
-- CryptoVault (Educational Demo) - Database Schema
-- Compatible with MySQL / MariaDB (XAMPP, InfinityFree, cPanel)
--
-- IMPORTANT: This is an EDUCATIONAL SIMULATION.
-- All balances are virtual "practice" USDT. No real money,
-- no real blockchain, no admin-controlled trade outcomes.
-- ============================================================

-- If your host already created a database for you (common on
-- shared hosting like InfinityFree), DELETE the two lines below
-- and just run the CREATE TABLE statements inside your database.
CREATE DATABASE IF NOT EXISTS cryptovault_new CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cryptovault_new;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS trades;
DROP TABLE IF EXISTS login_history;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS investments;
DROP TABLE IF EXISTS plans;
DROP TABLE IF EXISTS kyc_requests;
DROP TABLE IF EXISTS ledger;
DROP TABLE IF EXISTS wallets;
DROP TABLE IF EXISTS deposit_addresses;
DROP TABLE IF EXISTS admin_logs;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Users ----------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uid VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  otp VARCHAR(6) NULL,
  verified TINYINT(1) NOT NULL DEFAULT 0,
  kyc_status ENUM('not_submitted','pending','approved','rejected') NOT NULL DEFAULT 'not_submitted',
  referral_code VARCHAR(32) NOT NULL UNIQUE,
  referred_by VARCHAR(32) NULL,
  two_factor TINYINT(1) NOT NULL DEFAULT 0,
  account_type ENUM('demo','real') NOT NULL DEFAULT 'real',
  available DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  frozen DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  blocked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_email (email),
  INDEX idx_users_uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Wallets ----------
CREATE TABLE wallets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  available DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  frozen DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  deposit_address VARCHAR(120) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_wallets_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Ledger (transactions) ----------
CREATE TABLE ledger (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('recharge','withdraw','investment','profit','commission','transfer','trade','adjustment') NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  status ENUM('pending','approved','rejected','completed') NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ledger_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_ledger_user (user_id),
  INDEX idx_ledger_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- KYC ----------
CREATE TABLE kyc_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  country VARCHAR(100) NOT NULL,
  doc_type VARCHAR(50) NOT NULL,
  front_file MEDIUMTEXT NULL,
  back_file MEDIUMTEXT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  rejection_reason TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kyc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_kyc_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Investment plans ----------
CREATE TABLE plans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  days INT NOT NULL,
  daily_rate DECIMAL(5,2) NOT NULL,
  min_amount DECIMAL(18,2) NOT NULL,
  max_amount DECIMAL(18,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Investments ----------
CREATE TABLE investments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  plan_id INT NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  profit DECIMAL(18,2) NOT NULL,
  status ENUM('active','completed') NOT NULL DEFAULT 'active',
  started_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  CONSTRAINT fk_investments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_investments_plan FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE CASCADE,
  INDEX idx_investments_user (user_id),
  INDEX idx_investments_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Notifications ----------
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Login history ----------
CREATE TABLE login_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  ip VARCHAR(45) NOT NULL,
  device VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logins_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_logins_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Admin logs ----------
CREATE TABLE admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_name VARCHAR(120) NOT NULL,
  action VARCHAR(255) NOT NULL,
  target_uid VARCHAR(32) NULL,
  reason TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Deposit addresses (display only, virtual) ----------
CREATE TABLE deposit_addresses (
  network VARCHAR(32) PRIMARY KEY,
  address VARCHAR(190) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Trades (virtual practice trades) ----------
CREATE TABLE trades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  asset VARCHAR(64) NOT NULL,
  direction VARCHAR(16) NOT NULL,
  entry_price DECIMAL(18,6) NOT NULL,
  exit_price DECIMAL(18,6) NOT NULL,
  investment_amount DECIMAL(18,2) NOT NULL,
  leverage INT NOT NULL DEFAULT 1,
  tp_percent DECIMAL(8,2) NOT NULL DEFAULT 0,
  sl_percent DECIMAL(8,2) NOT NULL DEFAULT 0,
  profit_loss DECIMAL(18,2) NOT NULL DEFAULT 0,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  result ENUM('win','loss','pending') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  CONSTRAINT fk_trades_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_trades_user (user_id),
  INDEX idx_trades_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Support tickets ----------
CREATE TABLE support_tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subject VARCHAR(200) NOT NULL,
  status ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_tickets_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  sender ENUM('user','admin') NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_msg_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
  INDEX idx_msg_ticket (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== SEED DATA ====================
-- Passwords below are bcrypt hashes.
--   admin@cryptovault.io  ->  admin123
--   demo@cryptovault.io   ->  demo123
-- CHANGE THESE before showing anyone. See install guide.

INSERT INTO users (uid, name, email, password_hash, role, verified, kyc_status, referral_code, account_type, available, frozen)
VALUES
('100001', 'CryptoVault Admin', 'admin@cryptovault.io', '$2b$12$lpvVFK2mQQlZPNNg.QSUlOrJfnYm.I8vZXvsq1y6/HhGjSlkdHzDq', 'admin', 1, 'approved', 'ADMIN10', 'real', 0.00, 0.00),
('20000002', 'Test User', 'demo@cryptovault.io', '$2b$12$w9hqOM7y17spMjyBu7iRfu5lKibhSLe7SzBYbEawd3xpLlXswNdAi', 'user', 1, 'not_submitted', 'DEMO22', 'real', 0.00, 0.00);

INSERT INTO wallets (user_id, available, frozen, deposit_address) VALUES
(1, 0.00, 0.00, 'TVaultAdmin6fgR1QpDemo'),
(2, 0.00, 0.00, 'TVaultDemo98xQk7LearnOnly');

INSERT INTO plans (name, days, daily_rate, min_amount, max_amount) VALUES
('Starter AI', 7, 1.20, 100.00, 999.00),
('Quant Alpha', 14, 1.80, 1000.00, 4999.00),
('Vault Prime', 30, 2.40, 5000.00, 50000.00);

INSERT INTO deposit_addresses (network, address) VALUES
('TRC20','TJ9xDemoWalletAddr3kQ8vN2mPzXr7sB4cT'),
('ERC20','0xDemo9f3A1c2B4d5E6f7890AbCdEf1234567890'),
('BEP20','0xBEPDemo1A2b3C4d5E6f7890aBcDeF09876543');
