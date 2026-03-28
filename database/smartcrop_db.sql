-- ============================================================
--  Smart Crop Planning System — Database Schema
--  AgTech Core | Updated Week 1
-- ============================================================

-- Users (farmers and admins)
CREATE TABLE users (
  user_id    INT          AUTO_INCREMENT PRIMARY KEY,
  user_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(255) UNIQUE NOT NULL,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('farmer','admin') DEFAULT 'farmer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Crops (managed by admin)
CREATE TABLE crops (
  crop_id        INT AUTO_INCREMENT PRIMARY KEY,
  crop_name      VARCHAR(100) NOT NULL,
  season         ENUM('wet','dry','both') NOT NULL,
  description    TEXT,
  ideal_temp_min DECIMAL(4,1),
  ideal_temp_max DECIMAL(4,1)
);

-- Market prices (admin updates these manually)
CREATE TABLE prices (
  price_id     INT AUTO_INCREMENT PRIMARY KEY,
  crop_id      INT NOT NULL,
  price_per_kg DECIMAL(8,2) NOT NULL,
  updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
);

-- Planting calendar (best months per crop)
CREATE TABLE calendar (
  calendar_id      INT AUTO_INCREMENT PRIMARY KEY,
  crop_id          INT NOT NULL,
  best_month_start TINYINT COMMENT '1=January, 12=December',
  best_month_end   TINYINT COMMENT '1=January, 12=December',
  notes            TEXT,
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
);

-- Farmer profiles (personalized farm input)
CREATE TABLE farmer_profiles (
  profile_id               INT AUTO_INCREMENT PRIMARY KEY,
  user_id                  INT NOT NULL UNIQUE,
  location                 VARCHAR(100),
  land_area_hectares       DECIMAL(5,2),
  soil_type                ENUM('clay','sandy','loam','silt','mixed'),
  water_source             ENUM('rain','irrigation','both'),
  current_crops            TEXT COMMENT 'Crops currently being planted',
  past_crops               TEXT COMMENT 'Crops planted in previous seasons',
  failed_crops             TEXT COMMENT 'Crops that did not do well',
  budget_range             ENUM('low','medium','high'),
  farming_experience_years INT,
  priority                 ENUM('maximize_profit','minimize_risk','both'),
  updated_at               TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Transactions (tracks what crops a farmer plans or has planted)
CREATE TABLE transactions (
  transaction_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  crop_id        INT NOT NULL,
  action         ENUM('planned','planted','harvested') DEFAULT 'planned',
  quantity_kg    DECIMAL(8,2),
  notes          TEXT,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
);