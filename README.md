# EmailVerifier - Servizio di Validazione Email

Un servizio completo di validazione email simile a ZeroBounce, sviluppato in PHP con database MySQL.

## 🚀 Funzionalità

### Validazione Email Avanzata
- ✅ **Validazione sintassi** (RFC 5322)
- 🌐 **Verifica DNS/MX records**
- 📬 **Validazione SMTP** (verifica esistenza casella)
- 🚫 **Rilevamento email disposable**
- 👤 **Identificazione email role-based** (admin@, support@, etc.)
- 📧 **Rilevamento provider gratuiti** (Gmail, Yahoo, etc.)
- 💡 **Correzione automatica errori di battitura**
- 🔍 **Rilevamento domini catch-all**

### Sistema Crediti
- 💳 100 crediti gratuiti mensili (tier free)
- 📦 Pacchetti crediti acquistabili
- 💰 Crediti mai in scadenza
- 📊 Storico transazioni completo

### API RESTful
- 🔌 API completa per validazione singola
- 📁 Endpoint per batch validation
- 🔑 Autenticazione via API key
- 📈 Rate limiting e logging

### Batch Processing
- 📤 Upload file CSV/TXT
- ⚡ Processamento asincrono
- 📊 Risultati scaricabili in CSV
- 🗑️ Auto-cancellazione dati dopo 30 giorni

### Dashboard Utente
- 📈 Statistiche dettagliate
- 📋 Storico validazioni
- 🔑 Gestione API key
- 💼 Gestione batch jobs

## 📋 Requisiti

- PHP >= 7.4
- MySQL >= 5.7
- Apache/Nginx
- Estensioni PHP: PDO, mysqli, curl, openssl

## 🛠️ Installazione

### 1. Clona il repository
```bash
git clone <repository-url>
cd email-checker
```

### 2. Configura il database
```bash
# Crea il database
mysql -u root -p < database/schema.sql
```

### 3. Configura l'ambiente
```bash
# Copia il file di esempio
cp .env.example .env

# Modifica .env con le tue configurazioni
nano .env
```

### 4. Installa dipendenze (opzionale se usi Composer)
```bash
composer install
```

### 5. Configura il web server

#### Apache
Il file `.htaccess` è già configurato.

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/email-checker/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 6. Avvia il worker per batch processing
```bash
# In background con nohup
nohup php workers/batch-worker.php > logs/worker.log 2>&1 &

# Oppure con systemd (consigliato per produzione)
# Crea file /etc/systemd/system/email-verifier-worker.service
```

## 📚 Utilizzo API

### Endpoint: Validazione Singola Email

**POST** `/api/validate.php`

**Headers:**
```
X-API-Key: your-api-key-here
Content-Type: application/json
```

**Body:**
```json
{
    "email": "test@example.com"
}
```

**Response:**
```json
{
    "success": true,
    "validation_id": 123,
    "email": "test@example.com",
    "status": "valid",
    "sub_status": null,
    "reason": "Valid email address",
    "domain": "example.com",
    "mx_found": true,
    "mx_record": "mail.example.com",
    "smtp_provider": null,
    "is_disposable": false,
    "is_role_account": false,
    "is_free_email": false,
    "did_you_mean": null,
    "processing_time_ms": 1250,
    "credits_remaining": 99
}
```

### Endpoint: Batch Validation

**POST** `/api/batch-validate.php`

**Headers:**
```
X-API-Key: your-api-key-here
```

**Body:** (multipart/form-data)
- `file`: File CSV o TXT con lista di email

**Response:**
```json
{
    "success": true,
    "job_id": "uuid-here",
    "total_emails": 1000,
    "status": "pending",
    "message": "Batch job created successfully",
    "estimated_completion": "2025-01-15 14:30:00"
}
```

### Esempio cURL

