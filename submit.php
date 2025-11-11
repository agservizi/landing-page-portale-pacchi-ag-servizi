<?php
/**
 * Pickup CoreSuite - Report Submission Handler
 * Gestisce le segnalazioni pacchi fuori dai punti di ritiro
 */

// ============================================
// CONFIGURATION
// ============================================
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Configurazione database
define('DB_HOST', 'localhost');
define('DB_NAME', 'pickup_reports');
define('DB_USER', 'root');
define('DB_PASS', '');

// Email di notifica
define('ADMIN_EMAIL', 'admin@pickup.coresuite.it');
define('FROM_EMAIL', 'noreply@pickup.coresuite.it');

// ============================================
// ERROR HANDLING
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Sanitize input data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone number
 */
function validatePhone($phone) {
    $pattern = '/^\+?[0-9]{10,15}$/';
    return preg_match($pattern, str_replace(' ', '', $phone));
}

/**
 * Generate unique tracking ID
 */
function generateTrackingId() {
    return 'RPT-' . strtoupper(substr(uniqid(), -8));
}

/**
 * Send JSON response
 */
function sendResponse($success, $message, $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

/**
 * Log activity
 */
function logActivity($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents(__DIR__ . '/activity.log', $logMessage, FILE_APPEND);
}

// ============================================
// DATABASE CONNECTION
// ============================================
function getDbConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        logActivity("Database connection failed: " . $e->getMessage(), 'ERROR');
        sendResponse(false, 'Errore di connessione al database');
    }
}

// ============================================
// EMAIL FUNCTIONS
// ============================================

/**
 * Send notification email
 */
