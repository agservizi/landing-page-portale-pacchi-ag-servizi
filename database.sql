-- ============================================
-- Pickup CoreSuite - Database Schema
-- Sistema di Segnalazione Pacchi
-- ============================================

-- Creazione database
CREATE DATABASE IF NOT EXISTS pickup_reports
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pickup_reports;

-- ============================================
-- Tabella principale: reports
-- ============================================
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(50) UNIQUE NOT NULL,
    carrier ENUM('puntoposte', 'brt', 'fermopoint', 'inpost', 'gls') NOT NULL,
    tracking_code VARCHAR(100) NOT NULL,
    pickup_point TEXT NOT NULL,
    current_location TEXT NOT NULL,
    description TEXT,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    assigned_to VARCHAR(255),
    resolution_notes TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    
    INDEX idx_report_id (report_id),
    INDEX idx_carrier (carrier),
    INDEX idx_status (status),
    INDEX idx_email (email),
    INDEX idx_tracking (tracking_code),
    INDEX idx_created (created_at),
    INDEX idx_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabella: report_updates
-- Storico aggiornamenti
-- ============================================
CREATE TABLE IF NOT EXISTS report_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(50) NOT NULL,
    status_from VARCHAR(20),
    status_to VARCHAR(20) NOT NULL,
    note TEXT,
    updated_by VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    INDEX idx_report_id (report_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabella: report_attachments
-- Allegati (foto, documenti)
-- ============================================
CREATE TABLE IF NOT EXISTS report_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(50) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    INDEX idx_report_id (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabella: carriers
-- Informazioni corrieri
-- ============================================
CREATE TABLE IF NOT EXISTS carriers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    website VARCHAR(255),
    support_email VARCHAR(255),
    support_phone VARCHAR(20),
    api_endpoint VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserimento corrieri predefiniti
INSERT INTO carriers (code, name, website, support_email) VALUES
    ('puntoposte', 'PuntoPoste', 'https://www.poste.it', 'assistenza@poste.it'),
    ('brt', 'BRT', 'https://www.brt.it', 'info@brt.it'),
    ('fermopoint', 'FermoPoint', 'https://www.fermopoint.it', 'support@fermopoint.it'),
    ('inpost', 'InPost', 'https://www.inpost.it', 'info@inpost.it'),
    ('gls', 'GLS', 'https://www.gls-italy.com', 'customercare@gls-italy.com')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- ============================================
-- Tabella: users
-- Utenti sistema (admin/operatori)
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255),
    role ENUM('admin', 'operator', 'viewer') DEFAULT 'operator',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabella: statistics
-- Statistiche sistema
-- ============================================
CREATE TABLE IF NOT EXISTS statistics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stat_date DATE NOT NULL,
    carrier VARCHAR(50),
    total_reports INT DEFAULT 0,
    pending_reports INT DEFAULT 0,
    resolved_reports INT DEFAULT 0,
    avg_resolution_time INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_date_carrier (stat_date, carrier),
    INDEX idx_date (stat_date),
    INDEX idx_carrier (carrier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabella: email_queue
-- Coda email
-- ============================================
CREATE TABLE IF NOT EXISTS email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(50),
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    attempts INT DEFAULT 0,
    last_error TEXT,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Views
-- ============================================

-- Vista: report completi con informazioni corriere
CREATE OR REPLACE VIEW v_reports_full AS
SELECT 
    r.*,
    c.name as carrier_name,
    c.website as carrier_website,
    c.support_email as carrier_support_email,
    TIMESTAMPDIFF(HOUR, r.created_at, COALESCE(r.resolved_at, NOW())) as hours_elapsed
FROM reports r
LEFT JOIN carriers c ON r.carrier = c.code;

-- Vista: statistiche giornaliere
CREATE OR REPLACE VIEW v_daily_stats AS
SELECT 
    DATE(created_at) as report_date,
    carrier,
    COUNT(*) as total_reports,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
    AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_resolution_hours
FROM reports
GROUP BY DATE(created_at), carrier;

-- ============================================
-- Stored Procedures
-- ============================================

DELIMITER //

-- Procedura: Aggiorna stato report
CREATE PROCEDURE update_report_status(
    IN p_report_id VARCHAR(50),
    IN p_new_status VARCHAR(20),
    IN p_note TEXT,
    IN p_updated_by VARCHAR(255)
)
BEGIN
    DECLARE v_old_status VARCHAR(20);
    
    -- Get current status
    SELECT status INTO v_old_status 
    FROM reports 
    WHERE report_id = p_report_id;
    
    -- Update report
    UPDATE reports 
    SET 
        status = p_new_status,
        assigned_to = p_updated_by,
        resolved_at = CASE WHEN p_new_status = 'resolved' THEN NOW() ELSE resolved_at END
    WHERE report_id = p_report_id;
    
    -- Insert update log
    INSERT INTO report_updates (report_id, status_from, status_to, note, updated_by)
    VALUES (p_report_id, v_old_status, p_new_status, p_note, p_updated_by);
END //

-- Procedura: Calcola statistiche
CREATE PROCEDURE calculate_daily_statistics(IN p_date DATE)
BEGIN
    INSERT INTO statistics (stat_date, carrier, total_reports, pending_reports, resolved_reports, avg_resolution_time)
    SELECT 
        p_date,
        carrier,
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_time
    FROM reports
    WHERE DATE(created_at) = p_date
    GROUP BY carrier
    ON DUPLICATE KEY UPDATE
        total_reports = VALUES(total_reports),
        pending_reports = VALUES(pending_reports),
        resolved_reports = VALUES(resolved_reports),
        avg_resolution_time = VALUES(avg_resolution_time);
END //

DELIMITER ;

-- ============================================
-- Triggers
-- ============================================

DELIMITER //

-- Trigger: Notifica nuovo report
CREATE TRIGGER after_report_insert
AFTER INSERT ON reports
FOR EACH ROW
BEGIN
    -- Aggiungi email di notifica alla coda
    INSERT INTO email_queue (report_id, recipient, subject, body)
    VALUES (
        NEW.report_id,
        (SELECT support_email FROM carriers WHERE code = NEW.carrier),
        CONCAT('Nuova segnalazione: ', NEW.report_id),
        CONCAT('Codice tracciamento: ', NEW.tracking_code)
    );
END //

DELIMITER ;

-- ============================================
-- Indici Full-Text per ricerca
-- ============================================
ALTER TABLE reports ADD FULLTEXT INDEX ft_search (tracking_code, pickup_point, current_location, description, full_name, email);

-- ============================================
-- Privilegi utente applicazione
-- ============================================
-- CREATE USER 'pickup_app'@'localhost' IDENTIFIED BY 'secure_password_here';
-- GRANT SELECT, INSERT, UPDATE ON pickup_reports.* TO 'pickup_app'@'localhost';
-- FLUSH PRIVILEGES;

-- ============================================
-- Dati di test (opzionale)
-- ============================================
-- INSERT INTO reports (report_id, carrier, tracking_code, pickup_point, current_location, full_name, email, phone)
-- VALUES 
--     ('RPT-TEST001', 'brt', 'BRT123456789', 'Via Roma 1, Milano', 'Via Verdi 45, Milano', 'Mario Rossi', 'mario.rossi@email.com', '+39 333 1234567'),
--     ('RPT-TEST002', 'gls', 'GLS987654321', 'Piazza Duomo 10, Roma', 'Via Garibaldi 23, Roma', 'Laura Bianchi', 'laura.bianchi@email.com', '+39 340 7654321');

-- ============================================
-- Fine Schema
-- ============================================

SELECT 'Database schema created successfully!' as status;
