<?php

namespace EmailVerifier;

/**
 * Subscription management with Stripe integration
 */
class SubscriptionManager
{
    private array $config;
    private ?string $stripeSecretKey;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->stripeSecretKey = getenv('STRIPE_SECRET_KEY') ?: null;
    }

    /**
     * Get all subscription plans
     */
    public static function getPlans(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM subscription_plans';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC';

        return Database::fetchAll($sql);
    }

    /**
     * Get plan by slug
     */
    public static function getPlanBySlug(string $slug): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM subscription_plans WHERE slug = ? AND is_active = 1',
            [$slug]
        );
    }

    /**
     * Get user's active subscription
     */
    public static function getUserSubscription(int $userId): ?array
    {
        return Database::fetchOne(
            'SELECT s.*, p.name as plan_name, p.slug as plan_slug, p.credits_included, p.price
             FROM subscriptions s
             JOIN subscription_plans p ON s.plan_id = p.id
             WHERE s.user_id = ? AND s.status = ?
             ORDER BY s.created_at DESC
             LIMIT 1',
            [$userId, 'active']
        );
    }

    /**
     * Create Stripe customer
     */
    public function createStripeCustomer(int $userId, string $email): ?string
    {
        if (!$this->stripeSecretKey) {
            return null;
        }

        try {
            $ch = curl_init('https://api.stripe.com/v1/customers');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'email' => $email,
                    'metadata' => ['user_id' => $userId]
                ]),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $this->stripeSecretKey
                ],
                CURLOPT_RETURNTRANSFER => true
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $data = json_decode($response, true);
                return $data['id'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            error_log('Stripe customer creation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create subscription
     */
    public function createSubscription(int $userId, int $planId, ?string $stripeSubscriptionId = null): array
    {
        $plan = Database::fetchOne('SELECT * FROM subscription_plans WHERE id = ?', [$planId]);

        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }

        // Check if user already has active subscription
        $existing = Database::fetchOne(
            'SELECT id FROM subscriptions WHERE user_id = ? AND status = ?',
            [$userId, 'active']
        );

        if ($existing) {
            return ['success' => false, 'error' => 'User already has an active subscription'];
        }

        Database::beginTransaction();

        try {
            // Create subscription record
            $now = date('Y-m-d H:i:s');
            $periodEnd = date('Y-m-d H:i:s', strtotime('+1 month'));

            $subscriptionId = Database::insert('subscriptions', [
                'user_id' => $userId,
                'plan_id' => $planId,
                'stripe_subscription_id' => $stripeSubscriptionId,
                'status' => 'active',
                'current_period_start' => $now,
                'current_period_end' => $periodEnd,
                'credits_used_this_period' => 0
            ]);

            // Update user's subscription reference
            Database::update('users', [
                'subscription_id' => $subscriptionId,
                'subscription_tier' => $plan['slug']
            ], 'id = ?', [$userId]);

            // Add credits if included in plan
            if ($plan['credits_included'] > 0) {
                CreditManager::add(
                    $userId,
                    $plan['credits_included'],
                    'bonus',
                    "Subscription: {$plan['name']} - Monthly credits",
                    "sub_{$subscriptionId}"
                );
            }

            Database::commit();

            return [
                'success' => true,
                'subscription_id' => $subscriptionId,
                'plan' => $plan
            ];
        } catch (\Exception $e) {
            Database::rollback();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(int $subscriptionId, bool $immediately = false): array
    {
        $subscription = Database::fetchOne('SELECT * FROM subscriptions WHERE id = ?', [$subscriptionId]);

        if (!$subscription) {
            return ['success' => false, 'error' => 'Subscription not found'];
        }

        Database::beginTransaction();

        try {
            if ($immediately) {
                // Cancel immediately
                Database::update('subscriptions', [
                    'status' => 'canceled',
                    'canceled_at' => date('Y-m-d H:i:s'),
                    'current_period_end' => date('Y-m-d H:i:s')
                ], 'id = ?', [$subscriptionId]);

                // Update user
                Database::update('users', [
                    'subscription_id' => null,
                    'subscription_tier' => 'free'
                ], 'id = ?', [$subscription['user_id']]);
            } else {
                // Cancel at period end
                Database::update('subscriptions', [
                    'cancel_at_period_end' => true,
                    'canceled_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$subscriptionId]);
            }

            Database::commit();

            // If has Stripe subscription, cancel it there too
            if ($subscription['stripe_subscription_id'] && $this->stripeSecretKey) {
                $this->cancelStripeSubscription($subscription['stripe_subscription_id'], $immediately);
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Database::rollback();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Cancel Stripe subscription
     */
    private function cancelStripeSubscription(string $subscriptionId, bool $immediately = false): bool
    {
        try {
            $endpoint = "https://api.stripe.com/v1/subscriptions/{$subscriptionId}";

            if ($immediately) {
                // Delete subscription immediately
                $ch = curl_init($endpoint);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
            } else {
                // Cancel at period end
                $ch = curl_init($endpoint);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'cancel_at_period_end' => 'true'
                ]));
            }

            curl_setopt_array($ch, [
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $this->stripeSecretKey
                ],
                CURLOPT_RETURNTRANSFER => true
            ]);

            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $httpCode === 200;
        } catch (\Exception $e) {
            error_log('Stripe subscription cancellation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Process period renewal
     */
    public static function renewSubscription(int $subscriptionId): array
    {
        $subscription = Database::fetchOne(
            'SELECT s.*, p.credits_included, p.name as plan_name
             FROM subscriptions s
             JOIN subscription_plans p ON s.plan_id = p.id
             WHERE s.id = ?',
            [$subscriptionId]
        );

        if (!$subscription) {
            return ['success' => false, 'error' => 'Subscription not found'];
        }

        Database::beginTransaction();

        try {
            // Update period
            $newPeriodStart = $subscription['current_period_end'];
            $newPeriodEnd = date('Y-m-d H:i:s', strtotime($newPeriodStart . ' +1 month'));

            Database::update('subscriptions', [
                'current_period_start' => $newPeriodStart,
                'current_period_end' => $newPeriodEnd,
                'credits_used_this_period' => 0
            ], 'id = ?', [$subscriptionId]);

            // Add new credits
            if ($subscription['credits_included'] > 0) {
                CreditManager::add(
                    $subscription['user_id'],
                    $subscription['credits_included'],
                    'bonus',
                    "Subscription renewal: {$subscription['plan_name']}",
                    "renewal_{$subscriptionId}_" . time()
                );
            }

            Database::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            Database::rollback();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get payment history for user
     */
    public static function getPaymentHistory(int $userId, int $limit = 20): array
    {
        return Database::fetchAll(
            'SELECT * FROM payment_history
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT ?',
            [$userId, $limit]
        );
    }

    /**
     * Record payment
     */
    public static function recordPayment(array $data): int
    {
        return Database::insert('payment_history', $data);
    }

    /**
     * Create Stripe Checkout Session
     */
    public function createCheckoutSession(int $userId, string $planSlug, string $successUrl, string $cancelUrl): ?array
    {
        if (!$this->stripeSecretKey) {
            return null;
        }

        $plan = self::getPlanBySlug($planSlug);
        if (!$plan || !$plan['stripe_price_id']) {
            return null;
        }

        $user = Database::fetchOne('SELECT email FROM users WHERE id = ?', [$userId]);
        if (!$user) {
            return null;
        }

        try {
            $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                    'customer_email' => $user['email'],
                    'mode' => 'subscription',
                    'line_items' => [
                        ['price' => $plan['stripe_price_id'], 'quantity' => 1]
                    ],
                    'metadata' => [
                        'user_id' => $userId,
                        'plan_id' => $plan['id']
                    ]
                ]),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $this->stripeSecretKey
                ],
                CURLOPT_RETURNTRANSFER => true
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                return json_decode($response, true);
            }

            return null;
        } catch (\Exception $e) {
            error_log('Stripe checkout session creation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check and handle expired subscriptions
     */
    public static function handleExpiredSubscriptions(): int
    {
        $expired = Database::fetchAll(
            'SELECT id, user_id FROM subscriptions
             WHERE status = ? AND current_period_end < NOW()',
            ['active']
        );

        $count = 0;

        foreach ($expired as $subscription) {
            if ($subscription['cancel_at_period_end']) {
                // Actually cancel it
                Database::update('subscriptions', [
                    'status' => 'canceled'
                ], 'id = ?', [$subscription['id']]);

                Database::update('users', [
                    'subscription_id' => null,
                    'subscription_tier' => 'free'
                ], 'id = ?', [$subscription['user_id']]);

                $count++;
            } else {
                // Renew it
                self::renewSubscription($subscription['id']);
                $count++;
            }
        }

        return $count;
    }
}
