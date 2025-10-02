<?php

require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\Auth;
use EmailVerifier\SubscriptionManager;

header('Content-Type: application/json');

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

// Check authentication
session_start();
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = Auth::user();
$input = json_decode(file_get_contents('php://input'), true);
$planSlug = $input['plan_slug'] ?? null;

if (!$planSlug) {
    http_response_code(400);
    echo json_encode(['error' => 'Plan slug is required']);
    exit;
}

$plan = SubscriptionManager::getPlanBySlug($planSlug);

if (!$plan) {
    http_response_code(404);
    echo json_encode(['error' => 'Plan not found']);
    exit;
}

// Check if user already has active subscription
$currentSub = SubscriptionManager::getUserSubscription($user['id']);
if ($currentSub) {
    http_response_code(400);
    echo json_encode(['error' => 'You already have an active subscription']);
    exit;
}

$subscriptionManager = new SubscriptionManager($config);

$successUrl = $config['app']['url'] . '/subscription-success.php?session_id={CHECKOUT_SESSION_ID}';
$cancelUrl = $config['app']['url'] . '/pricing.php';

$session = $subscriptionManager->createCheckoutSession(
    $user['id'],
    $planSlug,
    $successUrl,
    $cancelUrl
);

if ($session && isset($session['id'])) {
    echo json_encode([
        'success' => true,
        'session_id' => $session['id']
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create checkout session']);
}
