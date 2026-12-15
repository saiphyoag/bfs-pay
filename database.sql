-- WARNING: this resets the BFS database (drops old tables).
CREATE DATABASE IF NOT EXISTS bfs_db CHARACTER SET utf8mb4;
USE bfs_db;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS audit_log,loan_schedule,loan,loan_product,txn,transaction,account,customer,setting;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE customer(
  id_customer INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL, phone VARCHAR(30) NOT NULL UNIQUE, email VARCHAR(120) NOT NULL UNIQUE,
  address VARCHAR(255), username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL, pin_hash VARCHAR(255) NULL,
  role ENUM('customer','admin') DEFAULT 'customer',
  status ENUM('active','suspended') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, last_login DATETIME NULL
) ENGINE=InnoDB;
CREATE TABLE account(
  id_account INT AUTO_INCREMENT PRIMARY KEY, account_no VARCHAR(16) NOT NULL UNIQUE,
  id_customer INT NOT NULL, account_type ENUM('Savings','Current','Fixed') DEFAULT 'Savings',
  balance DECIMAL(15,2) NOT NULL DEFAULT 0, status ENUM('active','frozen','closed') DEFAULT 'active',
  opened_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE txn(
  id_txn INT AUTO_INCREMENT PRIMARY KEY, txn_ref VARCHAR(24) NOT NULL UNIQUE,
  type ENUM('cash_in','cash_out','transfer','loan_disbursement','loan_repayment') NOT NULL,
  from_account INT NULL, to_account INT NULL, amount DECIMAL(15,2) NOT NULL,
  note VARCHAR(255) NULL, status ENUM('success','failed') DEFAULT 'success',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(from_account) REFERENCES account(id_account), FOREIGN KEY(to_account) REFERENCES account(id_account)
) ENGINE=InnoDB;
CREATE TABLE loan_product(
  id_product INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, interest_rate DECIMAL(5,2) NOT NULL,
  min_amount DECIMAL(15,2) NOT NULL, max_amount DECIMAL(15,2) NOT NULL, max_term INT NOT NULL, active TINYINT DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE loan(
  id_loan INT AUTO_INCREMENT PRIMARY KEY, id_customer INT NOT NULL, id_product INT NOT NULL, id_account INT NOT NULL,
  amount DECIMAL(15,2) NOT NULL, interest_rate DECIMAL(5,2) NOT NULL, term INT NOT NULL,
  purpose VARCHAR(255), monthly_income DECIMAL(15,2) NOT NULL,
  status ENUM('pending','approved','rejected','active','paid') DEFAULT 'pending',
  remarks VARCHAR(255) NULL, applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL, disbursed_at DATETIME NULL, decided_by INT NULL,
  FOREIGN KEY(id_customer) REFERENCES customer(id_customer),
  FOREIGN KEY(id_product) REFERENCES loan_product(id_product),
  FOREIGN KEY(id_account) REFERENCES account(id_account)
) ENGINE=InnoDB;
CREATE TABLE loan_schedule(
  id_sched INT AUTO_INCREMENT PRIMARY KEY, id_loan INT NOT NULL, no INT NOT NULL, due_date DATE NOT NULL,
  principal DECIMAL(15,2) NOT NULL, interest DECIMAL(15,2) NOT NULL, total DECIMAL(15,2) NOT NULL,
  status ENUM('pending','paid') DEFAULT 'pending', paid_at DATETIME NULL,
  FOREIGN KEY(id_loan) REFERENCES loan(id_loan) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE setting(k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL) ENGINE=InnoDB;
CREATE TABLE audit_log(id INT AUTO_INCREMENT PRIMARY KEY, actor INT, action VARCHAR(60), detail VARCHAR(255), created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
INSERT INTO setting VALUES('daily_limit','5000000');
INSERT INTO loan_product(name,interest_rate,min_amount,max_amount,max_term) VALUES
('Personal Loan',16,100000,10000000,36),('Business Loan',14,500000,50000000,60),
('Education Loan',10,100000,20000000,48),('Vehicle Loan',13,1000000,100000000,60);