function sendNotificationEmail($reportData) {
    $to = ADMIN_EMAIL;
    $subject = "Nuova Segnalazione Pacco - {$reportData['report_id']}";
    
    $message = buildEmailTemplate($reportData);
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . FROM_EMAIL,
        'Reply-To: ' . $reportData['email'],
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

/**
 * Send confirmation email to user
 */
function sendConfirmationEmail($reportData) {
    $to = $reportData['email'];
    $subject = "Conferma Ricezione Segnalazione - {$reportData['report_id']}";
    
    $message = buildConfirmationTemplate($reportData);
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . FROM_EMAIL,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

/**
 * Build admin notification email template
 */
function buildEmailTemplate($data) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #555; }
            .value { color: #333; }
            .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Nuova Segnalazione Pacco</h1>
            </div>
            <div class='content'>
                <div class='field'>
                    <span class='label'>ID Segnalazione:</span>
                    <span class='value'>{$data['report_id']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Corriere:</span>
                    <span class='value'>" . strtoupper($data['carrier']) . "</span>
                </div>
                <div class='field'>
                    <span class='label'>Codice Tracciamento:</span>
                    <span class='value'>{$data['tracking_code']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Punto di Ritiro Previsto:</span>
                    <span class='value'>{$data['pickup_point']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Posizione Attuale:</span>
                    <span class='value'>{$data['current_location']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Nome Completo:</span>
                    <span class='value'>{$data['full_name']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Email:</span>
                    <span class='value'>{$data['email']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Telefono:</span>
                    <span class='value'>{$data['phone']}</span>
                </div>
                <div class='field'>
                    <span class='label'>Descrizione:</span>
                    <span class='value'>{$data['description']}</span>
                </div>
            </div>
            <div class='footer'>
                <p>Pickup CoreSuite - pickup.coresuite.it</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Build user confirmation email template
 */
function buildConfirmationTemplate($data) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .success-box { background: #10b981; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
            .info-box { background: white; padding: 15px; border-left: 4px solid #667eea; margin-bottom: 15px; }
            .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Conferma Ricezione Segnalazione</h1>
            </div>
            <div class='content'>
                <div class='success-box'>
                    <h2>✓ Segnalazione Ricevuta!</h2>
                </div>
                <p>Gentile {$data['full_name']},</p>
                <p>Abbiamo ricevuto la tua segnalazione e la prenderemo in carico al più presto.</p>
                
                <div class='info-box'>
                    <strong>ID Segnalazione:</strong> {$data['report_id']}<br>
                    <strong>Corriere:</strong> " . strtoupper($data['carrier']) . "<br>
                    <strong>Codice Tracciamento:</strong> {$data['tracking_code']}
                </div>
                
                <p>Riceverai aggiornamenti via email all'indirizzo: <strong>{$data['email']}</strong></p>
                <p>Tempo di risposta medio: <strong>24 ore</strong></p>
                
                <p>Grazie per aver utilizzato Pickup CoreSuite.</p>
            </div>
            <div class='footer'>
                <p>Pickup CoreSuite - pickup.coresuite.it</p>
                <p>Per assistenza: support@pickup.coresuite.it</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

// ============================================
// MAIN PROCESSING
// ============================================

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Metodo non consentito');
}

try {
    // Raccolta e sanitizzazione dati
    $carrier = sanitize($_POST['carrier'] ?? '');
    $trackingCode = sanitize($_POST['tracking_code'] ?? '');
    $pickupPoint = sanitize($_POST['pickup_point'] ?? '');
    $currentLocation = sanitize($_POST['current_location'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    
    // Validazione dati
    $errors = [];
    
    if (empty($carrier)) {
        $errors[] = 'Corriere non selezionato';
    }
    
    if (empty($trackingCode)) {
        $errors[] = 'Codice tracciamento mancante';
    }
    
    if (empty($pickupPoint)) {
        $errors[] = 'Punto di ritiro mancante';
    }
    
    if (empty($currentLocation)) {
        $errors[] = 'Posizione attuale mancante';
    }
    
    if (empty($fullName)) {
        $errors[] = 'Nome completo mancante';
    }
    
    if (empty($email) || !validateEmail($email)) {
        $errors[] = 'Email non valida';
    }
    
    if (empty($phone) || !validatePhone($phone)) {
        $errors[] = 'Numero di telefono non valido';
    }
    
    if (!empty($errors)) {
        sendResponse(false, implode(', ', $errors));
    }
    
    // Genera ID segnalazione
    $reportId = generateTrackingId();
    
    // Prepara dati per database
    $reportData = [
        'report_id' => $reportId,
        'carrier' => $carrier,
        'tracking_code' => $trackingCode,
        'pickup_point' => $pickupPoint,
        'current_location' => $currentLocation,
        'description' => $description,
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'status' => 'pending',
        'created_at' => date('Y-m-d H:i:s'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    // Connessione database
    $db = getDbConnection();
    
    // Inserimento dati
    $sql = "INSERT INTO reports (
        report_id, carrier, tracking_code, pickup_point, current_location,
        description, full_name, email, phone, status, created_at, ip_address
    ) VALUES (
        :report_id, :carrier, :tracking_code, :pickup_point, :current_location,
        :description, :full_name, :email, :phone, :status, :created_at, :ip_address
    )";
    
    $stmt = $db->prepare($sql);
    $success = $stmt->execute($reportData);
    
    if ($success) {
        // Invio email
        sendNotificationEmail($reportData);
        sendConfirmationEmail($reportData);
        
        // Log attività
        logActivity("New report created: {$reportId} - Carrier: {$carrier} - Tracking: {$trackingCode}");
        
        // Risposta successo
        sendResponse(true, 'Segnalazione inviata con successo', [
            'report_id' => $reportId
        ]);
    } else {
        logActivity("Failed to insert report into database", 'ERROR');
        sendResponse(false, 'Errore durante il salvataggio della segnalazione');
    }
    
} catch (PDOException $e) {
    logActivity("Database error: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Errore del database');
} catch (Exception $e) {
    logActivity("General error: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Si è verificato un errore imprevisto');
}
