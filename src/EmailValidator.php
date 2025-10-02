<?php

namespace EmailVerifier;

/**
 * Email Validation Engine
 * Similar to ZeroBounce validation capabilities
 */
class EmailValidator
{
    private array $config;
    private array $disposableDomains = [];
    private array $freeProviders = [];
    private array $rolePatterns = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->loadDomainLists();
    }

    /**
     * Main validation method
     */
    public function validate(string $email): array
    {
        $startTime = microtime(true);
        $result = [
            'email' => $email,
            'status' => 'unknown',
            'sub_status' => null,
            'reason' => null,
            'domain' => null,
            'mx_found' => false,
            'mx_record' => null,
            'smtp_provider' => null,
            'is_disposable' => false,
            'is_role_account' => false,
            'is_free_email' => false,
            'did_you_mean' => null,
            'processing_time_ms' => 0
        ];

        // Step 1: Syntax validation
        if (!$this->validateSyntax($email)) {
            $result['status'] = 'invalid';
            $result['reason'] = 'Invalid email syntax';
            $result['processing_time_ms'] = $this->getProcessingTime($startTime);
            return $result;
        }

        // Extract domain
        $parts = explode('@', $email);
        $localPart = $parts[0];
        $domain = strtolower($parts[1]);
        $result['domain'] = $domain;

        // Step 2: Check for disposable email
        if ($this->isDisposable($domain)) {
            $result['status'] = 'disposable';
            $result['is_disposable'] = true;
            $result['reason'] = 'Disposable email address';
            $result['processing_time_ms'] = $this->getProcessingTime($startTime);
            return $result;
        }

        // Step 3: Check for role-based email
        if ($this->isRoleAccount($localPart)) {
            $result['is_role_account'] = true;
            $result['sub_status'] = 'role_account';
        }

        // Step 4: Check if free email provider
        if ($this->isFreeProvider($domain)) {
            $result['is_free_email'] = true;
        }

        // Step 5: DNS/MX record check
        $mxCheck = $this->checkMXRecords($domain);
        $result['mx_found'] = $mxCheck['found'];
        $result['mx_record'] = $mxCheck['record'];

        if (!$mxCheck['found']) {
            $result['status'] = 'invalid';
            $result['reason'] = 'Domain has no MX records';
            $result['processing_time_ms'] = $this->getProcessingTime($startTime);
            return $result;
        }

        // Step 6: SMTP validation (mailbox check)
        $smtpCheck = $this->validateSMTP($email, $mxCheck['record']);
        $result['smtp_provider'] = $smtpCheck['provider'];

        if ($smtpCheck['valid'] === true) {
            $result['status'] = 'valid';
            $result['reason'] = 'Valid email address';
        } elseif ($smtpCheck['valid'] === false) {
            $result['status'] = 'invalid';
            $result['reason'] = $smtpCheck['reason'] ?? 'Mailbox does not exist';
        } else {
            // Unknown (couldn't verify)
            $result['status'] = 'unknown';
            $result['reason'] = $smtpCheck['reason'] ?? 'Could not verify mailbox';
        }

        // Check for catch-all domain
        if ($smtpCheck['catch_all']) {
            $result['status'] = 'catch-all';
            $result['sub_status'] = 'catch_all';
            $result['reason'] = 'Domain accepts all emails (catch-all)';
        }

        // Step 7: Suggest corrections for typos
        $suggestion = $this->suggestCorrection($email);
        if ($suggestion && $suggestion !== $email) {
            $result['did_you_mean'] = $suggestion;
        }

        $result['processing_time_ms'] = $this->getProcessingTime($startTime);
        return $result;
    }

    /**
     * Validate email syntax (RFC 5322)
     */
    private function validateSyntax(string $email): bool
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Additional checks
        if (strlen($email) > 254) {
            return false;
        }

        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return false;
        }

        [$localPart, $domain] = $parts;

        // Check local part length
        if (strlen($localPart) > 64) {
            return false;
        }

        // Check domain format
        if (!preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/', $domain)) {
            return false;
        }

        return true;
    }

    /**
     * Check MX records for domain
     */
    private function checkMXRecords(string $domain): array
    {
        $mxHosts = [];
        $result = ['found' => false, 'record' => null];

        if (getmxrr($domain, $mxHosts)) {
            $result['found'] = true;
            $result['record'] = $mxHosts[0] ?? null;
        } else {
            // Check A record as fallback
            $aRecord = gethostbyname($domain);
            if ($aRecord !== $domain) {
                $result['found'] = true;
                $result['record'] = $domain;
            }
        }

        return $result;
    }

    /**
     * Validate via SMTP
     */
    private function validateSMTP(string $email, string $mxHost): array
    {
        $result = [
            'valid' => null,
            'reason' => null,
            'provider' => null,
            'catch_all' => false
        ];

        try {
            $timeout = $this->config['smtp_timeout'] ?? 10;

            // Attempt SMTP connection
            $socket = @fsockopen($mxHost, 25, $errno, $errstr, $timeout);

            if (!$socket) {
                $result['valid'] = null;
                $result['reason'] = 'Could not connect to mail server';
                return $result;
            }

            stream_set_timeout($socket, $timeout);
            $response = fgets($socket);

            // HELO
            fputs($socket, "HELO emailverifier.com\r\n");
            $response = fgets($socket);

            // MAIL FROM
            fputs($socket, "MAIL FROM: <verify@emailverifier.com>\r\n");
            $response = fgets($socket);

            // RCPT TO - Test with actual email
            fputs($socket, "RCPT TO: <{$email}>\r\n");
            $response = fgets($socket);
            $responseCode = intval(substr($response, 0, 3));

            if ($responseCode === 250) {
                $result['valid'] = true;

                // Test for catch-all with random email
                $randomEmail = 'random' . time() . rand(1000, 9999) . '@' . explode('@', $email)[1];
                fputs($socket, "RCPT TO: <{$randomEmail}>\r\n");
                $catchAllResponse = fgets($socket);
                $catchAllCode = intval(substr($catchAllResponse, 0, 3));

                if ($catchAllCode === 250) {
                    $result['catch_all'] = true;
                }
            } elseif (in_array($responseCode, [550, 551, 553])) {
                $result['valid'] = false;
                $result['reason'] = 'Mailbox does not exist';
            } else {
                $result['valid'] = null;
                $result['reason'] = 'Could not verify mailbox';
            }

            // Detect provider
            $result['provider'] = $this->detectProvider($mxHost);

            // QUIT
            fputs($socket, "QUIT\r\n");
            fclose($socket);

        } catch (\Exception $e) {
            $result['valid'] = null;
            $result['reason'] = 'SMTP validation failed: ' . $e->getMessage();
        }

        return $result;
    }

    /**
     * Check if domain is disposable
     */
    private function isDisposable(string $domain): bool
    {
        return in_array($domain, $this->disposableDomains);
    }

    /**
     * Check if email is role-based
     */
    private function isRoleAccount(string $localPart): bool
    {
        $localPart = strtolower($localPart);
        foreach ($this->rolePatterns as $pattern) {
            if (strpos($localPart, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if domain is free email provider
     */
    private function isFreeProvider(string $domain): bool
    {
        return in_array($domain, $this->freeProviders);
    }

    /**
     * Detect SMTP provider from MX record
     */
    private function detectProvider(string $mxHost): ?string
    {
        $providers = [
            'google' => ['google.com', 'gmail.com', 'googlemail.com'],
            'microsoft' => ['outlook.com', 'hotmail.com', 'live.com', 'office365.com'],
            'yahoo' => ['yahoo.com', 'yahoodns.net'],
            'protonmail' => ['protonmail.ch'],
            'zoho' => ['zoho.com'],
            'icloud' => ['icloud.com', 'apple.com'],
        ];

        $mxHost = strtolower($mxHost);
        foreach ($providers as $name => $patterns) {
            foreach ($patterns as $pattern) {
                if (strpos($mxHost, $pattern) !== false) {
                    return $name;
                }
            }
        }

        return null;
    }

    /**
     * Suggest typo corrections
     */
    private function suggestCorrection(string $email): ?string
    {
        $commonDomains = [
            'gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com',
            'icloud.com', 'aol.com', 'live.com', 'msn.com'
        ];

        $typos = [
            'gmial.com' => 'gmail.com',
            'gmai.com' => 'gmail.com',
            'yahooo.com' => 'yahoo.com',
            'yaho.com' => 'yahoo.com',
            'hotmial.com' => 'hotmail.com',
            'outlok.com' => 'outlook.com',
        ];

        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return null;
        }

        $domain = strtolower($parts[1]);

        // Check direct typo map
        if (isset($typos[$domain])) {
            return $parts[0] . '@' . $typos[$domain];
        }

        // Check similarity with common domains
        foreach ($commonDomains as $correctDomain) {
            $similarity = similar_text($domain, $correctDomain);
            if ($similarity >= strlen($correctDomain) - 2) { // Allow 2 char difference
                return $parts[0] . '@' . $correctDomain;
            }
        }

        return null;
    }

    /**
     * Load domain lists from database
     */
    private function loadDomainLists(): void
    {
        // Load disposable domains
        $disposable = Database::fetchAll('SELECT domain FROM disposable_domains');
        $this->disposableDomains = array_column($disposable, 'domain');

        // Load free email providers
        $free = Database::fetchAll('SELECT domain FROM free_email_providers');
        $this->freeProviders = array_column($free, 'domain');

        // Load role patterns
        $roles = Database::fetchAll('SELECT pattern FROM role_patterns');
        $this->rolePatterns = array_column($roles, 'pattern');
    }

    /**
     * Calculate processing time
     */
    private function getProcessingTime(float $startTime): int
    {
        return (int) ((microtime(true) - $startTime) * 1000);
    }
}
