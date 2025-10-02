<?php
require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Auth;

if (!Auth::check()) {
    header('Location: login.php');
    exit;
}

$sessionId = $_GET['session_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Successful - EmailVerifier</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .success-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
            padding: 3rem;
            text-align: center;
        }

        .success-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
        }

        h1 {
            color: #28a745;
            margin-bottom: 1rem;
            font-size: 2rem;
        }

        p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 2rem 0;
            text-align: left;
        }

        .info-box h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }

        .info-box ul {
            list-style: none;
            padding: 0;
        }

        .info-box li {
            padding: 0.5rem 0;
            color: #555;
        }

        .info-box li:before {
            content: "✓ ";
            color: #28a745;
            font-weight: bold;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">🎉</div>
        <h1>Subscription Successful!</h1>
        <p>Thank you for subscribing to EmailVerifier. Your account has been upgraded and is ready to use.</p>

        <div class="info-box">
            <h3>What's Next?</h3>
            <ul>
                <li>Your credits have been added to your account</li>
                <li>Full API access is now enabled</li>
                <li>You can start verifying emails immediately</li>
                <li>Check your dashboard for usage statistics</li>
            </ul>
        </div>

        <a href="dashboard.php" class="btn">Go to Dashboard</a>

        <p style="margin-top: 2rem; font-size: 0.9rem;">
            You'll receive a confirmation email shortly with your receipt and subscription details.
        </p>
    </div>
</body>
</html>
