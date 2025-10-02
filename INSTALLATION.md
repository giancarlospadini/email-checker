# Guida all'Installazione - EmailVerifier

## 🚀 Installazione Rapida

### 1. Requisiti di Sistema

Prima di iniziare, assicurati di avere:

- **PHP** >= 7.4 con estensioni:
  - PDO
  - pdo_mysql
  - curl
  - openssl
  - mbstring
- **MySQL** >= 5.7 o MariaDB >= 10.2
- **Apache** o **Nginx**
- **Composer** (opzionale)

### 2. Download e Setup

```bash
# Clone o scarica il progetto
git clone <repository-url>
cd email-checker

# Crea le directory necessarie
mkdir -p storage/{uploads,results,logs,cache}
chmod -R 775 storage/
```

### 3. Configurazione Database

#### 3.1 Crea il Database

```bash
# Accedi a MySQL
mysql -u root -p

# Esegui lo schema
mysql -u root -p < database/schema.sql
```

Oppure manualmente:

```sql
CREATE DATABASE email_verifier;
USE email_verifier;
-- Copia e incolla il contenuto di database/schema.sql
```

#### 3.2 Verifica Creazione Tabelle

```sql
USE email_verifier;
SHOW TABLES;
```

Dovresti vedere queste tabelle:
- users
- validations
- batch_jobs
- credit_transactions
- payments
- api_logs
- disposable_domains
- free_email_providers
- role_patterns
- system_settings

### 4. Configurazione Applicazione

#### 4.1 File .env

```bash
# Copia il file di esempio
cp .env.example .env

# Modifica con le tue configurazioni
nano .env
```

Configura almeno queste variabili:

```bash
# Database
DB_HOST=localhost
DB_PORT=3306
DB_NAME=email_verifier
DB_USER=root
DB_PASS=your-password

# Application
APP_URL=http://localhost
APP_ENV=production
APP_DEBUG=false
```

### 5. Configurazione Web Server

#### Opzione A: Apache

Il file `.htaccess` è già configurato. Assicurati che `mod_rewrite` sia abilitato:

```bash
# Abilita mod_rewrite
sudo a2enmod rewrite

# Riavvia Apache
sudo systemctl restart apache2
```

**VirtualHost Apache** (raccomandato):

```apache
<VirtualHost *:80>
    ServerName emailverifier.local
    DocumentRoot /path/to/email-checker/public

    <Directory /path/to/email-checker/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/emailverifier-error.log
    CustomLog ${APACHE_LOG_DIR}/emailverifier-access.log combined
</VirtualHost>
```

#### Opzione B: Nginx

Crea file di configurazione:

```bash
sudo nano /etc/nginx/sites-available/emailverifier
```

Aggiungi:

```nginx
server {
    listen 80;
    server_name emailverifier.local;
    root /path/to/email-checker/public;
    index index.php index.html;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Abilita il sito:

```bash
sudo ln -s /etc/nginx/sites-available/emailverifier /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### 6. Configurazione Worker Batch Processing

Il worker processa i job di validazione batch in background.

#### Opzione A: Nohup (semplice)

```bash
# Avvia worker in background
nohup php workers/batch-worker.php > storage/logs/worker.log 2>&1 &

# Verifica che sia in esecuzione
ps aux | grep batch-worker
```

#### Opzione B: Systemd (produzione - consigliato)

Crea file service:

```bash
sudo nano /etc/systemd/system/email-verifier-worker.service
```

Contenuto:

```ini
[Unit]
Description=EmailVerifier Batch Processing Worker
After=network.target mysql.service

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/path/to/email-checker
ExecStart=/usr/bin/php /path/to/email-checker/workers/batch-worker.php
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Avvia il servizio:

```bash
sudo systemctl daemon-reload
sudo systemctl enable email-verifier-worker
sudo systemctl start email-verifier-worker
sudo systemctl status email-verifier-worker
```

Gestione servizio:

```bash
# Stop
sudo systemctl stop email-verifier-worker

# Restart
sudo systemctl restart email-verifier-worker

