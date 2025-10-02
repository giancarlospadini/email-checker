-- Email Verification Service Database Schema
-- Similar to ZeroBounce functionality

CREATE DATABASE IF NOT EXISTS email_verifier;
USE email_verifier;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    api_key VARCHAR(64) UNIQUE NOT NULL,
    credits INT DEFAULT 100,
    subscription_tier ENUM('free', 'starter', 'professional', 'enterprise') DEFAULT 'free',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(64) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'suspended', 'deleted') DEFAULT 'active',
    INDEX idx_api_key (api_key),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Email validations table
CREATE TABLE validations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(255) NOT NULL,
    status ENUM('valid', 'invalid', 'risky', 'unknown', 'disposable', 'catch-all', 'spam-trap') NOT NULL,
    sub_status VARCHAR(50) DEFAULT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    domain VARCHAR(255) NOT NULL,
    mx_found BOOLEAN DEFAULT FALSE,
    mx_record VARCHAR(255) DEFAULT NULL,
    smtp_provider VARCHAR(100) DEFAULT NULL,
    is_disposable BOOLEAN DEFAULT FALSE,
    is_role_account BOOLEAN DEFAULT FALSE,
    is_free_email BOOLEAN DEFAULT FALSE,
    did_you_mean VARCHAR(255) DEFAULT NULL,
    processing_time_ms INT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Batch jobs table
CREATE TABLE batch_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    job_uuid VARCHAR(36) UNIQUE NOT NULL,
    filename VARCHAR(255) NOT NULL,
    total_emails INT DEFAULT 0,
    processed INT DEFAULT 0,
    valid_count INT DEFAULT 0,
    invalid_count INT DEFAULT 0,
    risky_count INT DEFAULT 0,
    unknown_count INT DEFAULT 0,
    status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    file_path VARCHAR(500) DEFAULT NULL,
    result_file_path VARCHAR(500) DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    auto_delete_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_job_uuid (job_uuid),
    INDEX idx_auto_delete (auto_delete_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Credit transactions table
CREATE TABLE credit_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount INT NOT NULL,
    type ENUM('purchase', 'usage', 'refund', 'bonus', 'adjustment') NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    balance_before INT NOT NULL,
    balance_after INT NOT NULL,
    reference_id VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payment transactions table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_id VARCHAR(100) UNIQUE NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    credits_purchased INT NOT NULL,
    payment_method VARCHAR(50) DEFAULT NULL,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_provider VARCHAR(50) DEFAULT NULL,
    provider_response TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- API usage logs
CREATE TABLE api_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    endpoint VARCHAR(100) NOT NULL,
    method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    request_data TEXT DEFAULT NULL,
    response_code INT DEFAULT NULL,
    response_time_ms INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_endpoint (endpoint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Disposable email domains database
CREATE TABLE disposable_domains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    domain VARCHAR(255) UNIQUE NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Free email providers
CREATE TABLE free_email_providers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    domain VARCHAR(255) UNIQUE NOT NULL,
    provider_name VARCHAR(100) DEFAULT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Role-based email patterns
CREATE TABLE role_patterns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pattern VARCHAR(100) UNIQUE NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- System settings
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default data for free email providers
INSERT INTO free_email_providers (domain, provider_name) VALUES
('gmail.com', 'Gmail'),
('yahoo.com', 'Yahoo'),
('hotmail.com', 'Hotmail'),
('outlook.com', 'Outlook'),
('live.com', 'Microsoft Live'),
('aol.com', 'AOL'),
('icloud.com', 'iCloud'),
('mail.com', 'Mail.com'),
('protonmail.com', 'ProtonMail'),
('zoho.com', 'Zoho');

-- Insert default role patterns
INSERT INTO role_patterns (pattern, description) VALUES
('admin', 'Administrator email'),
('support', 'Support email'),
('info', 'Information email'),
('contact', 'Contact email'),
('sales', 'Sales email'),
('marketing', 'Marketing email'),
('noreply', 'No-reply email'),
('no-reply', 'No-reply email'),
('hello', 'General greeting email'),
('help', 'Help desk email'),
('office', 'Office email'),
('billing', 'Billing email'),
('abuse', 'Abuse email'),
('webmaster', 'Webmaster email'),
('postmaster', 'Postmaster email');

-- Insert some common disposable domains
INSERT INTO disposable_domains (domain) VALUES
('tempmail.com'),
('10minutemail.com'),
('guerrillamail.com'),
('mailinator.com'),
('sharklasers.com'),
('throwaway.email'),
('yopmail.com'),
('temp-mail.org'),
('fakeinbox.com'),
('trashmail.com');

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('free_tier_credits', '100', 'Monthly credits for free tier'),
('data_retention_days', '30', 'Days before auto-deleting user data'),
('api_rate_limit', '100', 'API requests per minute'),
('max_batch_size', '100000', 'Maximum emails per batch upload'),
('smtp_timeout_seconds', '10', 'SMTP connection timeout'),
('min_credit_purchase', '2000', 'Minimum credits for purchase');
