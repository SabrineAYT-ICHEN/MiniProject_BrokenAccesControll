-- RBAC Dashboard Database Schema

CREATE DATABASE IF NOT EXISTS rbac_dashboard;
USE rbac_dashboard;

-- Roles table
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT
);

-- Permissions table
CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);

-- Groups table
CREATE TABLE IF NOT EXISTS groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT
);

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- User-Role relationship
CREATE TABLE IF NOT EXISTS user_roles (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);

-- User-Permission relationship
CREATE TABLE IF NOT EXISTS user_permissions (
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (user_id, permission_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- User-Group relationship
CREATE TABLE IF NOT EXISTS user_groups (
    user_id INT NOT NULL,
    group_id INT NOT NULL,
    PRIMARY KEY (user_id, group_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE
);

-- Group-Permission relationship
CREATE TABLE IF NOT EXISTS group_permissions (
    group_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (group_id, permission_id),
    FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Sessions table for authentication
CREATE TABLE IF NOT EXISTS sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample data (minimum required for testing)
INSERT INTO roles (name, description) VALUES
('Admin', 'Full access to all resources'),
('Clinician', 'Can manage assigned appointments'),
('Nurse', 'Can view patient info only');

INSERT INTO permissions (name, description) VALUES
('appointments.view_all', 'View all appointments'),
('appointments.update_assigned', 'Update assigned appointments only'),
('users.manage', 'Manage user accounts');

INSERT INTO groups (name, description) VALUES
('Medical Staff', 'All medical personnel'),
('Admins', 'Administrative staff');

INSERT INTO users (name, email, password) VALUES
('Dr. Alice', 'alice@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'), -- password: password
('Bob Admin', 'bob@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'), -- password: password
('Nurse Carol', 'carol@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- password: password

INSERT INTO user_roles (user_id, role_id) VALUES
(1, 2), -- Dr. Alice is Clinician
(2, 1), -- Bob Admin is Admin
(3, 3); -- Nurse Carol is Nurse

INSERT INTO user_permissions (user_id, permission_id) VALUES
(1, 2), -- Dr. Alice can update assigned appointments
(2, 1), -- Bob Admin can view all appointments
(2, 3); -- Bob Admin can manage users

INSERT INTO user_groups (user_id, group_id) VALUES
(1, 1), -- Dr. Alice in Medical Staff
(2, 2), -- Bob Admin in Admins
(3, 1); -- Nurse Carol in Medical Staff

INSERT INTO group_permissions (group_id, permission_id) VALUES
(1, 2), -- Medical Staff can update assigned appointments
(2, 1), 
(2, 3); 

