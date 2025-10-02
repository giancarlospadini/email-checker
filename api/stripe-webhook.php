<?php

require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\SubscriptionManager;

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

$webhookSecret = getenv('STRIPE_WEBHOOK_SECRET');

// Get the raw POST body
$payload = @file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// Verify webhook signature
if ($webhookSecret) {
    try {
        // Parse signature
        $elements = explode(',', $sigHeader);
        $timestamp = null;
        $signatures = [];

        foreach ($elements as $element) {
            $parts = explode('=', $element, 2);
            if (count($parts) === 2) {
                if ($parts[0] === 't') {
                    $timestamp = $parts[1];
                } elseif ($parts[0] === 'v1') {
                    $signatures[] = $parts[1];
                }
            }
        }

        // Verify timestamp (prevent replay attacks)
        if (!$timestamp || abs(time() - $timestamp) > 300) {
            http_response_code(400);
            exit('Invalid timestamp');
        }

        // Compute expected signature
        $signedPayload = $timestamp . '.' . $payload;
        $expectedSignature = hash_hmac('sha256', $signedPayload, $webhookSecret);

        // Verify signature
        $signatureValid = false;
        foreach ($signatures as $signature) {
            if (hash_equals($expectedSignature, $signature)) {
                $signatureValid = true;
                break;
            }
        }

        if (!$signatureValid) {
            http_response_code(400);
            exit('Invalid signature');
        }
    } catch (Exception $e) {
        http_response_code(400);
        exit('Webhook error');
    }
}

$event = json_decode($payload, true);

// Log the webhook event
Database::insert('stripe_webhooks', [
    'event_id' => $event['id'],
    'event_type' => $event['type'],
    'payload' => $payload,
    'processed' => false
]);

// Process the event
try {
    switch ($event['type']) {
        case 'checkout.session.completed':
            handleCheckoutCompleted($event['data']['object']);
            break;

        case 'customer.subscription.created':
        case 'customer.subscription.updated':
            handleSubscriptionUpdated($event['data']['object']);
            break;

        case 'customer.subscription.deleted':
            handleSubscriptionDeleted($event['data']['object']);
            break;

        case 'invoice.payment_succeeded':
            handlePaymentSucceeded($event['data']['object']);
            break;

        case 'invoice.payment_failed':
            handlePaymentFailed($event['data']['object']);
            break;

        default:
            // Unhandled event type
            break;
    }

    // Mark as processed
    Database::update('stripe_webhooks', [
        'processed' => true,
        'processed_at' => date('Y-m-d H:i:s')
    ], 'event_id = ?', [$event['id']]);

    http_response_code(200);
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    // Log error
    Database::update('stripe_webhooks', [
        'error_message' => $e->getMessage()
    ], 'event_id = ?', [$event['id']]);

    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Handle checkout session completed
 */
function handleCheckoutCompleted($session)
{
    $userId = $session['metadata']['user_id'] ?? null;
    $planId = $session['metadata']['plan_id'] ?? null;
    $subscriptionId = $session['subscription'] ?? null;
    $customerId = $session['customer'] ?? null;

    if (!$userId || !$planId) {
        throw new Exception('Missing metadata');
    }

    // Create subscription
    $subscriptionManager = new SubscriptionManager();
    $result = $subscriptionManager->createSubscription($userId, $planId, $subscriptionId);

    if (!$result['success']) {
        throw new Exception($result['error']);
    }

    // Update with Stripe customer ID
    if ($customerId && $subscriptionId) {
        Database::update('subscriptions', [
            'stripe_customer_id' => $customerId
        ], 'stripe_subscription_id = ?', [$subscriptionId]);
    }
}

/**
 * Handle subscription updated
 */
function handleSubscriptionUpdated($subscription)
{
    $stripeSubId = $subscription['id'];
    $status = $subscription['status'];

    $localSub = Database::fetchOne(
        'SELECT id, user_id FROM subscriptions WHERE stripe_subscription_id = ?',
        [$stripeSubId]
    );

    if ($localSub) {
        Database::update('subscriptions', [
            'status' => $status,
            'current_period_start' => date('Y-m-d H:i:s', $subscription['current_period_start']),
            'current_period_end' => date('Y-m-d H:i:s', $subscription['current_period_end']),
            'cancel_at_period_end' => $subscription['cancel_at_period_end'] ? 1 : 0
        ], 'id = ?', [$localSub['id']]);

        // If subscription is canceled, update user
        if ($status === 'canceled') {
            Database::update('users', [
                'subscription_id' => null,
                'subscription_tier' => 'free'
            ], 'id = ?', [$localSub['user_id']]);
        }
    }
}

/**
 * Handle subscription deleted
 */
function handleSubscriptionDeleted($subscription)
{
    $stripeSubId = $subscription['id'];

    $localSub = Database::fetchOne(
        'SELECT id, user_id FROM subscriptions WHERE stripe_subscription_id = ?',
        [$stripeSubId]
    );

    if ($localSub) {
        Database::update('subscriptions', [
            'status' => 'canceled',
            'canceled_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$localSub['id']]);

        Database::update('users', [
            'subscription_id' => null,
            'subscription_tier' => 'free'
        ], 'id = ?', [$localSub['user_id']]);
    }
}

/**
 * Handle payment succeeded
 */
function handlePaymentSucceeded($invoice)
{
    $subscriptionId = $invoice['subscription'] ?? null;
    $customerId = $invoice['customer'] ?? null;
    $amountPaid = $invoice['amount_paid'] / 100; // Convert from cents

    if ($subscriptionId) {
        $localSub = Database::fetchOne(
            'SELECT user_id, id FROM subscriptions WHERE stripe_subscription_id = ?',
            [$subscriptionId]
        );

        if ($localSub) {
            // Record payment
            SubscriptionManager::recordPayment([
                'user_id' => $localSub['user_id'],
                'subscription_id' => $localSub['id'],
                'stripe_payment_intent_id' => $invoice['payment_intent'] ?? null,
                'stripe_invoice_id' => $invoice['id'],
                'amount' => $amountPaid,
                'currency' => strtoupper($invoice['currency'] ?? 'usd'),
                'status' => 'succeeded',
                'description' => 'Subscription payment',
                'invoice_url' => $invoice['invoice_pdf'] ?? null,
                'receipt_url' => $invoice['hosted_invoice_url'] ?? null
            ]);

            // Renew subscription credits
            SubscriptionManager::renewSubscription($localSub['id']);
        }
    }
}

/**
 * Handle payment failed
 */
function handlePaymentFailed($invoice)
{
    $subscriptionId = $invoice['subscription'] ?? null;

    if ($subscriptionId) {
        $localSub = Database::fetchOne(
            'SELECT id, user_id FROM subscriptions WHERE stripe_subscription_id = ?',
            [$subscriptionId]
        );

        if ($localSub) {
            // Update subscription status
            Database::update('subscriptions', [
                'status' => 'past_due'
            ], 'id = ?', [$localSub['id']]);

            // Record failed payment
            SubscriptionManager::recordPayment([
                'user_id' => $localSub['user_id'],
                'subscription_id' => $localSub['id'],
                'stripe_invoice_id' => $invoice['id'],
                'amount' => $invoice['amount_due'] / 100,
                'currency' => strtoupper($invoice['currency'] ?? 'usd'),
                'status' => 'failed',
                'description' => 'Subscription payment failed'
            ]);

            // TODO: Send email notification to user
        }
    }
}
