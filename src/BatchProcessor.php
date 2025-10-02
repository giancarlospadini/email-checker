<?php

namespace EmailVerifier;

/**
 * Batch email validation processor
 */
class BatchProcessor
{
    private array $config;
    private EmailValidator $validator;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->validator = new EmailValidator($config['validation'] ?? []);
    }

    /**
     * Process batch job
     */
    public function process(string $jobUuid): array
    {
        // Get job details
        $job = Database::fetchOne(
            'SELECT * FROM batch_jobs WHERE job_uuid = ?',
            [$jobUuid]
        );

        if (!$job) {
            return ['success' => false, 'error' => 'Job not found'];
        }

        if ($job['status'] === 'completed') {
            return ['success' => false, 'error' => 'Job already completed'];
        }

        // Update job status
        Database::update('batch_jobs', [
            'status' => 'processing',
            'started_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$job['id']]);

        // Read emails from file
        $emails = $this->readEmailsFromFile($job['file_path']);

        if (empty($emails)) {
            Database::update('batch_jobs', [
                'status' => 'failed',
                'error_message' => 'No valid emails found in file'
            ], 'id = ?', [$job['id']]);

            return ['success' => false, 'error' => 'No valid emails found'];
        }

        // Check and deduct credits
        $requiredCredits = count($emails);
        if (!CreditManager::hasEnough($job['user_id'], $requiredCredits)) {
            Database::update('batch_jobs', [
                'status' => 'failed',
                'error_message' => 'Insufficient credits'
            ], 'id = ?', [$job['id']]);

            return ['success' => false, 'error' => 'Insufficient credits'];
        }

        CreditManager::deduct($job['user_id'], $requiredCredits, "Batch validation - Job {$jobUuid}");

        // Process emails
        $results = [];
        $counts = [
            'valid' => 0,
            'invalid' => 0,
            'risky' => 0,
            'unknown' => 0
        ];

        $chunkSize = $this->config['batch']['chunk_size'] ?? 1000;
        $processed = 0;

        foreach (array_chunk($emails, $chunkSize) as $chunk) {
            foreach ($chunk as $email) {
                $result = $this->validator->validate($email);

                // Save individual validation
                Database::insert('validations', [
                    'user_id' => $job['user_id'],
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
                    'processing_time_ms' => $result['processing_time_ms']
                ]);

                $results[] = $result;

                // Update counts
                if ($result['status'] === 'valid') {
                    $counts['valid']++;
                } elseif (in_array($result['status'], ['invalid', 'disposable'])) {
                    $counts['invalid']++;
                } elseif (in_array($result['status'], ['catch-all', 'risky'])) {
                    $counts['risky']++;
                } else {
                    $counts['unknown']++;
                }

                $processed++;

                // Update progress every 100 emails
                if ($processed % 100 === 0) {
                    Database::update('batch_jobs', [
                        'processed' => $processed
                    ], 'id = ?', [$job['id']]);
                }
            }
        }

        // Save results to CSV
        $resultFile = $this->saveResultsToFile($jobUuid, $results);

        // Update job as completed
        Database::update('batch_jobs', [
            'processed' => $processed,
            'valid_count' => $counts['valid'],
            'invalid_count' => $counts['invalid'],
            'risky_count' => $counts['risky'],
            'unknown_count' => $counts['unknown'],
            'status' => 'completed',
            'result_file_path' => $resultFile,
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$job['id']]);

        return [
            'success' => true,
            'job_uuid' => $jobUuid,
            'total_processed' => $processed,
            'valid_count' => $counts['valid'],
            'invalid_count' => $counts['invalid'],
            'risky_count' => $counts['risky'],
            'unknown_count' => $counts['unknown'],
            'result_file' => $resultFile
        ];
    }

    /**
     * Read emails from uploaded file
     */
    private function readEmailsFromFile(string $filePath): array
    {
        $emails = [];
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $handle = fopen($filePath, 'r');

        if (!$handle) {
            return [];
        }

        if ($extension === 'csv') {
            while (($data = fgetcsv($handle)) !== false) {
                if (!empty($data[0]) && filter_var($data[0], FILTER_VALIDATE_EMAIL)) {
                    $emails[] = trim($data[0]);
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
        return array_unique($emails);
    }

    /**
     * Save validation results to CSV file
     */
    private function saveResultsToFile(string $jobUuid, array $results): string
    {
        $resultDir = $this->config['paths']['results'];
        if (!is_dir($resultDir)) {
            mkdir($resultDir, 0755, true);
        }

        $filePath = $resultDir . $jobUuid . '_results.csv';
        $handle = fopen($filePath, 'w');

        // Write CSV header
        fputcsv($handle, [
            'Email',
            'Status',
            'Sub Status',
            'Reason',
            'Domain',
            'MX Found',
            'MX Record',
            'SMTP Provider',
            'Is Disposable',
            'Is Role Account',
            'Is Free Email',
            'Did You Mean',
            'Processing Time (ms)'
        ]);

        // Write results
        foreach ($results as $result) {
            fputcsv($handle, [
                $result['email'],
                $result['status'],
                $result['sub_status'] ?? '',
                $result['reason'] ?? '',
                $result['domain'] ?? '',
                $result['mx_found'] ? 'Yes' : 'No',
                $result['mx_record'] ?? '',
                $result['smtp_provider'] ?? '',
                $result['is_disposable'] ? 'Yes' : 'No',
                $result['is_role_account'] ? 'Yes' : 'No',
                $result['is_free_email'] ? 'Yes' : 'No',
                $result['did_you_mean'] ?? '',
                $result['processing_time_ms']
            ]);
        }

        fclose($handle);
        return $filePath;
    }

    /**
     * Get job status
     */
    public static function getJobStatus(string $jobUuid): ?array
    {
        return Database::fetchOne(
            'SELECT job_uuid, filename, total_emails, processed, valid_count, invalid_count,
                    risky_count, unknown_count, status, result_file_path, created_at,
                    started_at, completed_at, error_message
             FROM batch_jobs
             WHERE job_uuid = ?',
            [$jobUuid]
        );
    }

    /**
     * Get user's batch jobs
     */
    public static function getUserJobs(int $userId, int $limit = 20): array
    {
        return Database::fetchAll(
            'SELECT job_uuid, filename, total_emails, processed, status, created_at, completed_at
             FROM batch_jobs
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT ?',
            [$userId, $limit]
        );
    }
}
