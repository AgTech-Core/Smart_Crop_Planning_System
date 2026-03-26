CREATE TABLE users (
  user_id    INT          PRIMARY KEY,
  user_name  VARCHAR(100),
  email      VARCHAR(255) UNIQUE,
  password   VARCHAR(255),
  role       VARCHAR(50),
  created_at TIMESTAMP
);

CREATE TABLE calendar (
  calendar_id      INT PRIMARY KEY,
  best_month_start VARCHAR(20),
  best_month_end   VARCHAR(20)
);

CREATE TABLE prices (
  price_id     INT PRIMARY KEY,
  price_per_kg DECIMAL,
  updated_at   TIMESTAMP,
  calendar_id  INT,
  FOREIGN KEY (calendar_id) REFERENCES calendar(calendar_id)
);

CREATE TABLE crops (
  crop_id        INT PRIMARY KEY,
  crop_name      VARCHAR(100),
  season         VARCHAR(50),
  description    TEXT,
  ideal_temp_min DECIMAL,
  ideal_temp_max DECIMAL,
  price_id       INT,
  FOREIGN KEY (price_id) REFERENCES prices(price_id)
);

CREATE TABLE transactions (
  transaction_id INT PRIMARY KEY AUTO_INCREMENT,
  user_id        INT,
  crop_id        INT,
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
);
