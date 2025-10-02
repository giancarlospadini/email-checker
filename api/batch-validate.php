<?php

require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\Auth;
use EmailVerifier\CreditManager;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

function apiResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getApiKey(): ?string
{
    $headers = getallheaders();
    return $headers['X-API-Key'] ?? $_GET['api_key'] ?? null;
}

// Authenticate
$apiKey = getApiKey();
if (!$apiKey) {
    apiResponse(['error' => 'API key is required'], 401);
}

$user = Auth::verifyApiKey($apiKey);
if (!$user) {
    apiResponse(['error' => 'Invalid API key'], 401);
}

// Handle file upload
if (!isset($_FILES['file'])) {
    apiResponse(['error' => 'No file uploaded'], 400);
}

$file = $_FILES['file'];
$allowedExtensions = ['csv', 'txt'];
$fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($fileExtension, $allowedExtensions)) {
    apiResponse(['error' => 'Invalid file format. Only CSV and TXT files are allowed'], 400);
}

if ($file['size'] > $config['batch']['max_file_size']) {
    apiResponse(['error' => 'File size exceeds maximum allowed (50MB)'], 400);
}

// Parse file to count emails
$emails = [];
$handle = fopen($file['tmp_name'], 'r');

if ($fileExtension === 'csv') {
    while (($data = fgetcsv($handle)) !== false) {
        if (!empty($data[0]) && filter_var($data[0], FILTER_VALIDATE_EMAIL)) {
            $emails[] = $data[0];
        }
    }
} else {
    while (($line = fgets($handle)) !== false) {
        $line = trim($line);
        if (!empty($line) && filter_var($line, FILTER_VALIDATE_EMAIL)) {
            $emails[] = $line;
        }
    }
}
fclose($handle);

$totalEmails = count($emails);

if ($totalEmails === 0) {
    apiResponse(['error' => 'No valid emails found in file'], 400);
}

if ($totalEmails > $config['batch']['max_batch_size']) {
    apiResponse(['error' => "File contains too many emails. Maximum: {$config['batch']['max_batch_size']}"], 400);
}

// Check credits
if (!CreditManager::hasEnough($user['id'], $totalEmails)) {
    apiResponse([
        'error' => 'Insufficient credits',
        'required' => $totalEmails,
        'available' => CreditManager::getBalance($user['id'])
    ], 402);
}

// Generate job UUID
$jobUuid = sprintf(
    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff)
);

// Save uploaded file
$uploadDir = $config['paths']['uploads'];
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$filePath = $uploadDir . $jobUuid . '.' . $fileExtension;
move_uploaded_file($file['tmp_name'], $filePath);

// Create batch job
$jobId = Database::insert('batch_jobs', [
    'user_id' => $user['id'],
    'job_uuid' => $jobUuid,
    'filename' => $file['name'],
    'total_emails' => $totalEmails,
    'processed' => 0,
    'status' => 'pending',
    'file_path' => $filePath,
    'auto_delete_at' => date('Y-m-d H:i:s', strtotime("+{$config['batch']['auto_delete_days']} days"))
]);

// Return job details
apiResponse([
    'success' => true,
    'job_id' => $jobUuid,
    'total_emails' => $totalEmails,
    'status' => 'pending',
    'message' => 'Batch job created successfully. Processing will start shortly.',
    'estimated_completion' => date('Y-m-d H:i:s', strtotime('+' . ceil($totalEmails / 1000) . ' minutes'))
], 201);
