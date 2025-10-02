<?php
require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\Auth;
use EmailVerifier\SubscriptionManager;

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

$isLoggedIn = Auth::check();
$user = $isLoggedIn ? Auth::user() : null;
$currentSubscription = $user ? SubscriptionManager::getUserSubscription($user['id']) : null;

$plans = SubscriptionManager::getPlans();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing Plans - EmailVerifier</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            text-decoration: none;
            color: white;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 2rem;
        }

        .btn {
            display: inline-block;
            background: white;
            color: #667eea;
            padding: 10px 24px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .hero-section {
            background: white;
            padding: 4rem 0;
            text-align: center;
        }

        .hero-section h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #333;
        }

        .hero-section p {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 2rem;
        }

        .billing-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin: 2rem 0;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            padding: 3rem 0;
        }

        .pricing-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: relative;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }

        .pricing-card.featured {
            border: 3px solid #667eea;
            transform: scale(1.05);
        }

        .pricing-card.current {
            border: 3px solid #28a745;
        }

        .badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: #667eea;
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge.current-plan {
            background: #28a745;
        }

        .plan-name {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #333;
        }

        .plan-description {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            min-height: 40px;
        }

        .plan-price {
            font-size: 3rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .plan-price span {
            font-size: 1rem;
            color: #999;
        }

        .plan-credits {
            color: #666;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
        }

        .features-list {
            list-style: none;
            margin: 2rem 0;
            text-align: left;
        }

        .features-list li {
            padding: 0.5rem 0;
            color: #555;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .features-list li:before {
            content: "✓";
            color: #667eea;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .btn-select-plan {
            width: 100%;
            padding: 12px;
            font-size: 1rem;
        }

        .comparison-table {
            margin: 4rem 0;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .checkmark {
            color: #28a745;
            font-weight: bold;
        }

        .faq-section {
            margin: 4rem 0;
            background: white;
            border-radius: 12px;
            padding: 3rem;
        }

        .faq-section h2 {
            text-align: center;
            margin-bottom: 2rem;
        }

        .faq-item {
            margin-bottom: 1.5rem;
        }

        .faq-item h3 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="index.php" class="logo">📧 EmailVerifier</a>
                <div class="nav-links">
                    <a href="index.php#features">Features</a>
                    <a href="pricing.php">Pricing</a>
                    <?php if ($isLoggedIn): ?>
                        <a href="dashboard.php">Dashboard</a>
                        <a href="logout.php" class="btn">Logout</a>
                    <?php else: ?>
                        <a href="login.php">Sign In</a>
                        <a href="register.php" class="btn">Start Free</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <section class="hero-section">
        <div class="container">
            <h1>Choose Your Plan</h1>
            <p>Start free, upgrade when you need more. No credit card required for free tier.</p>
        </div>
    </section>

    <section>
        <div class="container">
            <div class="pricing-grid">
                <?php foreach ($plans as $plan):
                    $features = json_decode($plan['features'], true) ?: [];
                    $isCurrent = $currentSubscription && $currentSubscription['plan_id'] == $plan['id'];
                    $isFeatured = $plan['slug'] === 'professional';
                ?>
                <div class="pricing-card <?= $isFeatured ? 'featured' : '' ?> <?= $isCurrent ? 'current' : '' ?>">
                    <?php if ($isFeatured): ?>
                        <div class="badge">Most Popular</div>
                    <?php endif; ?>
                    <?php if ($isCurrent): ?>
                        <div class="badge current-plan">Current Plan</div>
                    <?php endif; ?>

                    <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
                    <div class="plan-description"><?= htmlspecialchars($plan['description']) ?></div>

                    <div class="plan-price">
                        $<?= number_format($plan['price'], 0) ?>
                        <span>/<?= $plan['billing_period'] === 'monthly' ? 'month' : 'year' ?></span>
                    </div>

                    <div class="plan-credits">
                        <?= number_format($plan['credits_included']) ?> verifications
                    </div>

                    <?php if (!empty($features)): ?>
                    <ul class="features-list">
                        <?php foreach ($features as $feature): ?>
                            <li><?= htmlspecialchars($feature) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <?php if ($isCurrent): ?>
                        <a href="dashboard.php?tab=subscription" class="btn btn-select-plan" style="background: #28a745;">
                            Manage Subscription
                        </a>
                    <?php elseif ($plan['slug'] === 'free'): ?>
                        <?php if ($isLoggedIn): ?>
                            <button class="btn btn-select-plan" disabled style="opacity: 0.5;">
                                Current Plan
                            </button>
                        <?php else: ?>
                            <a href="register.php" class="btn btn-primary btn-select-plan">
                                Get Started Free
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($isLoggedIn): ?>
                            <a href="checkout.php?plan=<?= $plan['slug'] ?>" class="btn btn-primary btn-select-plan">
                                Subscribe Now
                            </a>
                        <?php else: ?>
                            <a href="register.php" class="btn btn-primary btn-select-plan">
                                Sign Up to Subscribe
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="faq-section">
                <h2>Frequently Asked Questions</h2>

                <div class="faq-item">
                    <h3>How does billing work?</h3>
                    <p>All paid plans are billed monthly. You can cancel anytime and will retain access until the end of your billing period.</p>
                </div>

                <div class="faq-item">
                    <h3>Do credits expire?</h3>
                    <p>No! Purchased credits never expire. Monthly subscription credits renew each month.</p>
                </div>

                <div class="faq-item">
                    <h3>Can I change plans?</h3>
                    <p>Yes, you can upgrade or downgrade at any time. Changes take effect at your next billing cycle.</p>
                </div>

                <div class="faq-item">
                    <h3>What payment methods do you accept?</h3>
                    <p>We accept all major credit cards and debit cards through Stripe. Enterprise customers can arrange wire transfers.</p>
                </div>

                <div class="faq-item">
                    <h3>Is there a free trial?</h3>
                    <p>Yes! Our free tier includes 100 verifications per month, no credit card required. You can test all features before upgrading.</p>
                </div>

                <div class="faq-item">
                    <h3>What happens if I exceed my monthly limit?</h3>
                    <p>You can purchase additional credits or upgrade to a higher plan. We'll notify you when you're approaching your limit.</p>
                </div>
            </div>
        </div>
    </section>
</body>
</html>