# Log
sudo journalctl -u email-verifier-worker -f
```

#### Opzione C: Supervisor (alternativa)

Installa supervisor:

```bash
sudo apt-get install supervisor
```

Crea configurazione:

```bash
sudo nano /etc/supervisor/conf.d/email-verifier-worker.conf
```

```ini
[program:email-verifier-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/email-checker/workers/batch-worker.php
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/email-checker/storage/logs/worker.log
```

Applica:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start email-verifier-worker:*
```

### 7. Test Installazione

#### 7.1 Verifica Accesso Web

Apri il browser:

```
http://localhost
# oppure
http://emailverifier.local
```

Dovresti vedere la homepage.

#### 7.2 Test Registrazione

1. Vai su `/register.php`
2. Registra un nuovo account
3. Login con le credenziali
4. Verifica di vedere la dashboard

#### 7.3 Test API

```bash
# Ottieni la tua API key dalla dashboard
# Poi testa:

curl -X POST http://localhost/api/validate.php \
  -H "X-API-Key: YOUR_API_KEY_HERE" \
  -H "Content-Type: application/json" \
  -d '{"email":"test@gmail.com"}'
```

Dovresti ricevere una risposta JSON con il risultato della validazione.

#### 7.4 Test Batch Processing

1. Crea un file CSV con lista di email:
   ```csv
   test1@gmail.com
   test2@yahoo.com
   invalid@domain123456.com
   ```

2. Carica tramite dashboard nella sezione "Batch Upload"

3. Verifica nei log del worker:
   ```bash
   tail -f storage/logs/worker.log
   ```

### 8. Configurazioni Avanzate

#### 8.1 Aumentare Limite Upload File

**PHP (php.ini):**

```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
memory_limit = 512M
```

Riavvia PHP-FPM:
```bash
sudo systemctl restart php7.4-fpm
```

#### 8.2 Performance MySQL

Per database con molte validazioni:

```sql
-- Indici aggiuntivi se necessario
ALTER TABLE validations ADD INDEX idx_user_created (user_id, created_at);
ALTER TABLE batch_jobs ADD INDEX idx_status_created (status, created_at);
```

#### 8.3 Cron per Pulizia Automatica

Aggiungi a crontab:

```bash
crontab -e
```

Aggiungi:

```bash
# Pulizia file batch vecchi di 30 giorni (ogni giorno alle 2 AM)
0 2 * * * php /path/to/email-checker/workers/cleanup.php

# Reset crediti free tier (1° di ogni mese alle 00:00)
0 0 1 * * mysql -u root -p'password' email_verifier -e "UPDATE users SET credits = credits + 100 WHERE subscription_tier = 'free'"
```

### 9. SSL/HTTPS (Produzione)

#### Con Let's Encrypt (Certbot)

```bash
# Installa certbot
sudo apt-get install certbot python3-certbot-apache

# Ottieni certificato
sudo certbot --apache -d emailverifier.com -d www.emailverifier.com

# Auto-rinnovo
sudo certbot renew --dry-run
```

Per Nginx:

```bash
sudo apt-get install certbot python3-certbot-nginx
sudo certbot --nginx -d emailverifier.com
```

### 10. Monitoring e Manutenzione

#### Log Files

```bash
# Application logs
tail -f storage/logs/worker.log

# Web server logs
tail -f /var/log/apache2/emailverifier-error.log
tail -f /var/log/nginx/error.log

# MySQL slow query log
tail -f /var/log/mysql/mysql-slow.log
```

#### Database Backup

```bash
# Backup giornaliero
0 3 * * * mysqldump -u root -p'password' email_verifier > /backups/email_verifier_$(date +\%Y\%m\%d).sql
```

### 11. Troubleshooting

#### Problema: "Database connection failed"

```bash
# Verifica MySQL sia in esecuzione
sudo systemctl status mysql

# Verifica credenziali in .env
cat .env | grep DB_

# Test connessione
mysql -u root -p -e "SELECT 1"
```

#### Problema: "Permission denied" su storage/

```bash
# Imposta permessi corretti
sudo chown -R www-data:www-data storage/
sudo chmod -R 775 storage/
```

#### Problema: API returns 500 error

```bash
# Abilita debug mode
# In .env:
APP_DEBUG=true

# Controlla log errori PHP
tail -f /var/log/apache2/error.log
```

#### Problema: Worker non processa job

```bash
# Verifica worker sia in esecuzione
ps aux | grep batch-worker

# Restart worker
sudo systemctl restart email-verifier-worker

# Controlla log
tail -f storage/logs/worker.log
```

### 12. Checklist Post-Installazione

- [ ] Database creato e popolato
- [ ] File .env configurato
- [ ] Web server configurato e funzionante
- [ ] Worker batch processing avviato
- [ ] Test registrazione utente completato
- [ ] Test API validazione singola OK
- [ ] Test batch upload OK
- [ ] SSL/HTTPS configurato (produzione)
- [ ] Backup automatici configurati
- [ ] Monitoring configurato

### 13. Prossimi Passi

1. **Integrazione pagamenti**: Configura Stripe o PayPal per acquisto crediti
2. **Email verification**: Implementa invio email di verifica account
3. **Dashboard admin**: Crea pannello amministrazione
4. **API rate limiting**: Implementa rate limiting avanzato
5. **CDN**: Configura CDN per assets statici

## 🆘 Supporto

Se incontri problemi:

1. Controlla i log: `storage/logs/`
2. Verifica documentazione: `README.md`
3. Cerca in issues GitHub
4. Contatta supporto tecnico

---

**Installazione completata!** 🎉

La tua applicazione EmailVerifier è ora operativa.
