<?php

require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\Auth;
use EmailVerifier\EmailValidator;
use EmailVerifier\CreditManager;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load configuration
$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

/**
 * API Response helper
 */
function apiResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/**
 * Get API key from request
 */
function getApiKey(): ?string
{
    // Check header
    $headers = getallheaders();
    if (isset($headers['X-API-Key'])) {
        return $headers['X-API-Key'];
    }

    // Check query parameter
    if (isset($_GET['api_key'])) {
        return $_GET['api_key'];
    }

    // Check POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['api_key'])) {
        return $input['api_key'];
    }

    return null;
}

// Authenticate user
$apiKey = getApiKey();
if (!$apiKey) {
    apiResponse(['error' => 'API key is required'], 401);
}

$user = Auth::verifyApiKey($apiKey);
if (!$user) {
    apiResponse(['error' => 'Invalid API key'], 401);
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? $_GET['email'] ?? null;

if (!$email) {
    apiResponse(['error' => 'Email parameter is required'], 400);
}

// Check if user has enough credits
if (!CreditManager::hasEnough($user['id'], 1)) {
    apiResponse([
        'error' => 'Insufficient credits',
        'credits_available' => CreditManager::getBalance($user['id'])
    ], 402);
}

// Deduct credit
if (!CreditManager::deduct($user['id'], 1, "Validation: {$email}")) {
    apiResponse(['error' => 'Failed to deduct credits'], 500);
}

// Validate email
$validator = new EmailValidator($config['validation']);
$result = $validator->validate($email);

// Save validation to database
$validationId = Database::insert('validations', [
    'user_id' => $user['id'],
    'email' => $result['email'],
    'status' => $result['status'],
    'sub_status' => $result['sub_status'],
    'reason' => $result['reason'],
    'domain' => $result['domain'],
    'mx_found' => $result['mx_found'],
    'mx_record' => $result['mx_record'],
    'smtp_provider' => $result['smtp_provider'],
    'is_disposable' => $result['is_disposable'],
    'is_role_account' => $result['is_role_account'],
    'is_free_email' => $result['is_free_email'],
    'did_you_mean' => $result['did_you_mean'],
    'processing_time_ms' => $result['processing_time_ms'],
    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
]);

// Log API usage
Database::insert('api_logs', [
    'user_id' => $user['id'],
    'endpoint' => '/api/validate',
    'method' => $_SERVER['REQUEST_METHOD'],
    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
    'response_code' => 200,
    'response_time_ms' => $result['processing_time_ms']
]);

// Return result
apiResponse([
    'success' => true,
    'validation_id' => $validationId,
    'email' => $result['email'],
    'status' => $result['status'],
    'sub_status' => $result['sub_status'],
    'reason' => $result['reason'],
    'domain' => $result['domain'],
    'mx_found' => $result['mx_found'],
    'mx_record' => $result['mx_record'],
    'smtp_provider' => $result['smtp_provider'],
    'is_disposable' => $result['is_disposable'],
    'is_role_account' => $result['is_role_account'],
    'is_free_email' => $result['is_free_email'],
    'did_you_mean' => $result['did_you_mean'],
    'processing_time_ms' => $result['processing_time_ms'],
    'credits_remaining' => CreditManager::getBalance($user['id'])
], 200);
