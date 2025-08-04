
-- Admin Table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL
);

INSERT INTO admins (email, password, name) VALUES (
    'admin@example.com',
    '$2y$10$eImGQXE1sE8a1zQBlGlGNe.Q6Z0O0Q6J2JkNv1ZsJzqUOI55Z5FP6G',
    'Admin'
);

-- Employees Table
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    designation VARCHAR(100),
    email VARCHAR(100),
    leave_balance INT,
    photo VARCHAR(255)
);

-- Leave Types Table
CREATE TABLE leave_type (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    description TEXT
);

-- Leave Requests Table
CREATE TABLE leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT,
    leave_type_id INT,
    start_date DATE,
    end_date DATE,
    status VARCHAR(50),
    reason TEXT
);
