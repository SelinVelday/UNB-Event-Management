-- =========================================================================
-- UNB EVENT - DATABASE OBJECTS (FUNCTIONS, VIEWS, PROCEDURES, TRIGGERS)
-- =========================================================================

DROP VIEW IF EXISTS v_active_events;
DROP VIEW IF EXISTS v_laporan_pendapatan;
DROP VIEW IF EXISTS v_pembayaran_pending;
DROP VIEW IF EXISTS v_presensi_event;
DROP VIEW IF EXISTS v_sertifikat_peserta;

DROP FUNCTION IF EXISTS fn_total_peserta;
DROP FUNCTION IF EXISTS fn_sisa_kuota;
DROP FUNCTION IF EXISTS fn_total_pendapatan_event;
DROP FUNCTION IF EXISTS fn_cek_status_pembayaran;
DROP FUNCTION IF EXISTS fn_is_hadir;

DROP PROCEDURE IF EXISTS sp_register_member;
DROP PROCEDURE IF EXISTS sp_hapus_role_user;
DROP PROCEDURE IF EXISTS sp_transfer_event_owner;
DROP PROCEDURE IF EXISTS sp_update_event;
DROP PROCEDURE IF EXISTS sp_verifikasi_pembayaran;
DROP PROCEDURE IF EXISTS sp_promote_waitlist;
DROP PROCEDURE IF EXISTS sp_scan_presensi;

DROP TRIGGER IF EXISTS trg_auto_registration_code;
DROP TRIGGER IF EXISTS trg_handle_kuota_or_waitlist;
DROP TRIGGER IF EXISTS trg_prevent_duplicate_registration;
DROP TRIGGER IF EXISTS trg_auto_paid_at;
DROP TRIGGER IF EXISTS trg_promote_waitlist_on_cancel;
DROP TRIGGER IF EXISTS trg_check_verification_before_attendance;

DELIMITER $$

-- -------------------------------------------------------------------------
-- 1. STORED FUNCTIONS
-- -------------------------------------------------------------------------

