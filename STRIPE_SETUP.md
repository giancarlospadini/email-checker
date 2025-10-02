# Stripe Integration Setup Guide

## Overview

The EmailVerifier application now includes a complete subscription system powered by Stripe. This guide will help you set up Stripe integration and configure subscription plans.

---

## Prerequisites

1. **Stripe Account**: Sign up at [https://stripe.com](https://stripe.com)
2. **Database**: Run the subscription schema migrations
3. **HTTPS**: Stripe requires HTTPS for production (use ngrok for local testing)

---

## Step 1: Install Subscription Schema

Run the subscription schema SQL file to create necessary tables:

```bash
mysql -u root -p email_verifier < database/subscriptions_schema.sql
```

This creates:
- `subscription_plans` - Available subscription tiers
- `subscriptions` - User subscriptions
- `payment_history` - Payment records
- `stripe_webhooks` - Webhook event logs

---

## Step 2: Configure Stripe API Keys

### 2.1 Get Your API Keys

1. Log in to [Stripe Dashboard](https://dashboard.stripe.com)
2. Go to **Developers** → **API Keys**
3. Copy your keys:
   - **Publishable key** (starts with `pk_test_` or `pk_live_`)
   - **Secret key** (starts with `sk_test_` or `sk_live_`)

### 2.2 Add Keys to `.env`

```bash
# Copy example file
cp .env.example .env

# Edit .env and add your keys
STRIPE_PUBLISHABLE_KEY=pk_test_your_key_here
STRIPE_SECRET_KEY=sk_test_your_key_here
STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret_here  # We'll get this in Step 4
```

---

## Step 3: Create Stripe Products and Prices

You need to create products in Stripe Dashboard for each subscription plan.

### 3.1 Create Products in Stripe

Go to **Products** → **Add Product** and create:

1. **Starter Plan**
   - Name: "Starter"
   - Price: $19.00 USD
   - Billing: Monthly recurring
   - Copy the Price ID (starts with `price_`)

2. **Professional Plan**
   - Name: "Professional"
   - Price: $49.00 USD
   - Billing: Monthly recurring
   - Copy the Price ID

3. **Business Plan**
   - Name: "Business"
   - Price: $99.00 USD
   - Billing: Monthly recurring
   - Copy the Price ID

4. **Enterprise Plan**
   - Name: "Enterprise"
   - Price: $299.00 USD
   - Billing: Monthly recurring
   - Copy the Price ID

### 3.2 Update Database with Stripe Price IDs

```sql
UPDATE subscription_plans SET stripe_price_id = 'price_starter_id' WHERE slug = 'starter';
UPDATE subscription_plans SET stripe_price_id = 'price_professional_id' WHERE slug = 'professional';
UPDATE subscription_plans SET stripe_price_id = 'price_business_id' WHERE slug = 'business';
UPDATE subscription_plans SET stripe_price_id = 'price_enterprise_id' WHERE slug = 'enterprise';
```

---

## Step 4: Setup Stripe Webhooks

Webhooks allow Stripe to notify your application about events (payments, cancellations, etc.)

### 4.1 Local Testing with Stripe CLI

For local development, use Stripe CLI:

```bash
# Install Stripe CLI
# Windows: scoop install stripe
# Mac: brew install stripe/stripe-cli/stripe
# Linux: See https://stripe.com/docs/stripe-cli

# Login
stripe login

# Forward webhooks to local server
stripe listen --forward-to http://localhost/api/stripe-webhook.php

# Copy the webhook signing secret (starts with whsec_)
# Add it to your .env file
```

### 4.2 Production Webhook Setup

1. Go to **Developers** → **Webhooks**
2. Click **Add endpoint**
3. **Endpoint URL**: `https://yourdomain.com/api/stripe-webhook.php`
4. **Events to listen to**:
   - `checkout.session.completed`
   - `customer.subscription.created`
   - `customer.subscription.updated`
   - `customer.subscription.deleted`
   - `invoice.payment_succeeded`
   - `invoice.payment_failed`
5. Copy the **Signing secret** and add to `.env`:
   ```
   STRIPE_WEBHOOK_SECRET=whsec_your_production_secret
   ```

---

## Step 5: Test the Integration

### 5.1 Test Subscription Flow

1. **Register an account**: `http://localhost/register.php`
2. **View pricing**: `http://localhost/pricing.php`
3. **Click "Subscribe Now"** on any paid plan
4. **Use Stripe test card**:
   - Card: `4242 4242 4242 4242`
   - Expiry: Any future date
   - CVC: Any 3 digits
   - ZIP: Any 5 digits

### 5.2 Test Cards

Stripe provides test cards for different scenarios:

```
Success: 4242 4242 4242 4242
Decline: 4000 0000 0000 0002
Insufficient funds: 4000 0000 0000 9995
3D Secure: 4000 0025 0000 3155
```

### 5.3 Verify Webhook Events

Check the webhook logs:

```sql
SELECT event_type, processed, created_at
FROM stripe_webhooks
ORDER BY created_at DESC
LIMIT 10;
```

---

## Step 6: User Flow

### Registration → Free Tier
1. User registers → Gets 100 free credits
2. No payment required
3. Full API access with credit limits

### Upgrade to Paid Plan
1. User clicks "Subscribe" on pricing page
2. Redirected to Stripe Checkout
3. Enters payment details
4. On success:
   - Subscription created in database
   - Credits added to account
   - User redirected to success page
   - Webhook processes in background

### Subscription Management
1. **View subscription**: Dashboard → Subscription tab
2. **Cancel subscription**: Can cancel anytime
3. **Change plan**: Cancel current, subscribe to new
4. **Payment history**: View all invoices

---

## Step 7: Cron Jobs (Important!)

Set up cron jobs to handle subscription renewals and expirations:

```bash
# Add to crontab (crontab -e)

# Check for expired subscriptions every hour
0 * * * * php /path/to/email-checker/workers/subscription-worker.php

# Or create a simple worker:
```

Create `workers/subscription-worker.php`:

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use EmailVerifier\Database;
use EmailVerifier\SubscriptionManager;

$config = require __DIR__ . '/../config/config.php';
Database::init($config['database']);

$count = SubscriptionManager::handleExpiredSubscriptions();
echo "Processed {$count} expired subscriptions\n";
```

---

## API Endpoints

### Created Endpoints:

1. **POST** `/api/create-checkout-session.php`
   - Creates Stripe Checkout session
   - Requires authentication
   - Body: `{"plan_slug": "professional"}`

2. **POST** `/api/stripe-webhook.php`
   - Handles Stripe webhook events
   - Verifies webhook signature
   - Processes subscription events

---

## Database Tables

### subscription_plans
- Stores available subscription tiers
- Includes pricing, features, Stripe Price IDs

### subscriptions
- User's active subscriptions
- Links to Stripe subscription ID
- Tracks billing periods and status

### payment_history
- Records all payment transactions
- Links to invoices and receipts

### stripe_webhooks
- Logs all webhook events
- Tracks processing status

---

## Features Implemented

✅ **Subscription Management**
- Create, update, cancel subscriptions
- Automatic credit allocation
- Period tracking and renewal

✅ **Stripe Checkout Integration**
- Secure hosted checkout page
- SCA (3D Secure) compliant
- Mobile responsive

✅ **Webhook Processing**
- Event verification and signature checking
- Automatic subscription updates
- Payment success/failure handling

✅ **Payment History**
- Track all transactions
- Invoice and receipt URLs
- Detailed metadata

✅ **Plan Management**
- Multiple tiers (Free, Starter, Pro, Business, Enterprise)
- Feature lists
- Flexible pricing

---

## Security Considerations

1. **Webhook Signature Verification**
   - Always verify webhook signatures
   - Prevent replay attacks with timestamp check
   - Log failed verification attempts

2. **API Key Protection**
   - Never expose secret keys in frontend
   - Store in environment variables
   - Rotate keys periodically

3. **HTTPS Required**
   - Stripe requires HTTPS in production
   - Use SSL certificates (Let's Encrypt)

4. **Rate Limiting**
   - Implement on checkout endpoint
   - Prevent subscription spam

---

## Troubleshooting

### Webhook Not Working

```bash
# Check webhook logs
tail -f /var/log/apache2/error.log

# Test webhook manually
stripe trigger customer.subscription.created
```

### Subscription Not Created

Check:
1. Stripe Price IDs are correct in database
2. Webhook secret is correct
3. Webhook endpoint is publicly accessible
4. Check `stripe_webhooks` table for errors

### Payment Failed

- Check Stripe Dashboard → Payments
- Verify webhook processed `invoice.payment_failed`
- Check user's subscription status in database

---

## Production Checklist

Before going live:

- [ ] Switch to live Stripe keys
- [ ] Update webhook endpoint to production URL
- [ ] Configure webhook events in Stripe Dashboard
- [ ] Test complete subscription flow
- [ ] Set up cron for subscription renewals
- [ ] Configure email notifications
- [ ] Test cancellation flow
- [ ] Verify refund process
- [ ] Set up monitoring/alerts
- [ ] Review Stripe security settings

---

## Next Steps

1. **Email Notifications**
   - Welcome email on subscription
   - Payment receipt
   - Subscription expiring warning
   - Payment failed notification

2. **Admin Panel**
   - View all subscriptions
   - Manual subscription management
   - Refund processing
   - Revenue analytics

3. **Advanced Features**
   - Proration for plan changes
   - Annual billing discount
   - Usage-based billing
   - Team/multi-user accounts

---

## Support Resources

- [Stripe Documentation](https://stripe.com/docs)
- [Stripe API Reference](https://stripe.com/docs/api)
- [Stripe Checkout](https://stripe.com/docs/payments/checkout)
- [Stripe Webhooks](https://stripe.com/docs/webhooks)
- [Stripe CLI](https://stripe.com/docs/stripe-cli)

---

## Testing Credentials

Use these for testing (Test mode only):

**Test Cards:**
- Success: `4242 4242 4242 4242`
- Decline: `4000 0000 0000 0002`
- 3D Secure: `4000 0025 0000 3155`

**Any future expiry, any CVC, any ZIP**

---

Your subscription system is now ready! 🎉
