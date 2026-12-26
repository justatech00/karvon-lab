-- Three isolated databases on one engine. Each service user can touch only
-- its own database, so exploiting SQLi in one service never exposes another.

-- ========================= PORTAL (customers) =========================
CREATE DATABASE IF NOT EXISTS portal_db;
CREATE USER IF NOT EXISTS 'portal_user'@'%' IDENTIFIED BY 'portal_pass_7f3a';
GRANT SELECT, INSERT, UPDATE ON portal_db.* TO 'portal_user'@'%';

USE portal_db;
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL,
  password VARCHAR(128) NOT NULL,
  full_name VARCHAR(128),
  company VARCHAR(128)
);
INSERT INTO customers (username, password, full_name, company) VALUES
  ('a.yusupov',  'Tashkent#2023',  'Aziz Yusupov',   'Yusupov Trading LLC'),
  ('m.rashidova','spring2022',     'Malika Rashidova','Samarkand Textiles'),
  ('o.toshmatov','parol123',       'Otabek Toshmatov','Fergana Agro Export');

-- Customer-only flag. Reached by SQLi auth bypass; reveals nothing else.
CREATE TABLE portal_notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  note TEXT
);
INSERT INTO portal_notes (note) VALUES
  ('Welcome to the Karvon customer portal. KARVON{sqli_auth_bypass_portal}');

-- ========================= API (shipments + staff) =========================
CREATE DATABASE IF NOT EXISTS api_db;
CREATE USER IF NOT EXISTS 'api_user'@'%' IDENTIFIED BY 'api_pass_9c21';
GRANT SELECT ON api_db.* TO 'api_user'@'%';

USE api_db;
CREATE TABLE shipments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref VARCHAR(32) NOT NULL,
  origin VARCHAR(64),
  destination VARCHAR(64),
  status VARCHAR(32),
  weight_kg INT
);
INSERT INTO shipments (ref, origin, destination, status, weight_kg) VALUES
  ('KRV1001','Tashkent','Almaty','In transit',1200),
  ('KRV1002','Samarkand','Bishkek','Delivered',450),
  ('KRV1003','Bukhara','Dushanbe','Customs hold',890),
  ('KRV1004','Andijan','Osh','In transit',230);

-- Staff accounts. The UNION SQLi dumps this table. Passwords are stored as
-- unsalted MD5 (a deliberately weak scheme) so the hash cracks with rockyou
-- and unlocks the ops panel -> the next link in the chain.
CREATE TABLE staff_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL,
  pass_md5 CHAR(32) NOT NULL,
  role VARCHAR(32)
);
INSERT INTO staff_users (username, pass_md5, role) VALUES
  ('d.karimov', 'edd7b161ef6b97f3802683e0bce187db', 'ops-engineer'),   -- silkroad
  ('svc_report','5f4dcc3b5aa765d61d8327deb882cf99', 'reporting');       -- password

-- ========================= BLOG (comments) =========================
CREATE DATABASE IF NOT EXISTS blog_db;
CREATE USER IF NOT EXISTS 'blog_user'@'%' IDENTIFIED BY 'blog_pass_4e88';
GRANT SELECT, INSERT ON blog_db.* TO 'blog_user'@'%';

USE blog_db;
CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  author VARCHAR(64),
  body TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO comments (author, body) VALUES
  ('Karvon Team','Great to see our new Almaty route live!'),
  ('Sardor','Any plans for a Moscow corridor next year?');

FLUSH PRIVILEGES;