CREATE FUNCTION fn_total_peserta(p_event_id BIGINT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total INT DEFAULT 0;
    SELECT COUNT(*) INTO v_total
    FROM registrations
    WHERE event_id = p_event_id
      AND deleted_at IS NULL
      AND payment_status IN ('pending', 'verified');
    RETURN v_total;
END$$

CREATE FUNCTION fn_sisa_kuota(p_event_id BIGINT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_max INT DEFAULT 0;
    DECLARE v_used INT DEFAULT 0;
    SELECT max_participants INTO v_max FROM events WHERE id = p_event_id;
    SET v_used = fn_total_peserta(p_event_id);
    RETURN GREATEST(0, COALESCE(v_max, 0) - v_used);
END$$

CREATE FUNCTION fn_total_pendapatan_event(p_event_id BIGINT)
RETURNS DECIMAL(14,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(14,2) DEFAULT 0.00;
    SELECT COALESCE(COUNT(r.id) * e.price, 0.00) INTO v_total
    FROM events e
    LEFT JOIN registrations r
        ON r.event_id = e.id
       AND r.payment_status = 'verified'
       AND r.deleted_at IS NULL
    WHERE e.id = p_event_id
    GROUP BY e.id, e.price;
    RETURN COALESCE(v_total, 0.00);
END$$

CREATE FUNCTION fn_cek_status_pembayaran(p_registration_id BIGINT)
RETURNS VARCHAR(20)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_status VARCHAR(20);
    SELECT payment_status INTO v_status
    FROM registrations
    WHERE id = p_registration_id;
    RETURN COALESCE(v_status, 'unknown');
END$$

CREATE FUNCTION fn_is_hadir(p_registration_id BIGINT)
RETURNS TINYINT(1)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_cnt INT DEFAULT 0;
    SELECT COUNT(*) INTO v_cnt
    FROM attendances
    WHERE registration_id = p_registration_id;
    RETURN IF(v_cnt > 0, 1, 0);
END$$

-- -------------------------------------------------------------------------
-- 2. VIEWS
-- -------------------------------------------------------------------------

CREATE VIEW v_active_events AS
SELECT
    e.id,
    e.title,
    e.description,
    e.event_date,
    e.location,
    e.unit_id,
    u.code AS unit_code,
    u.name AS unit_name,
    e.organizer_unit,
    e.speaker,
    e.poster,
    e.price,
    e.max_participants,
    e.status,
    e.created_by,
    fn_sisa_kuota(e.id) AS remaining_quota,
    (SELECT COUNT(*) FROM registrations r
     WHERE r.event_id = e.id AND r.payment_status = 'waitlist' AND r.deleted_at IS NULL) AS waitlist_count
FROM events e
LEFT JOIN units u ON u.id = e.unit_id
WHERE e.deleted_at IS NULL
  AND e.status = 'open'$$

CREATE VIEW v_laporan_pendapatan AS
SELECT
    e.id AS event_id,
    e.title AS event_title,
    e.unit_id,
    u.code AS unit_code,
    u.name AS unit_name,
    e.price,
    COUNT(r.id) AS total_verified,
    COALESCE(COUNT(r.id) * e.price, 0.00) AS total_revenue,
    GROUP_CONCAT(DISTINCT ver.name SEPARATOR ', ') AS verifiers
FROM events e
LEFT JOIN units u ON u.id = e.unit_id
LEFT JOIN registrations r
    ON r.event_id = e.id
   AND r.payment_status = 'verified'
   AND r.deleted_at IS NULL
LEFT JOIN users ver ON ver.id = r.verified_by
WHERE e.deleted_at IS NULL
GROUP BY e.id, e.title, e.unit_id, u.code, u.name, e.price$$

CREATE VIEW v_pembayaran_pending AS
SELECT
    r.id AS registration_id,
    r.registration_code,
    r.payment_proof,
    r.payment_status,
    r.created_at AS registered_at,
    usr.id AS user_id,
    usr.name AS participant_name,
    usr.nim_nip,
    usr.email,
    e.id AS event_id,
    e.title AS event_title,
    e.price,
    e.unit_id,
    u.code AS unit_code,
    u.name AS unit_name
FROM registrations r
JOIN users usr ON usr.id = r.user_id
JOIN events e ON e.id = r.event_id
LEFT JOIN units u ON u.id = e.unit_id
WHERE r.deleted_at IS NULL
  AND r.payment_status = 'pending'
  AND e.price > 0$$

CREATE VIEW v_presensi_event AS
SELECT
    a.id AS attendance_id,
    r.event_id,
    e.title AS event_title,
    r.id AS registration_id,
    r.registration_code,
    usr.name AS participant_name,
    usr.nim_nip,
    es.id AS session_id,
    es.session_title,
    a.checked_in_at,
    a.checked_out_at,
    sc.name AS scanned_by_name
FROM attendances a
JOIN registrations r ON r.id = a.registration_id
JOIN events e ON e.id = r.event_id
JOIN users usr ON usr.id = r.user_id
LEFT JOIN event_sessions es ON es.id = a.event_session_id
JOIN users sc ON sc.id = a.scanned_by$$

CREATE VIEW v_sertifikat_peserta AS
SELECT
    c.id AS certificate_id,
    c.certificate_number,
    c.file_path,
    c.created_at AS issued_at,
    r.id AS registration_id,
    r.registration_code,
    usr.name AS participant_name,
    usr.nim_nip,
    e.id AS event_id,
    e.title AS event_title,
    e.event_date,
    e.organizer_unit,
    up.name AS issued_by_name
FROM certificates c
JOIN registrations r ON r.id = c.registration_id
JOIN users usr ON usr.id = r.user_id
JOIN events e ON e.id = r.event_id
JOIN users up ON up.id = c.uploaded_by$$

-- -------------------------------------------------------------------------
-- 3. STORED PROCEDURES
-- -------------------------------------------------------------------------

CREATE PROCEDURE sp_register_member(
    IN p_name VARCHAR(255),
    IN p_email VARCHAR(255),
    IN p_password VARCHAR(255),
    IN p_nim_nip VARCHAR(50),
    IN p_phone VARCHAR(30),
    IN p_unit_id BIGINT
)
BEGIN
    INSERT INTO users (role_id, unit_id, name, email, password, nim_nip, phone, is_active, created_at, updated_at)
    VALUES (4, p_unit_id, p_name, p_email, p_password, p_nim_nip, p_phone, 1, NOW(), NOW());
END$$

CREATE PROCEDURE sp_hapus_role_user(
    IN p_user_id BIGINT,
    IN p_admin_id BIGINT
)
BEGIN
    DECLARE v_old_role BIGINT;
    DECLARE v_old_active TINYINT(1);

    SELECT role_id, is_active INTO v_old_role, v_old_active
    FROM users WHERE id = p_user_id;

    UPDATE users
    SET role_id = NULL, is_active = 0, updated_at = NOW()
    WHERE id = p_user_id;

    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, created_at)
    VALUES (
        p_admin_id,
        'REVOKE_ROLE',
        'users',
        p_user_id,
        JSON_OBJECT('role_id', v_old_role, 'is_active', v_old_active),
        JSON_OBJECT('role_id', NULL, 'is_active', 0),
        NOW()
    );
END$$

CREATE PROCEDURE sp_transfer_event_owner(
    IN p_event_id BIGINT,
    IN p_new_panitia_id BIGINT,
    IN p_admin_id BIGINT
)
BEGIN
    DECLARE v_target_valid INT DEFAULT 0;
    DECLARE v_old_owner BIGINT;

    SELECT COUNT(*) INTO v_target_valid
    FROM users
    WHERE id = p_new_panitia_id
      AND role_id = 3
      AND is_active = 1
      AND deleted_at IS NULL;

    IF v_target_valid = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Target harus merupakan Panitia Event (Role 3) yang aktif.';
    END IF;

    SELECT created_by INTO v_old_owner FROM events WHERE id = p_event_id;

    UPDATE events
    SET created_by = p_new_panitia_id, updated_at = NOW()
    WHERE id = p_event_id;

    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, created_at)
    VALUES (
        p_admin_id,
        'TRANSFER_EVENT_OWNER',
        'events',
        p_event_id,
        JSON_OBJECT('created_by', v_old_owner),
        JSON_OBJECT('created_by', p_new_panitia_id),
        NOW()
    );
END$$

CREATE PROCEDURE sp_update_event(
    IN p_event_id BIGINT,
    IN p_panitia_id BIGINT,
    IN p_title VARCHAR(255),
    IN p_description TEXT,
    IN p_event_date DATETIME,
    IN p_location VARCHAR(255),
    IN p_speaker VARCHAR(255),
    IN p_price DECIMAL(12,2),
    IN p_max_participants INT,
    IN p_status VARCHAR(20)
)
BEGIN
    DECLARE v_owner BIGINT;
    SELECT created_by INTO v_owner FROM events WHERE id = p_event_id AND deleted_at IS NULL;

    IF v_owner IS NULL OR v_owner <> p_panitia_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akses ditolak: Anda bukan pemilik sah event ini.';
    END IF;

    UPDATE events
    SET title = p_title,
        description = p_description,
        event_date = p_event_date,
        location = p_location,
        speaker = p_speaker,
        price = p_price,
        max_participants = p_max_participants,
        status = p_status,
        updated_at = NOW()
    WHERE id = p_event_id;
END$$

CREATE PROCEDURE sp_promote_waitlist(IN p_event_id BIGINT)
BEGIN
    DECLARE v_waitlist_id BIGINT DEFAULT NULL;
    DECLARE v_price DECIMAL(12,2) DEFAULT 0.00;

    IF fn_sisa_kuota(p_event_id) > 0 THEN
        SELECT id INTO v_waitlist_id
        FROM registrations
        WHERE event_id = p_event_id
          AND payment_status = 'waitlist'
          AND deleted_at IS NULL
        ORDER BY created_at ASC
        LIMIT 1;

        IF v_waitlist_id IS NOT NULL THEN
            SELECT price INTO v_price FROM events WHERE id = p_event_id;
            UPDATE registrations
            SET payment_status = IF(v_price = 0, 'verified', 'pending'),
                updated_at = NOW()
            WHERE id = v_waitlist_id;
        END IF;
    END IF;
END$$

CREATE PROCEDURE sp_verifikasi_pembayaran(
    IN p_reg_id BIGINT,
    IN p_status VARCHAR(20),
    IN p_reason VARCHAR(255),
    IN p_finance_id BIGINT
)
BEGIN
    DECLARE v_old_status VARCHAR(20);
    DECLARE v_event_id BIGINT;

    IF p_status NOT IN ('verified', 'rejected') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status verifikasi harus verified atau rejected.';
    END IF;

    IF p_status = 'rejected' AND (p_reason IS NULL OR TRIM(p_reason) = '') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Alasan penolakan wajib diisi.';
    END IF;

    SELECT payment_status, event_id INTO v_old_status, v_event_id
    FROM registrations WHERE id = p_reg_id;

    UPDATE registrations
    SET payment_status = p_status,
        verified_by = p_finance_id,
        rejection_reason = IF(p_status = 'rejected', p_reason, NULL),
        updated_at = NOW()
    WHERE id = p_reg_id;

    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, created_at)
    VALUES (
        p_finance_id,
        CONCAT('PAYMENT_', UPPER(p_status)),
        'registrations',
        p_reg_id,
        JSON_OBJECT('payment_status', v_old_status),
        JSON_OBJECT('payment_status', p_status, 'rejection_reason', p_reason),
        NOW()
    );

    IF p_status = 'rejected' THEN
        CALL sp_promote_waitlist(v_event_id);
    END IF;
