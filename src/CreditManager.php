<?php

namespace EmailVerifier;

/**
 * Credit management system
 */
class CreditManager
{
    /**
     * Get user credits
     */
    public static function getBalance(int $userId): int
    {
        $user = Database::fetchOne('SELECT credits FROM users WHERE id = ?', [$userId]);
        return $user ? (int) $user['credits'] : 0;
    }

    /**
     * Deduct credits
     */
    public static function deduct(int $userId, int $amount, string $description = 'Email validation'): bool
    {
        $balance = self::getBalance($userId);

        if ($balance < $amount) {
            return false;
        }

        Database::beginTransaction();

        try {
            // Update user credits
            Database::update('users', ['credits' => $balance - $amount], 'id = ?', [$userId]);

            // Log transaction
            Database::insert('credit_transactions', [
                'user_id' => $userId,
                'amount' => -$amount,
                'type' => 'usage',
                'description' => $description,
                'balance_before' => $balance,
                'balance_after' => $balance - $amount
            ]);

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            return false;
        }
    }

    /**
     * Add credits
     */
    public static function add(int $userId, int $amount, string $type = 'purchase', string $description = '', ?string $referenceId = null): bool
    {
        $balance = self::getBalance($userId);

        Database::beginTransaction();

        try {
            // Update user credits
            Database::update('users', ['credits' => $balance + $amount], 'id = ?', [$userId]);

            // Log transaction
            Database::insert('credit_transactions', [
                'user_id' => $userId,
                'amount' => $amount,
                'type' => $type,
                'description' => $description,
                'balance_before' => $balance,
                'balance_after' => $balance + $amount,
                'reference_id' => $referenceId
            ]);

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            return false;
        }
    }

    /**
     * Get transaction history
     */
    public static function getHistory(int $userId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT * FROM credit_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    /**
     * Check if user has enough credits
     */
    public static function hasEnough(int $userId, int $required): bool
    {
        return self::getBalance($userId) >= $required;
    }

    /**
     * Process credit purchase
     */
    public static function purchase(int $userId, int $credits, float $amount, array $paymentData): array
    {
        Database::beginTransaction();

        try {
            // Create payment record
            $paymentId = Database::insert('payments', [
                'user_id' => $userId,
                'transaction_id' => $paymentData['transaction_id'],
                'amount' => $amount,
                'currency' => $paymentData['currency'] ?? 'USD',
                'credits_purchased' => $credits,
                'payment_method' => $paymentData['method'] ?? null,
                'payment_status' => 'completed',
                'payment_provider' => $paymentData['provider'] ?? null,
                'provider_response' => json_encode($paymentData['response'] ?? [])
            ]);

            // Add credits
            self::add(
                $userId,
                $credits,
                'purchase',
                "Credit purchase - {$credits} credits",
                $paymentData['transaction_id']
            );

            Database::commit();

            return [
                'success' => true,
                'payment_id' => $paymentId,
                'credits_added' => $credits
            ];
        } catch (\Exception $e) {
            Database::rollback();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get credit packages
     */
    public static function getPackages(): array
    {
        return [
            [
                'id' => 'starter',
                'name' => 'Starter',
                'credits' => 2000,
                'price' => 16,
                'price_per_credit' => 0.008
            ],
            [
                'id' => 'basic',
                'name' => 'Basic',
                'credits' => 5000,
                'price' => 35,
                'price_per_credit' => 0.007
            ],
            [
                'id' => 'professional',
                'name' => 'Professional',
                'credits' => 10000,
                'price' => 65,
                'price_per_credit' => 0.0065
            ],
            [
                'id' => 'business',
                'name' => 'Business',
                'credits' => 25000,
                'price' => 150,
                'price_per_credit' => 0.006
            ],
            [
                'id' => 'enterprise',
                'name' => 'Enterprise',
                'credits' => 100000,
                'price' => 500,
                'price_per_credit' => 0.005
            ]
        ];
    }
}
