-- Subscription System Tables
USE email_verifier;

-- Subscription plans
CREATE TABLE subscription_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    billing_period ENUM('monthly', 'yearly') NOT NULL,
    credits_included INT NOT NULL,
    features JSON DEFAULT NULL,
    stripe_price_id VARCHAR(100) DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User subscriptions
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    stripe_subscription_id VARCHAR(100) UNIQUE DEFAULT NULL,
    stripe_customer_id VARCHAR(100) DEFAULT NULL,
    status ENUM('active', 'canceled', 'past_due', 'trialing', 'incomplete', 'unpaid') DEFAULT 'active',
    current_period_start TIMESTAMP NULL,
    current_period_end TIMESTAMP NULL,
    cancel_at_period_end BOOLEAN DEFAULT FALSE,
    canceled_at TIMESTAMP NULL,
    trial_start TIMESTAMP NULL,
    trial_end TIMESTAMP NULL,
    credits_used_this_period INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_stripe_subscription (stripe_subscription_id),
    INDEX idx_period_end (current_period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payment history
CREATE TABLE payment_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT DEFAULT NULL,
    stripe_payment_intent_id VARCHAR(100) DEFAULT NULL,
    stripe_invoice_id VARCHAR(100) DEFAULT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('succeeded', 'pending', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    invoice_url VARCHAR(500) DEFAULT NULL,
    receipt_url VARCHAR(500) DEFAULT NULL,
    metadata JSON DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_subscription_id (subscription_id),
    INDEX idx_status (status),
    INDEX idx_stripe_payment (stripe_payment_intent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Stripe webhooks log
CREATE TABLE stripe_webhooks (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(100) UNIQUE NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    payload JSON NOT NULL,
    processed BOOLEAN DEFAULT FALSE,
    error_message TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    INDEX idx_event_id (event_id),
    INDEX idx_event_type (event_type),
    INDEX idx_processed (processed),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default subscription plans
INSERT INTO subscription_plans (name, slug, description, price, billing_period, credits_included, features, sort_order) VALUES
('Free', 'free', 'Perfect for trying out our service', 0.00, 'monthly', 100, JSON_ARRAY(
    '100 verifications per month',
    'Basic email validation',
    'API access',
    'Email support'
), 0),

('Starter', 'starter', 'Great for small businesses', 19.00, 'monthly', 5000, JSON_ARRAY(
    '5,000 verifications per month',
    'Full email validation',
    'API access',
    'Bulk processing',
    'Priority email support',
    'Export results'
), 1),

('Professional', 'professional', 'For growing teams', 49.00, 'monthly', 15000, JSON_ARRAY(
    '15,000 verifications per month',
    'Advanced validation',
    'API access',
    'Bulk processing',
    'Webhooks',
    'Priority support',
    'Custom integrations',
    'Detailed analytics'
), 2),

('Business', 'business', 'For high-volume users', 99.00, 'monthly', 40000, JSON_ARRAY(
    '40,000 verifications per month',
    'Premium validation',
    'Dedicated API access',
    'Advanced bulk processing',
    'Webhooks',
    'Phone & email support',
    'Custom integrations',
    'Advanced analytics',
    'SLA guarantee'
), 3),

('Enterprise', 'enterprise', 'Custom solutions for large organizations', 299.00, 'monthly', 150000, JSON_ARRAY(
    '150,000+ verifications per month',
    'Premium validation',
    'Dedicated infrastructure',
    'Custom API limits',
    'Advanced bulk processing',
    'Webhooks',
    '24/7 phone support',
    'Custom integrations',
    'Advanced analytics',
    'SLA guarantee',
    'Dedicated account manager'
), 4);

-- Add subscription_id to users table for current active subscription
ALTER TABLE users ADD COLUMN subscription_id INT DEFAULT NULL AFTER subscription_tier;
ALTER TABLE users ADD FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL;

-- Update users table subscription_tier to match plan slugs
ALTER TABLE users MODIFY subscription_tier VARCHAR(50) DEFAULT 'free';