END$$

CREATE PROCEDURE sp_scan_presensi(
    IN p_registration_code VARCHAR(50),
    IN p_session_id BIGINT,
    IN p_scan_type VARCHAR(20),
    IN p_scanned_by BIGINT,
    OUT p_message VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_reg_id BIGINT;
    DECLARE v_event_id BIGINT;
    DECLARE v_owner_id BIGINT;
    DECLARE v_pay_status VARCHAR(20);
    DECLARE v_att_id BIGINT;

    SELECT r.id, r.event_id, e.created_by, r.payment_status
    INTO v_reg_id, v_event_id, v_owner_id, v_pay_status
    FROM registrations r
    JOIN events e ON e.id = r.event_id
    WHERE r.registration_code = p_registration_code
      AND r.deleted_at IS NULL
    LIMIT 1;

    IF v_reg_id IS NULL THEN
        SET p_message = 'ERROR: Kode registrasi tidak ditemukan.';
        LEAVE proc_label;
    END IF;

    IF v_owner_id <> p_scanned_by THEN
        SET p_message = 'ERROR: Akses ditolak. Event ini bukan milik unit Anda.';
        LEAVE proc_label;
    END IF;

    IF v_pay_status <> 'verified' THEN
        SET p_message = CONCAT('ERROR: Status pembayaran peserta masih ', v_pay_status, '.');
        LEAVE proc_label;
    END IF;

    SELECT id INTO v_att_id
    FROM attendances
    WHERE registration_id = v_reg_id
      AND (event_session_id = p_session_id OR (event_session_id IS NULL AND p_session_id IS NULL))
    LIMIT 1;

    IF p_scan_type = 'checkin' THEN
        IF v_att_id IS NOT NULL THEN
            SET p_message = 'INFO: Peserta sudah melakukan Check-In pada sesi ini.';
        ELSE
            INSERT INTO attendances (registration_id, event_session_id, scanned_by, checked_in_at)
            VALUES (v_reg_id, p_session_id, p_scanned_by, NOW());
            SET p_message = 'SUCCESS: Check-In berhasil dicatat.';
        END IF;
    ELSEIF p_scan_type = 'checkout' THEN
        IF v_att_id IS NULL THEN
            SET p_message = 'ERROR: Peserta belum melakukan Check-In.';
        ELSE
            UPDATE attendances SET checked_out_at = NOW() WHERE id = v_att_id;
            SET p_message = 'SUCCESS: Check-Out berhasil dicatat.';
        END IF;
    ELSE
        SET p_message = 'ERROR: Mode scan tidak valid.';
    END IF;
END$$

-- -------------------------------------------------------------------------
-- 4. TRIGGERS
-- -------------------------------------------------------------------------

CREATE TRIGGER trg_prevent_duplicate_registration
BEFORE INSERT ON registrations
FOR EACH ROW
BEGIN
    DECLARE v_exists INT DEFAULT 0;
    SELECT COUNT(*) INTO v_exists
    FROM registrations
    WHERE user_id = NEW.user_id
      AND event_id = NEW.event_id
      AND deleted_at IS NULL
      AND payment_status <> 'rejected';

    IF v_exists > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anda sudah terdaftar aktif pada event ini.';
    END IF;
END$$

CREATE TRIGGER trg_auto_registration_code
BEFORE INSERT ON registrations
FOR EACH ROW
BEGIN
    IF NEW.registration_code IS NULL OR TRIM(NEW.registration_code) = '' THEN
        SET NEW.registration_code = CONCAT(
            'UNB-EVT-', NEW.event_id, '-', UNIX_TIMESTAMP(), '-', LPAD(FLOOR(RAND() * 9999), 4, '0')
        );
    END IF;
END$$

CREATE TRIGGER trg_handle_kuota_or_waitlist
BEFORE INSERT ON registrations
FOR EACH ROW
BEGIN
    DECLARE v_price DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_sisa INT DEFAULT 0;

    SELECT price INTO v_price FROM events WHERE id = NEW.event_id;
    SET v_sisa = fn_sisa_kuota(NEW.event_id);

    IF v_sisa <= 0 THEN
        SET NEW.payment_status = 'waitlist';
    ELSEIF v_price = 0 THEN
        SET NEW.payment_status = 'verified';
        SET NEW.paid_at = NOW();
    ELSE
        SET NEW.payment_status = 'pending';
    END IF;
END$$

CREATE TRIGGER trg_auto_paid_at
BEFORE UPDATE ON registrations
FOR EACH ROW
BEGIN
    IF NEW.payment_status = 'verified' AND OLD.payment_status <> 'verified' THEN
        SET NEW.paid_at = NOW();
        SET NEW.rejection_reason = NULL;
    END IF;
END$$

-- Catatan MySQL 8.0: Trigger AFTER UPDATE pada tabel `registrations` tidak diizinkan melakukan
-- UPDATE langsung ke tabel `registrations` yang sama (Error 1442). Oleh karena itu, trigger ini
-- mencatat event pembatalan ke audit_logs, sementara promosi waitlist dieksekusi otomatis via
-- CALL sp_promote_waitlist(event_id) dari sp_verifikasi_pembayaran dan MemberController::cancel.
CREATE TRIGGER trg_promote_waitlist_on_cancel
AFTER UPDATE ON registrations
FOR EACH ROW
BEGIN
    IF (NEW.deleted_at IS NOT NULL AND OLD.deleted_at IS NULL)
       OR (NEW.payment_status = 'rejected' AND OLD.payment_status <> 'rejected') THEN
        INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, created_at)
        VALUES (
            NEW.user_id,
            'REGISTRATION_CANCELLED_OR_REJECTED',
            'registrations',
            NEW.id,
            JSON_OBJECT('payment_status', OLD.payment_status),
            JSON_OBJECT('payment_status', NEW.payment_status, 'deleted_at', NEW.deleted_at),
            NOW()
        );
    END IF;
END$$

CREATE TRIGGER trg_check_verification_before_attendance
BEFORE INSERT ON attendances
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_event_date DATE;

    SELECT r.payment_status, DATE(e.event_date)
    INTO v_status, v_event_date
    FROM registrations r
    JOIN events e ON e.id = r.event_id
    WHERE r.id = NEW.registration_id;

    IF v_status <> 'verified' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Presensi ditolak: Pembayaran belum terverifikasi.';
    END IF;

    IF CURDATE() < v_event_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Presensi ditolak: Event belum dimulai.';
    END IF;
END$$

DELIMITER ;