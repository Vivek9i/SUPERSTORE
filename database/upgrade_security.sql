USE superstore_db;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED,
  action VARCHAR(100) NOT NULL,
  details TEXT,
  ip_address VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_created(created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE coupons
  MODIFY discount_percent DECIMAL(5,2) NOT NULL,
  MODIFY maximum_discount DECIMAL(10,2) NULL,
  MODIFY minimum_amount DECIMAL(10,2) NOT NULL DEFAULT 0;
