<?php
require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\Auth;
use EmailVerifier\CreditManager;
use EmailVerifier\BatchProcessor;

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

if (!Auth::check()) {
    header('Location: login.php');
    exit;
}

$user = Auth::user();
$credits = CreditManager::getBalance($user['id']);
$recentValidations = Database::fetchAll(
    'SELECT * FROM validations WHERE user_id = ? ORDER BY created_at DESC LIMIT 10',
    [$user['id']]
);
$batchJobs = BatchProcessor::getUserJobs($user['id'], 5);

// Get statistics
$stats = Database::fetchOne(
    'SELECT
        COUNT(*) as total_validations,
        SUM(CASE WHEN status = "valid" THEN 1 ELSE 0 END) as valid_count,
        SUM(CASE WHEN status = "invalid" THEN 1 ELSE 0 END) as invalid_count,
        SUM(CASE WHEN status IN ("risky", "catch-all") THEN 1 ELSE 0 END) as risky_count
     FROM validations WHERE user_id = ?',
    [$user['id']]
);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EmailVerifier</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .credits-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }

        .logout-btn {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border: 1px solid white;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.2);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }

        .card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .card h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 1rem;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .api-key-box {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            font-family: monospace;
            word-break: break-all;
            margin: 1rem 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-valid { background: #d4edda; color: #155724; }
        .status-invalid { background: #f8d7da; color: #721c24; }
        .status-risky { background: #fff3cd; color: #856404; }
        .status-unknown { background: #e2e3e5; color: #383d41; }

        .tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e0e0e0;
        }

        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab.active {
            border-bottom-color: #667eea;
            color: #667eea;
            font-weight: 600;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="nav">
            <div class="logo">📧 EmailVerifier</div>
            <div class="user-info">
                <span><?= htmlspecialchars($user['email']) ?></span>
                <div class="credits-badge">💳 <?= number_format($credits) ?> crediti</div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Totale Validazioni</h3>
                <div class="value"><?= number_format($stats['total_validations'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <h3>Email Valide</h3>
                <div class="value"><?= number_format($stats['valid_count'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <h3>Email Non Valide</h3>
                <div class="value"><?= number_format($stats['invalid_count'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <h3>Email Rischiose</h3>
                <div class="value"><?= number_format($stats['risky_count'] ?? 0) ?></div>
            </div>
        </div>

        <div class="card">
            <h2>La Tua API Key</h2>
            <p>Usa questa chiave per accedere all'API:</p>
            <div class="api-key-box"><?= htmlspecialchars($user['api_key']) ?></div>
            <p style="color: #666; margin-top: 1rem;">
                <strong>Endpoint API:</strong> <?= $config['app']['url'] ?>/api/validate.php
            </p>
            <p style="color: #666; margin-top: 0.5rem;">
                <strong>Esempio cURL:</strong><br>
                <code style="background: #f8f9fa; padding: 0.5rem; display: block; margin-top: 0.5rem;">
                    curl -X POST <?= $config['app']['url'] ?>/api/validate.php \<br>
                    &nbsp;&nbsp;-H "X-API-Key: <?= htmlspecialchars($user['api_key']) ?>" \<br>
                    &nbsp;&nbsp;-H "Content-Type: application/json" \<br>
                    &nbsp;&nbsp;-d '{"email":"test@example.com"}'
                </code>
            </p>
        </div>

        <div class="card">
            <div class="tabs">
                <div class="tab active" onclick="switchTab('validate')">Valida Email</div>
                <div class="tab" onclick="switchTab('batch')">Batch Upload</div>
                <div class="tab" onclick="switchTab('history')">Storico</div>
            </div>

            <div id="validate" class="tab-content active">
                <h3>Valida Singola Email</h3>
                <form id="validateForm">
                    <div class="form-group">
                        <input type="email" id="email" placeholder="Inserisci email da validare" required>
                    </div>
                    <button type="submit" class="btn">Valida Email</button>
                </form>
                <div id="result" style="margin-top: 1rem;"></div>
            </div>

            <div id="batch" class="tab-content">
                <h3>Carica File CSV o TXT</h3>
                <form id="batchForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <input type="file" id="file" accept=".csv,.txt" required>
                    </div>
                    <button type="submit" class="btn">Carica e Valida</button>
                </form>
                <div id="batchResult" style="margin-top: 1rem;"></div>

                <?php if (!empty($batchJobs)): ?>
                <h3 style="margin-top: 2rem;">Job Recenti</h3>
                <table>
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Totale</th>
                            <th>Processati</th>
                            <th>Status</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($batchJobs as $job): ?>
                        <tr>
                            <td><?= htmlspecialchars($job['filename']) ?></td>
                            <td><?= $job['total_emails'] ?></td>
                            <td><?= $job['processed'] ?></td>
                            <td><span class="status-badge"><?= $job['status'] ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($job['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <div id="history" class="tab-content">
                <h3>Ultime Validazioni</h3>
                <?php if (!empty($recentValidations)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Dominio</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentValidations as $validation): ?>
                        <tr>
                            <td><?= htmlspecialchars($validation['email']) ?></td>
                            <td><span class="status-badge status-<?= $validation['status'] ?>"><?= $validation['status'] ?></span></td>
                            <td><?= htmlspecialchars($validation['domain']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($validation['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color: #666;">Nessuna validazione effettuata ancora.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

            event.target.classList.add('active');
            document.getElementById(tabName).classList.add('active');
        }

        document.getElementById('validateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const resultDiv = document.getElementById('result');

            resultDiv.innerHTML = '<p>Validazione in corso...</p>';

            try {
                const response = await fetch('/api/validate.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-API-Key': '<?= $user['api_key'] ?>'
                    },
                    body: JSON.stringify({ email })
                });

                const data = await response.json();

                if (data.success) {
                    resultDiv.innerHTML = `
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px;">
                            <p><strong>Email:</strong> ${data.email}</p>
                            <p><strong>Status:</strong> <span class="status-badge status-${data.status}">${data.status}</span></p>
                            <p><strong>Dominio:</strong> ${data.domain || 'N/A'}</p>
                            <p><strong>MX Record:</strong> ${data.mx_record || 'N/A'}</p>
                            <p><strong>Provider SMTP:</strong> ${data.smtp_provider || 'N/A'}</p>
                            <p><strong>Disposable:</strong> ${data.is_disposable ? 'Sì' : 'No'}</p>
                            <p><strong>Crediti rimanenti:</strong> ${data.credits_remaining}</p>
                        </div>
                    `;
                    setTimeout(() => location.reload(), 2000);
                } else {
                    resultDiv.innerHTML = `<p style="color: red;">${data.error}</p>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<p style="color: red;">Errore: ${error.message}</p>`;
            }
        });

        document.getElementById('batchForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const file = document.getElementById('file').files[0];
            const resultDiv = document.getElementById('batchResult');

            if (!file) {
                resultDiv.innerHTML = '<p style="color: red;">Seleziona un file</p>';
                return;
            }

            resultDiv.innerHTML = '<p>Caricamento in corso...</p>';

            const formData = new FormData();
            formData.append('file', file);

            try {
                const response = await fetch('/api/batch-validate.php', {
                    method: 'POST',
                    headers: {
                        'X-API-Key': '<?= $user['api_key'] ?>'
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    resultDiv.innerHTML = `
                        <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px;">
                            <p><strong>Job creato con successo!</strong></p>
                            <p>Job ID: ${data.job_id}</p>
                            <p>Totale email: ${data.total_emails}</p>
                            <p>Status: ${data.status}</p>
                        </div>
                    `;
                    setTimeout(() => location.reload(), 2000);
                } else {
                    resultDiv.innerHTML = `<p style="color: red;">${data.error}</p>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<p style="color: red;">Errore: ${error.message}</p>`;
            }
        });
    </script>
</body>
</html>
