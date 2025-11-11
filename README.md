# 📦 Pickup CoreSuite - Sistema Segnalazione Pacchi

Landing page professionale per la segnalazione di pacchi fuori dai punti di ritiro ufficiali.

## 🎨 Caratteristiche

### Frontend
- **Design Ultra-Moderno**: Gradients animati, glassmorphism, animazioni fluide
- **Responsive**: Ottimizzato per tutti i dispositivi (mobile, tablet, desktop)
- **Accessibilità**: Supporto keyboard navigation, ARIA labels, reduced motion
- **Performance**: CSS ottimizzato, lazy loading, parallax effects
- **UX Avanzata**: Form multi-step, validazione real-time, auto-save

### Backend
- **PHP Nativo**: Nessuna dipendenza, codice pulito e sicuro
- **Validazione Completa**: Sanitizzazione input, prevenzione SQL injection
- **Email Notifications**: Invio automatico email admin + conferma utente
- **Database MySQL**: Schema completo con stored procedures e triggers
- **Logging**: Sistema di log per attività e errori

### Corrieri Supportati
- ✉️ **PuntoPoste**
- 🚚 **BRT**
- 📍 **FermoPoint**
- 🔒 **InPost**
- 📦 **GLS**

## 📁 Struttura File

```
landing page portale pacchi ag servizi/
├── index.html          # Landing page principale
├── style.css           # Stili CSS ultra-avanzati
├── script.js           # JavaScript vanilla
├── submit.php          # Handler PHP per form
├── database.sql        # Schema database MySQL
└── README.md           # Questo file
```

## 🚀 Installazione

### 1. Requisiti
- PHP 7.4+ (consigliato PHP 8.0+)
- MySQL 5.7+ / MariaDB 10.3+
- Apache/Nginx con mod_rewrite
- Supporto email (SMTP o mail() di PHP)

### 2. Setup Database

```bash
# Accedi a MySQL
mysql -u root -p

# Importa lo schema
mysql -u root -p < database.sql
```

Oppure via phpMyAdmin:
1. Crea database `pickup_reports`
2. Importa file `database.sql`

### 3. Configurazione PHP

Modifica `submit.php` (righe 15-22):

```php
// Configurazione database
define('DB_HOST', 'localhost');
define('DB_NAME', 'pickup_reports');
define('DB_USER', 'root');          // Cambia con il tuo user
define('DB_PASS', '');              // Cambia con la tua password

// Email di notifica
define('ADMIN_EMAIL', 'admin@pickup.coresuite.it');     // Email admin
define('FROM_EMAIL', 'noreply@pickup.coresuite.it');    // Email mittente
```

### 4. Permessi File

```bash
# Linux/Mac
chmod 755 .
chmod 644 *.html *.css *.js *.php
chmod 666 error.log activity.log  # Se non esistono, verranno creati

# Crea directory per log (opzionale)
mkdir logs
chmod 777 logs
```

### 5. Deploy

Carica i file sul server via FTP/SFTP nella root del dominio o subdirectory:

```
pickup.coresuite.it/
├── index.html
├── style.css
├── script.js
├── submit.php
└── (altri file...)
```

## 🔧 Configurazione Avanzata

### Email SMTP (Consigliato)

Per email più affidabili, usa PHPMailer o SMTP:

```php
// Installa PHPMailer
composer require phpmailer/phpmailer

// In submit.php sostituisci la funzione mail()
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'your_email@gmail.com';
$mail->Password = 'your_app_password';
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;
```

### Apache .htaccess (Sicurezza)

```apache
# Proteggi file sensibili
<FilesMatch "\.(log|sql|md)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# URL puliti (opzionale)
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/submit$ submit.php [L]
```

### Nginx Configuration

```nginx
location ~ \.(log|sql|md)$ {
    deny all;
}

location /api/submit {
    try_files $uri /submit.php;
}
```

## 📊 Database Schema

### Tabelle Principali

**reports** - Segnalazioni
- `id`, `report_id`, `carrier`, `tracking_code`
- `pickup_point`, `current_location`, `description`
- `full_name`, `email`, `phone`
- `status`, `priority`, `created_at`, `resolved_at`

**report_updates** - Storico aggiornamenti

**report_attachments** - File allegati (future use)

**carriers** - Informazioni corrieri

**statistics** - Statistiche aggregate

**email_queue** - Coda email

### Stored Procedures

```sql
-- Aggiorna stato
CALL update_report_status('RPT-XXX', 'resolved', 'Problema risolto', 'admin');

-- Calcola statistiche
CALL calculate_daily_statistics('2025-11-11');
```

