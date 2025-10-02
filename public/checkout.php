<?php
require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\Auth;
use EmailVerifier\SubscriptionManager;

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

// Require authentication
if (!Auth::check()) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$user = Auth::user();
$planSlug = $_GET['plan'] ?? null;

if (!$planSlug) {
    header('Location: pricing.php');
    exit;
}

$plan = SubscriptionManager::getPlanBySlug($planSlug);

if (!$plan || $plan['slug'] === 'free') {
    header('Location: pricing.php');
    exit;
}

$stripePublishableKey = getenv('STRIPE_PUBLISHABLE_KEY');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($plan['name']) ?> Plan</title>
    <script src="https://js.stripe.com/v3/"></script>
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

        .checkout-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
        }

        .checkout-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .checkout-header h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .checkout-body {
            padding: 2rem;
        }

        .plan-summary {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .plan-summary h2 {
            color: #667eea;
            font-size: 1.3rem;
            margin-bottom: 1rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            color: #666;
        }

        .summary-row.total {
            border-top: 2px solid #e0e0e0;
            padding-top: 0.75rem;
            margin-top: 0.75rem;
            font-weight: 600;
            font-size: 1.2rem;
            color: #333;
        }

        .features-list {
            list-style: none;
            margin-top: 1rem;
        }

        .features-list li {
            padding: 0.4rem 0;
            color: #555;
            font-size: 0.95rem;
        }

        .features-list li:before {
            content: "✓ ";
            color: #667eea;
            font-weight: bold;
            margin-right: 0.5rem;
        }

        .btn {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .secure-badge {
            text-align: center;
            margin-top: 1.5rem;
            color: #666;
            font-size: 0.9rem;
        }

        .secure-badge:before {
            content: "🔒 ";
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 1rem;
            color: #667eea;
            text-decoration: none;
        }

        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .loading {
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="checkout-container">
        <div class="checkout-header">
            <h1>Complete Your Subscription</h1>
            <p>You're subscribing to the <?= htmlspecialchars($plan['name']) ?> plan</p>
        </div>

        <div class="checkout-body">
            <div class="plan-summary">
                <h2><?= htmlspecialchars($plan['name']) ?> Plan</h2>

                <div class="summary-row">
                    <span>Monthly Credits:</span>
                    <strong><?= number_format($plan['credits_included']) ?> verifications</strong>
                </div>

                <div class="summary-row">
                    <span>Billing Period:</span>
                    <strong><?= ucfirst($plan['billing_period']) ?></strong>
                </div>

                <div class="summary-row total">
                    <span>Total:</span>
                    <strong>$<?= number_format($plan['price'], 2) ?>/<?= $plan['billing_period'] === 'monthly' ? 'mo' : 'yr' ?></strong>
                </div>

                <?php
                $features = json_decode($plan['features'], true) ?: [];
                if (!empty($features)):
                ?>
                <ul class="features-list">
                    <?php foreach (array_slice($features, 0, 5) as $feature): ?>
                        <li><?= htmlspecialchars($feature) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>

            <div id="error-message" class="error" style="display: none;"></div>

            <button id="checkout-button" class="btn">
                Proceed to Payment
            </button>

            <div class="secure-badge">
                Secure payment powered by Stripe
            </div>

            <a href="pricing.php" class="back-link">← Back to Pricing</a>
        </div>
    </div>

    <script>
        const stripe = Stripe('<?= $stripePublishableKey ?>');
        const checkoutButton = document.getElementById('checkout-button');
        const errorMessage = document.getElementById('error-message');

        checkoutButton.addEventListener('click', async () => {
            checkoutButton.disabled = true;
            checkoutButton.textContent = 'Loading...';
            errorMessage.style.display = 'none';

            try {
                // Create checkout session via API
                const response = await fetch('/api/create-checkout-session.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        plan_slug: '<?= $planSlug ?>'
                    })
                });

                const session = await response.json();

                if (session.error) {
                    throw new Error(session.error);
                }

                if (session.session_id) {
                    // Redirect to Stripe Checkout
                    const result = await stripe.redirectToCheckout({
                        sessionId: session.session_id
                    });

                    if (result.error) {
                        throw new Error(result.error.message);
                    }
                } else {
                    throw new Error('Failed to create checkout session');
                }
            } catch (error) {
                errorMessage.textContent = error.message;
                errorMessage.style.display = 'block';
                checkoutButton.disabled = false;
                checkoutButton.textContent = 'Proceed to Payment';
            }
        });
    </script>
</body>
</html>
