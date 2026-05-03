CREATE DATABASE IF NOT EXISTS expense_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expense_tracker;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS expenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS budgets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    month VARCHAR(7) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    UNIQUE KEY unique_user_month (user_id, month),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ===== Demo Data =====
-- Demo credentials: email: demo@example.com / password: demo123
INSERT IGNORE INTO users (id, name, email, password) VALUES (
    1,
    'Demo User',
    'demo@example.com',
    '$2y$10$AMlmmUN29lQNadpUHzTlWuCi2vJypWuplmHc9Mtooo9a1aM4oQ0aK'
);

-- Budget for current month
INSERT IGNORE INTO budgets (user_id, month, amount) VALUES
    (1, DATE_FORMAT(CURDATE(), '%Y-%m'), 2000.00);

-- Sample expenses (relative to current month)
INSERT IGNORE INTO expenses (user_id, amount, category, description, date) VALUES
    (1, 45.50,  'Food',          'Grocery shopping',         DATE_FORMAT(CURDATE(), '%Y-%m-02')),
    (1, 12.99,  'Food',          'Lunch at cafe',            DATE_FORMAT(CURDATE(), '%Y-%m-04')),
    (1, 320.00, 'Bills',         'Electricity bill',         DATE_FORMAT(CURDATE(), '%Y-%m-05')),
    (1, 89.00,  'Shopping',      'New shoes',                DATE_FORMAT(CURDATE(), '%Y-%m-07')),
    (1, 15.00,  'Entertainment', 'Netflix subscription',     DATE_FORMAT(CURDATE(), '%Y-%m-08')),
    (1, 60.00,  'Travel',        'Uber rides',               DATE_FORMAT(CURDATE(), '%Y-%m-10')),
    (1, 35.00,  'Health',        'Pharmacy',                 DATE_FORMAT(CURDATE(), '%Y-%m-11')),
    (1, 22.50,  'Food',          'Dinner with friends',      DATE_FORMAT(CURDATE(), '%Y-%m-13')),
    (1, 150.00, 'Shopping',      'Clothes',                  DATE_FORMAT(CURDATE(), '%Y-%m-14')),
    (1, 9.99,   'Entertainment', 'Spotify',                  DATE_FORMAT(CURDATE(), '%Y-%m-15')),
    (1, 75.00,  'Bills',         'Internet bill',            DATE_FORMAT(CURDATE(), '%Y-%m-16')),
    (1, 200.00, 'Travel',        'Weekend trip fuel',        DATE_FORMAT(CURDATE(), '%Y-%m-18')),
    (1, 18.00,  'Food',          'Coffee & snacks',          DATE_FORMAT(CURDATE(), '%Y-%m-20')),
    (1, 50.00,  'Health',        'Gym membership',           DATE_FORMAT(CURDATE(), '%Y-%m-21')),
    (1, 30.00,  'Others',        'Miscellaneous',            DATE_FORMAT(CURDATE(), '%Y-%m-22'));
