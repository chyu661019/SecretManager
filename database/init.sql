-- Secret Manager Database Schema
CREATE DATABASE IF NOT EXISTS secret_manager;
USE secret_manager;

-- Secrets table
CREATE TABLE IF NOT EXISTS secrets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    secret_name VARCHAR(255) NOT NULL,
    secret_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secret_name (secret_name),
    INDEX idx_updated_at (updated_at)
);

-- Secret items table (for key-value pairs)
CREATE TABLE IF NOT EXISTS secret_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    secret_id INT NOT NULL,
    item_key VARCHAR(255) NOT NULL,
    item_value TEXT NOT NULL,
    is_password_protected BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (secret_id) REFERENCES secrets(id) ON DELETE CASCADE,
    INDEX idx_secret_id (secret_id),
    INDEX idx_item_key (item_key)
);

-- Insert sample data for testing
INSERT INTO secrets (secret_name, secret_description) VALUES 
('API Keys', 'Various API keys for external services'),
('Database Credentials', 'Production database connection details');

INSERT INTO secret_items (secret_id, item_key, item_value, is_password_protected) VALUES 
(1, 'github_token', 'ghp_1234567890abcdef', TRUE),
(1, 'api_endpoint', 'https://api.github.com', FALSE),
(2, 'db_host', 'prod-db.example.com', FALSE),
(2, 'db_password', 'super_secure_password_123', TRUE);

-- Logs table for tracking actions
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NOT NULL,
    target_id INT,
    target_name VARCHAR(255),
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action (action),
    INDEX idx_target_type (target_type),
    INDEX idx_created_at (created_at)
);
