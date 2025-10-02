# API Documentation - EmailVerifier

## Base URL

```
https://your-domain.com/api
```

## Authentication

Tutte le richieste API richiedono autenticazione tramite API Key.

### Metodi di Autenticazione

**1. HTTP Header (Raccomandato)**
```http
X-API-Key: your-api-key-here
```

**2. Query Parameter**
```
?api_key=your-api-key-here
```

**3. Request Body**
```json
{
    "api_key": "your-api-key-here",
    "email": "test@example.com"
}
```

## Endpoints

### 1. Email Validation

Valida una singola email.

**Endpoint:** `POST /api/validate.php`

**Headers:**
```http
Content-Type: application/json
X-API-Key: your-api-key
```

**Request Body:**
```json
{
    "email": "test@example.com"
}
```

**Success Response (200):**
```json
{
    "success": true,
    "validation_id": 12345,
    "email": "test@example.com",
    "status": "valid",
    "sub_status": null,
    "reason": "Valid email address",
    "domain": "example.com",
    "mx_found": true,
    "mx_record": "mail.example.com",
    "smtp_provider": "google",
    "is_disposable": false,
    "is_role_account": false,
    "is_free_email": false,
    "did_you_mean": null,
    "processing_time_ms": 1250,
    "credits_remaining": 9950
}
```

**Error Responses:**

```json
// 401 Unauthorized - Missing or Invalid API Key
{
    "error": "Invalid API key"
}

// 400 Bad Request - Missing email parameter
{
    "error": "Email parameter is required"
}

// 402 Payment Required - Insufficient credits
{
    "error": "Insufficient credits",
    "credits_available": 0
}
```

**Response Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `success` | boolean | Indica se la validazione è riuscita |
| `validation_id` | integer | ID univoco della validazione |
| `email` | string | Email validata |
| `status` | string | Status principale: `valid`, `invalid`, `risky`, `disposable`, `catch-all`, `unknown` |
| `sub_status` | string | Sub-status opzionale (es. `role_account`, `catch_all`) |
| `reason` | string | Descrizione del risultato |
| `domain` | string | Dominio dell'email |
| `mx_found` | boolean | Record MX trovato |
| `mx_record` | string | Server MX principale |
| `smtp_provider` | string | Provider SMTP rilevato (google, microsoft, etc.) |
| `is_disposable` | boolean | Email temporanea/disposable |
| `is_role_account` | boolean | Email di ruolo (admin@, support@) |
| `is_free_email` | boolean | Provider gratuito (Gmail, Yahoo, etc.) |
| `did_you_mean` | string | Suggerimento correzione typo |
| `processing_time_ms` | integer | Tempo di elaborazione in millisecondi |
| `credits_remaining` | integer | Crediti rimanenti dopo validazione |

**Status Values:**

- `valid` - Email valida e deliverable
- `invalid` - Email non valida o mailbox inesistente
- `risky` - Email rischiosa (catch-all, role-based)
- `disposable` - Email temporanea/disposable
- `catch-all` - Dominio catch-all (accetta qualsiasi email)
- `unknown` - Impossibile verificare con certezza

---

### 2. Batch Validation

Carica un file con lista di email per validazione batch.

**Endpoint:** `POST /api/batch-validate.php`

**Headers:**
```http
X-API-Key: your-api-key
Content-Type: multipart/form-data
```

**Request (multipart/form-data):**
```
file: [CSV or TXT file]
```

**File Format (CSV):**
```csv
email1@example.com
email2@example.com
email3@example.com
```

**File Format (TXT):**
```
email1@example.com
email2@example.com
email3@example.com
```

**Success Response (201):**
```json
{
    "success": true,
    "job_id": "a1b2c3d4-e5f6-7890-abcd-ef1234567890",
    "total_emails": 1000,
    "status": "pending",
    "message": "Batch job created successfully. Processing will start shortly.",
    "estimated_completion": "2025-01-15 14:30:00"
}
```

**Error Responses:**

```json
// 400 Bad Request - No file uploaded
{
    "error": "No file uploaded"
}

// 400 Bad Request - Invalid file format
{
    "error": "Invalid file format. Only CSV and TXT files are allowed"
}

// 400 Bad Request - File too large
{
    "error": "File size exceeds maximum allowed (50MB)"
}

// 400 Bad Request - No emails found
{
    "error": "No valid emails found in file"
}

// 400 Bad Request - Too many emails
{
    "error": "File contains too many emails. Maximum: 100000"
}

// 402 Payment Required - Insufficient credits
{
    "error": "Insufficient credits",
    "required": 1000,
    "available": 500
}
```

