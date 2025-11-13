CREATE TABLE IF NOT EXISTS accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255),
  email VARCHAR(255) UNIQUE,
  role VARCHAR(100),
  status VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor VARCHAR(255),
  action VARCHAR(500),
  target_type VARCHAR(100),
  target_id INT,
  severity VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS system_metrics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  metric_name VARCHAR(255),
  value FLOAT,
  ts TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS approvals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_id INT,
  requested_by INT,
  decision VARCHAR(50),
  reason TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  decision_at TIMESTAMP NULL
);

INSERT INTO accounts (name,email,role,status) VALUES
('Stephen Okon','stephen@example.com','Admin','active'),
('Austine Okon','austine@example.com','Moderator','active'),
('Jane Doe','jane@example.com','Viewer','active');

INSERT INTO audit_logs (actor,action,target_type,severity) VALUES
('System','Initial import','system','info');

INSERT INTO system_metrics (metric_name,value) VALUES
('CPU Usage',42.5),
('Memory Usage',67.8);
