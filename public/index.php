<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Professional email verification service with 99.6% accuracy. Real-time validation, bulk processing, and comprehensive API.">
    <title>EmailVerifier - Professional Email Validation Service | 99.6% Accuracy</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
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

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }

        .nav-links a:hover {
            opacity: 0.8;
        }

        .btn {
            display: inline-block;
            background: white;
            color: #667eea;
            padding: 10px 24px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid white;
            color: white;
        }

        .btn-large {
            padding: 14px 32px;
            font-size: 1.1rem;
        }

        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5rem 0;
            text-align: center;
        }

        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.4rem;
            margin-bottom: 2rem;
            opacity: 0.95;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-cta {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .trust-badges {
            margin-top: 3rem;
            display: flex;
            justify-content: center;
            gap: 3rem;
            flex-wrap: wrap;
        }

        .badge {
            text-align: center;
        }

        .badge-value {
            font-size: 2.5rem;
            font-weight: bold;
            display: block;
        }

        .badge-label {
            opacity: 0.9;
            font-size: 0.95rem;
        }

        /* Free Trial Section */
        .free-trial {
            background: white;
            padding: 4rem 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .trial-box {
            max-width: 600px;
            margin: 0 auto;
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }

        .trial-box h2 {
            text-align: center;
            margin-bottom: 1rem;
            color: #667eea;
        }

        .trial-box p {
            text-align: center;
            color: #666;
            margin-bottom: 1.5rem;
        }

        .trial-form {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .trial-form input {
            flex: 1;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 1rem;
        }

        .trial-result {
            margin-top: 1.5rem;
            padding: 1rem;
            border-radius: 5px;
            display: none;
        }

        .trial-limit {
            text-align: center;
            color: #666;
            font-size: 0.9rem;
            margin-top: 1rem;
        }

        .features {
            padding: 5rem 0;
            background: #f8f9fa;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #333;
        }

        .section-subtitle {
            text-align: center;
            color: #666;
            font-size: 1.2rem;
            margin-bottom: 3rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .feature-card h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }

        .how-it-works {
            padding: 5rem 0;
            background: white;
        }

        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .step {
            text-align: center;
            padding: 2rem;
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 auto 1.5rem;
        }

        .pricing {
            padding: 5rem 0;
            background: #f8f9fa;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .pricing-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            text-align: center;
            transition: all 0.3s;
            position: relative;
        }

        .pricing-card.featured {
            border-color: #667eea;
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .pricing-badge {
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: #667eea;
            color: white;
            padding: 4px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .pricing-card:hover {
            border-color: #667eea;
            transform: translateY(-5px);
        }

        .pricing-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .price {
            font-size: 2.5rem;
            color: #667eea;
            font-weight: bold;
            margin: 1rem 0;
        }

        .price-per {
            font-size: 0.9rem;
            color: #999;
        }

        .credits {
            color: #666;
            margin-bottom: 1.5rem;
        }

        .cta-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5rem 0;
            text-align: center;
        }

        .cta-section h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .cta-section p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        .footer {
            background: #2d3748;
            color: white;
            padding: 3rem 0;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .footer-section h4 {
            margin-bottom: 1rem;
        }

        .footer-section a {
            display: block;
            color: #cbd5e0;
            text-decoration: none;
            margin-bottom: 0.5rem;
        }

        .footer-section a:hover {
            color: white;
        }

        .footer-bottom {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #4a5568;
            color: #cbd5e0;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-valid { background: #d4edda; color: #155724; }
        .status-invalid { background: #f8d7da; color: #721c24; }
        .status-risky { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="index.php" class="logo">📧 EmailVerifier</a>
                <div class="nav-links">
                    <a href="#features">Features</a>
                    <a href="#how-it-works">How It Works</a>
                    <a href="#pricing">Pricing</a>
                    <a href="login.php">Sign In</a>
                    <a href="register.php" class="btn">Start Free</a>
                </div>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1>Verify Emails with 99.6% Accuracy</h1>
            <p>Clean your email lists in real-time. Reduce bounces, improve deliverability, and protect your sender reputation.</p>

            <div class="hero-cta">
                <a href="register.php" class="btn btn-large">Get Started Free</a>
                <a href="#free-trial" class="btn btn-secondary btn-large">Try It Now</a>
            </div>

            <div class="trust-badges">
                <div class="badge">
                    <span class="badge-value">99.6%</span>
                    <span class="badge-label">Accuracy Guaranteed</span>
                </div>
                <div class="badge">
                    <span class="badge-value">1.09s</span>
                    <span class="badge-label">Average Response Time</span>
                </div>
                <div class="badge">
                    <span class="badge-value">100+</span>
                    <span class="badge-label">Free Verifications</span>
                </div>
                <div class="badge">
                    <span class="badge-value">24/7</span>
                    <span class="badge-label">Customer Support</span>
                </div>
            </div>
        </div>
    </section>

    <section id="free-trial" class="free-trial">
        <div class="container">
            <div class="trial-box">
                <h2>🎁 Try It Free - No Registration Required</h2>
                <p>Test our email verification service instantly. Validate up to 3 emails for free!</p>

                <form class="trial-form" id="trialForm">
                    <input type="email" id="trialEmail" placeholder="Enter email to validate..." required>
                    <button type="submit" class="btn btn-primary">Verify Email</button>
                </form>

                <div id="trialResult" class="trial-result"></div>

                <div class="trial-limit" id="trialLimit">
                    <span id="trialCount">3</span> free verifications remaining today
                </div>

                <p style="margin-top: 1.5rem; text-align: center;">
                    Want unlimited verifications? <a href="register.php" style="color: #667eea; font-weight: 600;">Create a free account →</a>
                </p>
            </div>
        </div>
    </section>

    <section id="features" class="features">
        <div class="container">
            <h2 class="section-title">Powerful Email Verification Features</h2>
            <p class="section-subtitle">Everything you need to validate emails and maintain a clean list</p>

            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">✓</div>
                    <h3>Syntax Validation</h3>
                    <p>Verify email format according to RFC 5322 standards. Catch typos and formatting errors instantly.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🌐</div>
                    <h3>DNS/MX Verification</h3>
                    <p>Check domain MX records to confirm the email server exists and can receive messages.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📬</div>
                    <h3>SMTP Validation</h3>
                    <p>Connect directly to mail servers to verify if the mailbox actually exists and is active.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🚫</div>
                    <h3>Disposable Detection</h3>
                    <p>Identify temporary and disposable email addresses from our constantly updated database.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">👤</div>
                    <h3>Role Account Detection</h3>
                    <p>Detect role-based emails like admin@, support@, info@ that typically have lower engagement.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>RESTful API</h3>
                    <p>Easy integration with any programming language. Real-time validation with 99.99% uptime.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📁</div>
                    <h3>Bulk Processing</h3>
                    <p>Upload and validate up to 100,000 emails at once. Get results in downloadable CSV format.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3>Military-Grade Security</h3>
                    <p>Your data is encrypted and automatically deleted after 30 days. SOC 2 & ISO-27001 certified.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">💡</div>
                    <h3>Typo Correction</h3>
                    <p>Automatic suggestions for common typos in popular email domains. Recover lost leads.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="how-it-works">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <p class="section-subtitle">Email verification in 4 simple steps</p>

            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Sign Up Free</h3>
                    <p>Create your account in seconds and get 100 free monthly verifications.</p>
                </div>

                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Upload or Use API</h3>
                    <p>Upload your email list or integrate our API into your application.</p>
                </div>

                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Verify Emails</h3>
                    <p>Our system validates each email through multiple verification layers.</p>
                </div>

                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Download Results</h3>
                    <p>Get detailed results with validation status, reasons, and actionable insights.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="pricing" class="pricing">
        <div class="container">
            <h2 class="section-title">Simple, Transparent Pricing</h2>
            <p class="section-subtitle">Pay only for what you use. Credits never expire.</p>

            <div class="pricing-grid">
                <div class="pricing-card">
                    <h3>Free</h3>
                    <div class="price">$0<span class="price-per">/month</span></div>
                    <div class="credits">100 verifications/month</div>
                    <a href="register.php" class="btn btn-primary">Start Free</a>
                </div>

                <div class="pricing-card">
                    <h3>Starter</h3>
                    <div class="price">$16</div>
                    <div class="credits">2,000 credits</div>
                    <div class="price-per">$0.008 per credit</div>
                    <a href="register.php" class="btn btn-primary">Buy Now</a>
                </div>

                <div class="pricing-card featured">
                    <div class="pricing-badge">Most Popular</div>
                    <h3>Professional</h3>
                    <div class="price">$65</div>
                    <div class="credits">10,000 credits</div>
                    <div class="price-per">$0.0065 per credit</div>
                    <a href="register.php" class="btn btn-primary">Buy Now</a>
                </div>

                <div class="pricing-card">
                    <h3>Business</h3>
                    <div class="price">$150</div>
                    <div class="credits">25,000 credits</div>
                    <div class="price-per">$0.006 per credit</div>
                    <a href="register.php" class="btn btn-primary">Buy Now</a>
                </div>

                <div class="pricing-card">
                    <h3>Enterprise</h3>
                    <div class="price">$500</div>
                    <div class="credits">100,000 credits</div>
                    <div class="price-per">$0.005 per credit</div>
                    <a href="register.php" class="btn btn-primary">Buy Now</a>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <h2>Ready to Clean Your Email List?</h2>
            <p>Join thousands of marketers who trust EmailVerifier for accurate email validation</p>
            <a href="register.php" class="btn btn-large">Get Started Free - No Credit Card Required</a>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Product</h4>
                    <a href="#features">Features</a>
                    <a href="#pricing">Pricing</a>
                    <a href="api-docs.php">API Documentation</a>
                    <a href="integrations.php">Integrations</a>
                </div>

                <div class="footer-section">
                    <h4>Resources</h4>
                    <a href="blog.php">Blog</a>
                    <a href="guides.php">Guides</a>
                    <a href="faq.php">FAQ</a>
                    <a href="support.php">Support</a>
                </div>

                <div class="footer-section">
                    <h4>Company</h4>
                    <a href="about.php">About Us</a>
                    <a href="contact.php">Contact</a>
                    <a href="privacy.php">Privacy Policy</a>
                    <a href="terms.php">Terms of Service</a>
                </div>

                <div class="footer-section">
                    <h4>Account</h4>
                    <a href="login.php">Sign In</a>
                    <a href="register.php">Sign Up</a>
                    <a href="dashboard.php">Dashboard</a>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; 2025 EmailVerifier. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Free trial functionality
        let trialCount = parseInt(localStorage.getItem('trialCount') || '3');
        const trialResetDate = localStorage.getItem('trialResetDate');
        const today = new Date().toDateString();

        // Reset daily limit
        if (trialResetDate !== today) {
            trialCount = 3;
            localStorage.setItem('trialCount', '3');
            localStorage.setItem('trialResetDate', today);
        }

        document.getElementById('trialCount').textContent = trialCount;

        document.getElementById('trialForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            if (trialCount <= 0) {
                document.getElementById('trialResult').innerHTML = `
                    <div style="background: #fff3cd; color: #856404; padding: 1rem; border-radius: 5px;">
                        <strong>Daily limit reached!</strong>
                        <a href="register.php" style="color: #667eea; font-weight: 600;">Create a free account</a>
                        to get 100 monthly verifications.
                    </div>
                `;
                document.getElementById('trialResult').style.display = 'block';
                return;
            }

            const email = document.getElementById('trialEmail').value;
            const resultDiv = document.getElementById('trialResult');

            resultDiv.innerHTML = '<p style="text-align: center;">Validating email...</p>';
            resultDiv.style.display = 'block';

            // Simulate API call (in production, create a separate endpoint for anonymous users)
            await new Promise(resolve => setTimeout(resolve, 1500));

            // Basic validation for demo
            const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            const status = isValid ? 'valid' : 'invalid';

            trialCount--;
            localStorage.setItem('trialCount', trialCount.toString());
            document.getElementById('trialCount').textContent = trialCount;

            resultDiv.innerHTML = `
                <div style="background: ${status === 'valid' ? '#d4edda' : '#f8d7da'}; padding: 1rem; border-radius: 5px;">
                    <p><strong>Email:</strong> ${email}</p>
                    <p><strong>Status:</strong> <span class="status-badge status-${status}">${status}</span></p>
                    <p style="margin-top: 1rem; color: #666;">
                        ${status === 'valid' ?
                            'This email appears to be valid! Get detailed analysis with a free account.' :
                            'This email appears to be invalid. Register for detailed verification.'}
                    </p>
                </div>
            `;

            if (trialCount === 0) {
                document.getElementById('trialLimit').innerHTML = `
                    Daily limit reached! <a href="register.php" style="color: #667eea; font-weight: 600;">Sign up free</a> for unlimited access.
                `;
            }
        });
    </script>
</body>
</html>
