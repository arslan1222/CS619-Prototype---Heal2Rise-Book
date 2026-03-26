-- Create database
-- CREATE DATABASE heal2rise_book;
USE heal2rise_book;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    age INT,
    gender ENUM('Male', 'Female', 'Other'),
    contact VARCHAR(20),
    address TEXT,
    issue_type ENUM('Depression', 'Family Issues', 'Marital Issues', 'Hopelessness', 'Other'),
    issue_description TEXT,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Active', 'Inactive', 'Verified', 'Rejected') DEFAULT 'Pending',
    profile_image VARCHAR(255),
    last_login TIMESTAMP NULL
);

-- NGOs table
CREATE TABLE ngos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ngo_name VARCHAR(200) NOT NULL,
    registration_no VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    contact_person VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20),
    address TEXT,
    specialization ENUM('Mental Health', 'Family Counseling', 'Women Empowerment', 'Youth Support', 'General'),
    description TEXT,
    website VARCHAR(255),
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Verified', 'Rejected', 'Active', 'Inactive') DEFAULT 'Pending',
    verified_by_admin INT,
    verification_date TIMESTAMP NULL
);

-- Team members (NGO staff)
CREATE TABLE team_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ngo_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    designation VARCHAR(100),
    specialization VARCHAR(100),
    email VARCHAR(100),
    contact VARCHAR(20),
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    FOREIGN KEY (ngo_id) REFERENCES ngos(id) ON DELETE CASCADE
);

-- Cases table
CREATE TABLE cases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    ngo_id INT NOT NULL,
    assigned_team_member_id INT,
    case_title VARCHAR(200) NOT NULL,
    case_description TEXT,
    severity ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
    status ENUM('Open', 'In Progress', 'Under Review', 'Resolved', 'Closed') DEFAULT 'Open',
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolution_date TIMESTAMP NULL,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ngo_id) REFERENCES ngos(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_team_member_id) REFERENCES team_members(id) ON DELETE SET NULL
);

-- Progress tracking
CREATE TABLE progress_tracking (
    id INT PRIMARY KEY AUTO_INCREMENT,
    case_id INT NOT NULL,
    team_member_id INT NOT NULL,
    progress_date DATE NOT NULL,
    mental_health_score INT CHECK (mental_health_score BETWEEN 1 AND 10),
    progress_notes TEXT,
    recommendations TEXT,
    next_session_date DATE,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (team_member_id) REFERENCES team_members(id) ON DELETE CASCADE
);

-- Skills tracking
CREATE TABLE skills_tracking (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    skill_type ENUM('Technical', 'Soft', 'Vocational', 'Life Skills'),
    current_level ENUM('Beginner', 'Intermediate', 'Advanced', 'Expert'),
    target_level ENUM('Beginner', 'Intermediate', 'Advanced', 'Expert'),
    start_date DATE,
    completed_date DATE NULL,
    status ENUM('Not Started', 'In Progress', 'Completed', 'Abandoned'),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin table
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Super Admin', 'Admin', 'Moderator') DEFAULT 'Admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (password: admin123)
INSERT INTO admins (username, email, password, full_name, role) 
VALUES ('admin', 'admin@heal2rise.com', '$2y$10$YourHashedPasswordHere', 'System Administrator', 'Super Admin');

-- Sessions table
CREATE TABLE sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    case_id INT NOT NULL,
    session_date DATE NOT NULL,
    session_type ENUM('Counseling', 'Therapy', 'Support', 'Skill Training'),
    duration_minutes INT,
    notes TEXT,
    conducted_by INT NOT NULL,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (conducted_by) REFERENCES team_members(id) ON DELETE CASCADE
);