```bash
# Validazione singola
curl -X POST http://your-domain.com/api/validate.php \
  -H "X-API-Key: your-api-key" \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com"}'

# Batch upload
curl -X POST http://your-domain.com/api/batch-validate.php \
  -H "X-API-Key: your-api-key" \
  -F "file=@emails.csv"
```

### Esempio PHP

```php
$apiKey = 'your-api-key';
$email = 'test@example.com';

$ch = curl_init('http://your-domain.com/api/validate.php');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['email' => $email]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-API-Key: ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$result = json_decode($response, true);

print_r($result);
```

### Esempio JavaScript

```javascript
const apiKey = 'your-api-key';
const email = 'test@example.com';

fetch('http://your-domain.com/api/validate.php', {
    method: 'POST',
    headers: {
        'X-API-Key': apiKey,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({ email })
})
.then(response => response.json())
.then(data => console.log(data));
```

## 📊 Status di Validazione

- **valid**: Email valida e deliverable
- **invalid**: Email non valida o mailbox inesistente
- **risky**: Email rischiosa (catch-all, role-based)
- **disposable**: Email temporanea/disposable
- **catch-all**: Dominio accept-all (accetta qualsiasi email)
- **unknown**: Impossibile verificare con certezza

## 💰 Prezzi

| Piano | Crediti | Prezzo | Prezzo/Credito |
|-------|---------|--------|----------------|
| Free | 100/mese | €0 | - |
| Starter | 2.000 | €16 | €0.008 |
| Basic | 5.000 | €35 | €0.007 |
| Professional | 10.000 | €65 | €0.0065 |
| Business | 25.000 | €150 | €0.006 |
| Enterprise | 100.000 | €500 | €0.005 |

## 📁 Struttura Progetto

```
email-checker/
├── api/                    # API endpoints
│   ├── validate.php       # Validazione singola
│   └── batch-validate.php # Batch upload
├── config/                # Configurazione
│   └── config.php
├── database/              # Schema database
│   └── schema.sql
├── public/                # Frontend pubblico
│   ├── index.php         # Homepage
│   ├── register.php      # Registrazione
│   ├── login.php         # Login
│   └── dashboard.php     # Dashboard utente
├── src/                   # Classi core
│   ├── Database.php      # Database wrapper
│   ├── Auth.php          # Autenticazione
│   ├── EmailValidator.php # Engine validazione
│   ├── CreditManager.php # Gestione crediti
│   └── BatchProcessor.php # Batch processing
├── workers/               # Background workers
│   └── batch-worker.php  # Worker batch processing
├── storage/              # File storage
│   ├── uploads/         # File caricati
│   ├── results/         # Risultati batch
│   └── logs/            # Log applicazione
├── .env.example         # Configurazione esempio
├── .htaccess           # Apache config
└── README.md           # Questo file
```

## 🔒 Sicurezza

- Password hashate con bcrypt (cost 12)
- API key univoche a 64 caratteri
- Validazione input su tutti gli endpoint
- Protezione contro SQL injection (prepared statements)
- Rate limiting API
- Auto-cancellazione dati dopo 30 giorni
- Headers di sicurezza HTTP

## 🐛 Troubleshooting

### Errore connessione database
```bash
# Verifica credenziali in .env
DB_HOST=localhost
DB_NAME=email_verifier
DB_USER=root
DB_PASS=your-password
```

### Worker batch non processa job
```bash
# Verifica che il worker sia in esecuzione
ps aux | grep batch-worker

# Riavvia il worker
pkill -f batch-worker.php
nohup php workers/batch-worker.php > logs/worker.log 2>&1 &
```

### SMTP timeout
```bash
# Aumenta timeout in config/config.php
'smtp_timeout' => 30, // secondi
```

## 📝 License

Questo progetto è proprietario. Tutti i diritti riservati.

## 👨‍💻 Autore

Sviluppato per fornire un servizio di validazione email professionale simile a ZeroBounce.

## 🆘 Supporto

Per supporto tecnico o domande:
- Email: support@emailverifier.com
- Documentazione: [Link alla documentazione]