## 🎯 Utilizzo

### Form Multi-Step

1. **Step 1**: Selezione corriere
2. **Step 2**: Dettagli pacco (tracking, posizioni, descrizione)
3. **Step 3**: Dati contatto (nome, email, telefono)

### Validazione

- **Client-side**: JavaScript real-time validation
- **Server-side**: PHP completa sanitizzazione e validazione

### Notifiche

- Email admin con dettagli segnalazione
- Email conferma all'utente con ID tracking
- Supporto browser notifications (se permesso)

## 🔒 Sicurezza

### Implementato

✅ Input sanitization (htmlspecialchars, trim, stripslashes)
✅ Prepared statements (PDO) contro SQL injection
✅ CSRF protection via HTTP headers
✅ Email validation (filter_var)
✅ Phone validation (regex)
✅ XSS prevention
✅ Error logging (no display in production)
✅ IP address tracking

### Raccomandazioni

- Usa HTTPS (Let's Encrypt gratuito)
- Configura rate limiting
- Implementa reCAPTCHA v3
- Backup database regolari
- Monitora log errori

## 📱 Features JavaScript

### Implementate

- ✨ Multi-step form navigation
- 🔄 Auto-save in localStorage
- 📊 Animated statistics counters
- 🎭 Parallax background effects
- ⚡ Real-time validation
- 🎨 Smooth animations
- ⌨️ Keyboard shortcuts (ESC, Enter)
- 📧 Notification permission request
- 🔍 Form field formatting (phone, tracking)

### Event Listeners

```javascript
// Apri modal
openFormBtn.addEventListener('click', openModal);

// Chiudi con ESC
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeModal();
});

// Auto-save
input.addEventListener('input', () => {
    localStorage.setItem(`form_${input.name}`, input.value);
});
```

## 🎨 CSS Features

### Effetti Avanzati

- **Glassmorphism**: `backdrop-filter: blur(10px)`
- **Gradients Animati**: Orbs con `radial-gradient` e keyframes
- **Smooth Transitions**: CSS transitions e animations
- **Custom Scrollbar**: Styled scrollbar per Chrome/Safari
- **Dark Theme**: Schema colori moderno
- **Responsive Grid**: CSS Grid e Flexbox

### Animazioni

```css
@keyframes fadeInUp { /* ... */ }
@keyframes float { /* ... */ }
@keyframes pulse { /* ... */ }
@keyframes slideUp { /* ... */ }
@keyframes scaleIn { /* ... */ }
```

## 📈 Monitoraggio

### Log Files

```bash
# Activity log
tail -f activity.log

# Error log
tail -f error.log

# PHP error log
tail -f /var/log/php/error.log
```

### Query Statistiche

```sql
-- Report oggi
SELECT COUNT(*) FROM reports WHERE DATE(created_at) = CURDATE();

-- Report per corriere
SELECT carrier, COUNT(*) as total 
FROM reports 
GROUP BY carrier 
ORDER BY total DESC;

-- Tempo medio risoluzione
SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours
FROM reports 
WHERE status = 'resolved';
```

## 🐛 Troubleshooting

### Problema: Form non invia

**Soluzione:**
1. Verifica connessione database in `submit.php`
2. Controlla permessi file (`chmod 644 submit.php`)
3. Verifica log errori PHP
4. Controlla console browser (F12)

### Problema: Email non arrivano

**Soluzione:**
1. Verifica configurazione email in `submit.php`
2. Controlla spam/junk folder
3. Testa con script PHP semplice: `mail('test@test.com', 'Test', 'Test')`
4. Usa SMTP invece di mail()

### Problema: Database connection failed

**Soluzione:**
1. Verifica credenziali in `submit.php`
2. Controlla che MySQL sia attivo: `sudo service mysql status`
3. Verifica permessi utente database
4. Controlla firewall (porta 3306)

## 📄 Licenza

Tutti i diritti riservati © 2025 CoreSuite

## 🤝 Supporto

- 🌐 Website: https://pickup.coresuite.it
- 📧 Email: support@pickup.coresuite.it
- 📞 Telefono: +39 XXX XXXXXXX

## 🔄 Aggiornamenti Futuri

- [ ] Dashboard admin
- [ ] API REST
- [ ] App mobile (React Native)
- [ ] Integrazione API corrieri
- [ ] Notifiche SMS
- [ ] Multi-lingua
- [ ] Export Excel/PDF
- [ ] Grafici analytics

---

**Creato con ❤️ per Pickup CoreSuite**