**Response Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `success` | boolean | Indica se il job è stato creato |
| `job_id` | string | UUID univoco del job |
| `total_emails` | integer | Numero totale di email nel file |
| `status` | string | Status del job: `pending`, `processing`, `completed`, `failed` |
| `message` | string | Messaggio descrittivo |
| `estimated_completion` | string | Stima completamento (formato: Y-m-d H:i:s) |

---

### 3. Batch Job Status

Verifica lo stato di un job batch.

**Endpoint:** `GET /api/batch-status.php?job_id={uuid}`

**Headers:**
```http
X-API-Key: your-api-key
```

**Success Response (200):**
```json
{
    "success": true,
    "job_uuid": "a1b2c3d4-e5f6-7890-abcd-ef1234567890",
    "filename": "emails.csv",
    "total_emails": 1000,
    "processed": 1000,
    "valid_count": 750,
    "invalid_count": 150,
    "risky_count": 80,
    "unknown_count": 20,
    "status": "completed",
    "result_file_path": "/path/to/results.csv",
    "created_at": "2025-01-15 13:00:00",
    "started_at": "2025-01-15 13:01:00",
    "completed_at": "2025-01-15 14:15:00",
    "error_message": null
}
```

---

### 4. Download Batch Results

Scarica i risultati di un job batch completato.

**Endpoint:** `GET /api/batch-download.php?job_id={uuid}`

**Headers:**
```http
X-API-Key: your-api-key
```

**Success Response:**
File CSV con i risultati.

**CSV Format:**
```csv
Email,Status,Sub Status,Reason,Domain,MX Found,MX Record,SMTP Provider,Is Disposable,Is Role Account,Is Free Email,Did You Mean,Processing Time (ms)
test@example.com,valid,,Valid email address,example.com,Yes,mail.example.com,google,No,No,Yes,,1250
```

---

## Code Examples

### cURL

#### Validazione Singola
```bash
curl -X POST https://your-domain.com/api/validate.php \
  -H "X-API-Key: your-api-key" \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com"}'
```

#### Batch Upload
```bash
curl -X POST https://your-domain.com/api/batch-validate.php \
  -H "X-API-Key: your-api-key" \
  -F "file=@emails.csv"
```

#### Check Batch Status
```bash
curl -X GET "https://your-domain.com/api/batch-status.php?job_id=uuid-here" \
  -H "X-API-Key: your-api-key"
```

### PHP

```php
<?php

$apiKey = 'your-api-key';
$apiUrl = 'https://your-domain.com/api/validate.php';

// Validazione singola email
function validateEmail($email, $apiKey, $apiUrl) {
    $ch = curl_init($apiUrl);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['email' => $email]),
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $apiKey,
            'Content-Type: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        return json_decode($response, true);
    }

    return ['error' => 'Request failed', 'code' => $httpCode];
}

// Utilizzo
$result = validateEmail('test@example.com', $apiKey, $apiUrl);

if ($result['success']) {
    echo "Email: " . $result['email'] . "\n";
    echo "Status: " . $result['status'] . "\n";
    echo "Credits remaining: " . $result['credits_remaining'] . "\n";
} else {
    echo "Error: " . $result['error'] . "\n";
}

// Batch upload
function uploadBatch($filePath, $apiKey) {
    $ch = curl_init('https://your-domain.com/api/batch-validate.php');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'file' => new CURLFile($filePath)
        ],
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $apiKey
        ],
        CURLOPT_RETURNTRANSFER => true
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

$batchResult = uploadBatch('emails.csv', $apiKey);
echo "Job ID: " . $batchResult['job_id'] . "\n";
```

### Python

```python
import requests
import json

API_KEY = 'your-api-key'
API_URL = 'https://your-domain.com/api'

# Validazione singola
def validate_email(email):
    headers = {
        'X-API-Key': API_KEY,
        'Content-Type': 'application/json'
    }

    data = {'email': email}

    response = requests.post(
        f'{API_URL}/validate.php',
        headers=headers,
        json=data
    )

    return response.json()

# Utilizzo
result = validate_email('test@example.com')

if result.get('success'):
    print(f"Email: {result['email']}")
    print(f"Status: {result['status']}")
    print(f"Credits: {result['credits_remaining']}")
else:
    print(f"Error: {result.get('error')}")

# Batch upload
def upload_batch(file_path):
    headers = {'X-API-Key': API_KEY}

    with open(file_path, 'rb') as f:
        files = {'file': f}
        response = requests.post(
            f'{API_URL}/batch-validate.php',
            headers=headers,
            files=files
        )

    return response.json()

batch_result = upload_batch('emails.csv')
print(f"Job ID: {batch_result['job_id']}")
```

