# EmailVerifier - Quick Start Guide

## 🚀 Get Running in 10 Minutes

### Step 1: Database Setup (2 min)
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p email_verifier < database/subscriptions_schema.sql
```

### Step 2: Environment Config (1 min)
```bash
cp .env.example .env
# Edit .env with your database credentials
```

### Step 3: Stripe Setup (3 min)
1. Sign up at [stripe.com](https://stripe.com)
2. Get test API keys from Dashboard → Developers → API Keys
3. Add to `.env`:
```env
STRIPE_PUBLISHABLE_KEY=pk_test_your_key
STRIPE_SECRET_KEY=sk_test_your_key
```

### Step 4: Create Stripe Products (2 min)
In Stripe Dashboard → Products, create these recurring prices:
- Starter: $19/month
- Professional: $49/month
- Business: $99/month
- Enterprise: $299/month

Copy each Price ID and update database:
```sql
UPDATE subscription_plans SET stripe_price_id = 'price_xxx' WHERE slug = 'starter';
-- Repeat for each plan
```

### Step 5: Start Worker (1 min)
```bash
php workers/batch-worker.php &
```

### Step 6: Test It! (1 min)
```
http://localhost/public/index.php
```

## ✅ What You Have Now

- **Full email validation** (syntax, DNS, SMTP)
- **Free trial** (3 emails/day for anonymous users)
- **Registration system** (100 free credits)
- **Subscription plans** with Stripe
- **API endpoints** for validation
- **Batch processing** (CSV/TXT upload)
- **Dashboard** with stats

## 🧪 Test Subscription Flow

1. Register: `http://localhost/public/register.php`
2. Go to pricing: `http://localhost/public/pricing.php`
3. Click "Subscribe Now" on any plan
4. Use test card: **4242 4242 4242 4242**
5. Any future expiry, any CVC
6. Boom! You're subscribed ✨

## 📡 Setup Webhooks (Important!)

### Local Testing:
```bash
stripe listen --forward-to http://localhost/api/stripe-webhook.php
# Copy the webhook secret to .env
```

### Production:
- Stripe Dashboard → Developers → Webhooks
- Add: `https://yourdomain.com/api/stripe-webhook.php`
- Events: `checkout.session.completed`, `customer.subscription.*`, `invoice.*`

## 🔑 API Usage

Get your API key from dashboard, then:

```bash
curl -X POST http://localhost/api/validate.php \
  -H "X-API-Key: your-api-key" \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com"}'
```

## 📊 Key Features

### For Anonymous Users:
- Try 3 free validations/day
- See basic validation results
- Prompted to register

### For Free Users:
- 100 credits/month
- Full API access
- Batch processing
- Dashboard

### For Paid Users:
- 5K-150K credits/month
- Automatic renewal
- Priority support
- Advanced features

## 🎯 Next Steps

1. **Test everything locally**
2. **Review [STRIPE_SETUP.md](STRIPE_SETUP.md)** for detailed Stripe config
3. **Check [COMPLETE_GUIDE.md](COMPLETE_GUIDE.md)** for full documentation
4. **Deploy to production** (see checklist in guides)

## 🐛 Troubleshooting

**Webhook not working?**
```bash
# Check webhook logs
SELECT * FROM stripe_webhooks ORDER BY created_at DESC;
```

**Credits not deducting?**
```bash
# Check transactions
SELECT * FROM credit_transactions ORDER BY created_at DESC;
```

**Batch processing stuck?**
```bash
# Restart worker
pkill -f batch-worker
php workers/batch-worker.php &
```

## 📚 Documentation Files

- `README.md` - Overview & features
- `INSTALLATION.md` - Detailed installation
- `API_DOCUMENTATION.md` - Complete API reference
- `STRIPE_SETUP.md` - Stripe integration guide
- `COMPLETE_GUIDE.md` - Everything explained
- `QUICK_START.md` - This file!

## 🎉 You're Ready!

Your email verification service is **production-ready** with:

✅ Email validation engine
✅ Subscription system (Stripe)
✅ API with authentication
✅ Free trial system
✅ Dashboard & analytics
✅ Batch processing
✅ Payment webhooks

**Start marketing and get customers!** 🚀

---

**Questions?** Check the documentation files or Stripe support.
