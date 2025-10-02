<?php

namespace EmailVerifier;

/**
 * Authentication and user management
 */
class Auth
{
    /**
     * Register a new user
     */
    public static function register(string $email, string $password): array
    {
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid email format'];
        }

        // Check if user already exists
        $existing = Database::fetchOne('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existing) {
            return ['success' => false, 'error' => 'Email already registered'];
        }

        // Validate password
        if (strlen($password) < 8) {
            return ['success' => false, 'error' => 'Password must be at least 8 characters'];
        }

        // Generate API key
        $apiKey = self::generateApiKey();
        $verificationToken = bin2hex(random_bytes(32));

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        try {
            $userId = Database::insert('users', [
                'email' => $email,
                'password_hash' => $passwordHash,
                'api_key' => $apiKey,
                'credits' => 100, // Free tier credits
                'subscription_tier' => 'free',
                'verification_token' => $verificationToken,
                'email_verified' => false,
                'status' => 'active'
            ]);

            // Log initial credits
            Database::insert('credit_transactions', [
                'user_id' => $userId,
                'amount' => 100,
                'type' => 'bonus',
                'description' => 'Free tier welcome credits',
                'balance_before' => 0,
                'balance_after' => 100
            ]);

            return [
                'success' => true,
                'user_id' => $userId,
                'api_key' => $apiKey,
                'verification_token' => $verificationToken
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    /**
     * Login user
     */
    public static function login(string $email, string $password): array
    {
        $user = Database::fetchOne(
            'SELECT id, email, password_hash, api_key, credits, status FROM users WHERE email = ?',
            [$email]
        );

        if (!$user) {
            return ['success' => false, 'error' => 'Invalid credentials'];
        }

        if ($user['status'] !== 'active') {
            return ['success' => false, 'error' => 'Account is suspended or deleted'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'error' => 'Invalid credentials'];
        }

        // Update last login
        Database::update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);

        // Create session
        session_start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['logged_in'] = true;

        return [
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'api_key' => $user['api_key'],
                'credits' => $user['credits']
            ]
        ];
    }

    /**
     * Logout user
     */
    public static function logout(): void
    {
        session_start();
        session_destroy();
    }

    /**
     * Check if user is authenticated
     */
    public static function check(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Get current user
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return Database::fetchOne(
            'SELECT id, email, api_key, credits, subscription_tier, created_at FROM users WHERE id = ?',
            [$_SESSION['user_id']]
        );
    }

    /**
     * Verify user by API key
     */
    public static function verifyApiKey(string $apiKey): ?array
    {
        return Database::fetchOne(
            'SELECT id, email, credits, subscription_tier, status FROM users WHERE api_key = ? AND status = ?',
            [$apiKey, 'active']
        );
    }

    /**
     * Generate unique API key
     */
    private static function generateApiKey(): string
    {
        do {
            $apiKey = bin2hex(random_bytes(32));
            $exists = Database::fetchOne('SELECT id FROM users WHERE api_key = ?', [$apiKey]);
        } while ($exists);

        return $apiKey;
    }

    /**
     * Regenerate API key for user
     */
    public static function regenerateApiKey(int $userId): string
    {
        $newApiKey = self::generateApiKey();
        Database::update('users', ['api_key' => $newApiKey], 'id = ?', [$userId]);
        return $newApiKey;
    }

    /**
     * Verify email with token
     */
    public static function verifyEmail(string $token): bool
    {
        $user = Database::fetchOne(
            'SELECT id FROM users WHERE verification_token = ? AND email_verified = ?',
            [$token, false]
        );

        if (!$user) {
            return false;
        }

        Database::update('users', [
            'email_verified' => true,
            'verification_token' => null
        ], 'id = ?', [$user['id']]);

        return true;
    }

    /**
     * Change password
     */
    public static function changePassword(int $userId, string $oldPassword, string $newPassword): array
    {
        $user = Database::fetchOne('SELECT password_hash FROM users WHERE id = ?', [$userId]);

        if (!$user || !password_verify($oldPassword, $user['password_hash'])) {
            return ['success' => false, 'error' => 'Current password is incorrect'];
        }

        if (strlen($newPassword) < 8) {
            return ['success' => false, 'error' => 'New password must be at least 8 characters'];
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        Database::update('users', ['password_hash' => $newHash], 'id = ?', [$userId]);

        return ['success' => true];
    }
}
