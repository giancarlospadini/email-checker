<?php
/**
 * Batch Processing Worker
 * Run this script via CLI to process batch validation jobs
 *
 * Usage: php workers/batch-worker.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\BatchProcessor;

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

echo "Email Verification Batch Worker Started\n";
echo str_repeat("-", 50) . "\n";

while (true) {
    // Get pending jobs
    $pendingJobs = Database::fetchAll(
        "SELECT job_uuid FROM batch_jobs WHERE status = 'pending' ORDER BY created_at ASC LIMIT 1"
    );

    if (empty($pendingJobs)) {
        echo "[" . date('Y-m-d H:i:s') . "] No pending jobs. Waiting...\n";
        sleep(5);
        continue;
    }

    foreach ($pendingJobs as $job) {
        $jobUuid = $job['job_uuid'];
        echo "[" . date('Y-m-d H:i:s') . "] Processing job: {$jobUuid}\n";

        $processor = new BatchProcessor($config);
        $result = $processor->process($jobUuid);

        if ($result['success']) {
            echo "[" . date('Y-m-d H:i:s') . "] Job {$jobUuid} completed successfully\n";
            echo "  - Total processed: {$result['total_processed']}\n";
            echo "  - Valid: {$result['valid_count']}\n";
            echo "  - Invalid: {$result['invalid_count']}\n";
            echo "  - Risky: {$result['risky_count']}\n";
            echo "  - Unknown: {$result['unknown_count']}\n";
        } else {
            echo "[" . date('Y-m-d H:i:s') . "] Job {$jobUuid} failed: {$result['error']}\n";
        }

        echo str_repeat("-", 50) . "\n";
    }

    // Small delay between job checks
    sleep(1);
}
