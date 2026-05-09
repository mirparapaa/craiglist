-- Create database

USE craigslist_malaysia;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100),
    phone VARCHAR(20),
    profile_picture VARCHAR(500),
    is_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Posts table
CREATE TABLE IF NOT EXISTS posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2),
    category ENUM('housing', 'jobs', 'services', 'community', 'promotion') NOT NULL,
    location VARCHAR(100),
    city VARCHAR(50),
    images JSON,
    user_id INT NOT NULL,
    status ENUM('pending', 'active', 'sold', 'expired') DEFAULT 'pending',
    is_featured BOOLEAN DEFAULT FALSE,
    views INT DEFAULT 0,
    expires_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Jobs table (extended from posts)
CREATE TABLE IF NOT EXISTS job_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    company VARCHAR(100),
    job_type ENUM('full-time', 'part-time', 'contract', 'internship'),
    salary_range VARCHAR(50),
    experience_required VARCHAR(100),
    qualifications TEXT,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- Community posts
CREATE TABLE IF NOT EXISTS community_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50),
    likes INT DEFAULT 0,
    comments INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Comments
CREATE TABLE IF NOT EXISTS comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Favorites
CREATE TABLE IF NOT EXISTS favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (user_id, post_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- Messages
CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    post_id INT,
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    icon VARCHAR(50),
    description TEXT,
    parent_id INT,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Insert default categories
INSERT INTO categories (name, icon, description) VALUES
('Housing', 'fa-home', 'Apartments, houses, rooms for rent and sale'),
('Jobs', 'fa-briefcase', 'Full-time, part-time, and freelance work'),
('Services', 'fa-concierge-bell', 'Moving, repair, tutoring and other services'),
('Community', 'fa-users', 'Events, groups, and activities'),
('Promotion', 'fa-tag', 'Items for sale like furniture, electronics, cars');

-- Insert sample data
INSERT INTO users (email, password, name, phone, is_verified) VALUES
('ali@gmail.com', 'Ali123awesome', 'Ali Ahmad', '0123456789', TRUE),
('siti@gmail.com', 'Siti456great', 'Siti Nurhaliza', '0134567890', TRUE),
('ahmad@gmail.com', 'Ahmad789good', 'Ahmad Hassan', '0145678901', FALSE);

INSERT INTO posts (title, description, price, category, location, user_id, status) VALUES
('Double Storey Bungalow (50 x 90)', 'Beautiful bungalow in Taman Parkland', 843000.00, 'housing', 'Batu Pahat', 1, 'active'),
('Marketing Manager Position', 'Full-time marketing manager role', 8000.00, 'jobs', 'Kuala Lumpur', 2, 'active'),
('Beauty Therapist Needed', 'Full-time beauty therapist for clinic', 3500.00, 'jobs', 'Petaling Jaya', 3, 'active'),
('Classic Suburban Dream House', 'Two-story home with beautiful design', 750000.00, 'housing', 'Subang Jaya', 1, 'active');

INSERT INTO community_posts (user_id, content, category, likes, comments) VALUES
(1, 'Haritu ada fresh grad datang interview buat kerja BUT PLOT TWIST dia islah...', 'Malaysian Salary Gap', 47, 79),
(2, 'ALWAYS READ YOUR JOB OFFER CONTRACT! DO NOT SIMPLY ACCEPT UNTIL YOU THOROUGHLY UNDERSTAND...', 'Fresh Grad Wajib Tahu', 50, 11);

-- Create indexes for better performance
CREATE INDEX idx_posts_category ON posts(category);
CREATE INDEX idx_posts_status ON posts(status);
CREATE INDEX idx_posts_user ON posts(user_id);
CREATE INDEX idx_posts_location ON posts(location);
CREATE INDEX idx_posts_created ON posts(created_at);