### JavaScript (Node.js)

```javascript
const axios = require('axios');
const FormData = require('form-data');
const fs = require('fs');

const API_KEY = 'your-api-key';
const API_URL = 'https://your-domain.com/api';

// Validazione singola
async function validateEmail(email) {
    try {
        const response = await axios.post(
            `${API_URL}/validate.php`,
            { email },
            {
                headers: {
                    'X-API-Key': API_KEY,
                    'Content-Type': 'application/json'
                }
            }
        );

        return response.data;
    } catch (error) {
        return { error: error.message };
    }
}

// Utilizzo
validateEmail('test@example.com')
    .then(result => {
        if (result.success) {
            console.log(`Email: ${result.email}`);
            console.log(`Status: ${result.status}`);
            console.log(`Credits: ${result.credits_remaining}`);
        } else {
            console.log(`Error: ${result.error}`);
        }
    });

// Batch upload
async function uploadBatch(filePath) {
    const formData = new FormData();
    formData.append('file', fs.createReadStream(filePath));

    try {
        const response = await axios.post(
            `${API_URL}/batch-validate.php`,
            formData,
            {
                headers: {
                    'X-API-Key': API_KEY,
                    ...formData.getHeaders()
                }
            }
        );

        return response.data;
    } catch (error) {
        return { error: error.message };
    }
}

uploadBatch('emails.csv')
    .then(result => console.log(`Job ID: ${result.job_id}`));
```

### JavaScript (Browser/Fetch API)

```javascript
const API_KEY = 'your-api-key';
const API_URL = 'https://your-domain.com/api';

// Validazione singola
async function validateEmail(email) {
    try {
        const response = await fetch(`${API_URL}/validate.php`, {
            method: 'POST',
            headers: {
                'X-API-Key': API_KEY,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email })
        });

        return await response.json();
    } catch (error) {
        return { error: error.message };
    }
}

// Utilizzo
validateEmail('test@example.com')
    .then(result => {
        if (result.success) {
            console.log('Valid email!');
            console.log('Status:', result.status);
        }
    });

// Batch upload (con input file)
async function uploadBatch(fileInput) {
    const formData = new FormData();
    formData.append('file', fileInput.files[0]);

    const response = await fetch(`${API_URL}/batch-validate.php`, {
        method: 'POST',
        headers: {
            'X-API-Key': API_KEY
        },
        body: formData
    });

    return await response.json();
}

// HTML: <input type="file" id="emailFile" />
document.getElementById('emailFile').addEventListener('change', async (e) => {
    const result = await uploadBatch(e.target);
    console.log('Job ID:', result.job_id);
});
```

## Rate Limiting

- **Default limit:** 100 richieste per minuto per API key
- Limitazioni custom disponibili per tier premium

**Rate Limit Headers:**
```http
X-RateLimit-Limit: 100
X-RateLimit-Remaining: 95
X-RateLimit-Reset: 1642345678
```

Quando il limite viene superato:

**Response (429 Too Many Requests):**
```json
{
    "error": "Rate limit exceeded",
    "retry_after": 60
}
```

## Error Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created (batch job) |
| 400 | Bad Request |
| 401 | Unauthorized (invalid API key) |
| 402 | Payment Required (insufficient credits) |
| 429 | Too Many Requests (rate limit) |
| 500 | Internal Server Error |

## Best Practices

1. **Cache Results**: Cache i risultati di validazione per evitare validazioni duplicate
2. **Batch Processing**: Usa batch per grandi volumi invece di chiamate singole
3. **Error Handling**: Implementa retry logic con exponential backoff
4. **Async Processing**: Per batch, controlla lo status periodicamente
5. **Security**: Non esporre mai la tua API key nel frontend

## Support

Per assistenza API:
- Email: api-support@emailverifier.com
- Documentazione: https://docs.emailverifier.com
- Status: https://status.emailverifier.com
