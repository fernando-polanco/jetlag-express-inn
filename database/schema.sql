CREATE DATABASE IF NOT EXISTS jetlag_express_inn
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE jetlag_express_inn;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('guest', 'admin') NOT NULL DEFAULT 'guest',
  avatar_path VARCHAR(255) NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS room_types (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_types_name (name)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  room_type_id INT UNSIGNED NOT NULL,
  capacity TINYINT UNSIGNED NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  image_path VARCHAR(255) NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_slug (slug),
  UNIQUE KEY uq_rooms_name (name),
  KEY idx_rooms_room_type (room_type_id),
  CONSTRAINT fk_rooms_room_type FOREIGN KEY (room_type_id)
    REFERENCES room_types (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(10) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  adults TINYINT UNSIGNED NOT NULL,
  children TINYINT UNSIGNED NOT NULL DEFAULT 0,
  contact_email VARCHAR(190) NOT NULL,
  status ENUM('confirmed', 'completed', 'cancelled')
    NOT NULL DEFAULT 'confirmed',
  confirmation_sent_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reservations_code (code),
  KEY idx_reservations_room_dates (room_id, check_in, check_out),
  KEY idx_reservations_user (user_id),
  KEY idx_reservations_status (status),
  CONSTRAINT fk_reservations_user FOREIGN KEY (user_id)
    REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_reservations_room FOREIGN KEY (room_id)
    REFERENCES rooms (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS reservation_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reservation_id INT UNSIGNED NOT NULL,
  action ENUM('created', 'status_changed', 'updated') NOT NULL,
  old_status ENUM('confirmed', 'completed', 'cancelled') NULL DEFAULT NULL,
  new_status ENUM('confirmed', 'completed', 'cancelled') NULL DEFAULT NULL,
  details VARCHAR(255) NOT NULL DEFAULT '',
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_reservation (reservation_id, changed_at),
  CONSTRAINT fk_audit_reservation FOREIGN KEY (reservation_id)
    REFERENCES reservations (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempts_email (email, attempted_at),
  KEY idx_login_attempts_ip (ip_address, attempted_at)
) ENGINE = InnoDB;

DROP TRIGGER IF EXISTS trg_users_before_insert;
DROP TRIGGER IF EXISTS trg_users_before_update;
DROP TRIGGER IF EXISTS trg_room_types_before_update;
DROP TRIGGER IF EXISTS trg_rooms_before_insert;
DROP TRIGGER IF EXISTS trg_rooms_before_update;
DROP TRIGGER IF EXISTS trg_reservations_before_insert;
DROP TRIGGER IF EXISTS trg_reservations_before_update;
DROP TRIGGER IF EXISTS trg_reservations_after_insert;
DROP TRIGGER IF EXISTS trg_reservations_after_update;

DROP PROCEDURE IF EXISTS sp_search_rooms;
DROP PROCEDURE IF EXISTS sp_available_rooms;
DROP PROCEDURE IF EXISTS sp_create_reservation;
DROP PROCEDURE IF EXISTS sp_cancel_reservation;
DROP PROCEDURE IF EXISTS sp_set_reservation_status;
DROP PROCEDURE IF EXISTS sp_search_reservations;
DROP PROCEDURE IF EXISTS sp_occupancy_report;
DROP FUNCTION IF EXISTS fn_room_is_available;

DROP VIEW IF EXISTS v_rooms_catalog;
DROP VIEW IF EXISTS v_reservations_detail;
DROP VIEW IF EXISTS v_dashboard_summary;
DROP VIEW IF EXISTS v_room_occupancy_today;

CREATE VIEW v_rooms_catalog AS
SELECT
  r.id,
  r.slug,
  r.name,
  r.room_type_id,
  t.name AS room_type_name,
  t.is_active AS room_type_active,
  r.capacity,
  r.description,
  r.image_path,
  r.is_active,
  r.created_at,
  r.updated_at
FROM rooms r
INNER JOIN room_types t ON t.id = r.room_type_id;

CREATE VIEW v_reservations_detail AS
SELECT
  res.id,
  res.code,
  res.user_id,
  u.name AS guest_name,
  u.email AS guest_email,
  res.room_id,
  rm.slug AS room_slug,
  rm.name AS room_name,
  t.name AS room_type_name,
  res.check_in,
  res.check_out,
  DATEDIFF(res.check_out, res.check_in) AS nights,
  res.adults,
  res.children,
  res.adults + res.children AS total_guests,
  res.contact_email,
  res.status,
  res.confirmation_sent_at,
  res.created_at
FROM reservations res
INNER JOIN users u ON u.id = res.user_id
INNER JOIN rooms rm ON rm.id = res.room_id
INNER JOIN room_types t ON t.id = rm.room_type_id;

CREATE VIEW v_dashboard_summary AS
SELECT
  (SELECT COUNT(*) FROM rooms WHERE is_active = 1) AS active_rooms,
  (SELECT COUNT(*) FROM room_types WHERE is_active = 1) AS active_room_types,
  (SELECT COUNT(*) FROM users WHERE role = 'guest') AS registered_guests,
  (SELECT COUNT(*) FROM reservations WHERE status = 'confirmed')
    AS confirmed_reservations,
  (SELECT COUNT(*) FROM reservations WHERE status = 'cancelled')
    AS cancelled_reservations,
  (SELECT COUNT(*) FROM reservations
    WHERE status = 'confirmed' AND check_in = CURDATE()) AS arrivals_today,
  (SELECT COUNT(*) FROM reservations
    WHERE status = 'confirmed' AND check_out = CURDATE()) AS departures_today,
  (SELECT COUNT(*) FROM reservations
    WHERE status = 'confirmed'
      AND check_in <= CURDATE()
      AND check_out > CURDATE()) AS occupied_rooms;

CREATE VIEW v_room_occupancy_today AS
SELECT
  r.id AS room_id,
  r.name AS room_name,
  t.name AS room_type_name,
  r.capacity,
  r.is_active,
  CASE
    WHEN r.is_active = 0 THEN 'inactive'
    WHEN EXISTS (
      SELECT 1 FROM reservations x
      WHERE x.room_id = r.id
        AND x.status = 'confirmed'
        AND x.check_in <= CURDATE()
        AND x.check_out > CURDATE()
    ) THEN 'occupied'
    ELSE 'free'
  END AS occupancy
FROM rooms r
INNER JOIN room_types t ON t.id = r.room_type_id;

DELIMITER $$

CREATE FUNCTION fn_room_is_available(
  p_room_id INT UNSIGNED,
  p_check_in DATE,
  p_check_out DATE,
  p_exclude_id INT UNSIGNED
) RETURNS TINYINT(1)
READS SQL DATA
BEGIN
  RETURN NOT EXISTS (
    SELECT 1
    FROM reservations
    WHERE room_id = p_room_id
      AND status <> 'cancelled'
      AND check_in < p_check_out
      AND check_out > p_check_in
      AND (p_exclude_id IS NULL OR id <> p_exclude_id)
  );
END$$

CREATE PROCEDURE sp_search_rooms(
  IN p_term VARCHAR(100),
  IN p_type_id INT UNSIGNED,
  IN p_status VARCHAR(10)
)
BEGIN
  SELECT *
  FROM v_rooms_catalog
  WHERE (
      p_term IS NULL
      OR p_term = ''
      OR name LIKE CONCAT('%', p_term, '%')
      OR description LIKE CONCAT('%', p_term, '%')
      OR room_type_name LIKE CONCAT('%', p_term, '%')
    )
    AND (p_type_id IS NULL OR p_type_id = 0 OR room_type_id = p_type_id)
    AND (
      p_status IS NULL
      OR p_status = ''
      OR (p_status = 'active' AND is_active = 1)
      OR (p_status = 'inactive' AND is_active = 0)
    )
  ORDER BY name;
END$$

CREATE PROCEDURE sp_available_rooms(
  IN p_check_in DATE,
  IN p_check_out DATE,
  IN p_guests TINYINT UNSIGNED
)
BEGIN
  SELECT c.*
  FROM v_rooms_catalog c
  WHERE c.is_active = 1
    AND c.room_type_active = 1
    AND c.capacity >= p_guests
    AND fn_room_is_available(c.id, p_check_in, p_check_out, NULL) = 1
  ORDER BY c.name;
END$$

CREATE PROCEDURE sp_create_reservation(
  IN p_user_id INT UNSIGNED,
  IN p_room_id INT UNSIGNED,
  IN p_check_in DATE,
  IN p_check_out DATE,
  IN p_adults TINYINT UNSIGNED,
  IN p_children TINYINT UNSIGNED,
  IN p_contact_email VARCHAR(190),
  OUT p_code VARCHAR(10)
)
BEGIN
  DECLARE v_locked_room INT UNSIGNED DEFAULT NULL;
  DECLARE v_user_found INT UNSIGNED DEFAULT NULL;
  DECLARE v_chars VARCHAR(32) DEFAULT 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  DECLARE v_suffix VARCHAR(6) DEFAULT '';
  DECLARE v_code VARCHAR(10) DEFAULT '';
  DECLARE v_i TINYINT DEFAULT 0;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT id INTO v_user_found
  FROM users
  WHERE id = p_user_id AND is_active = 1;

  IF v_user_found IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El usuario no existe o está inactivo.';
  END IF;

  SELECT id INTO v_locked_room
  FROM rooms
  WHERE id = p_room_id
  FOR UPDATE;

  IF v_locked_room IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La habitación seleccionada no existe.';
  END IF;

  code_loop: LOOP
    SET v_suffix = '';
    SET v_i = 0;
    WHILE v_i < 6 DO
      SET v_suffix = CONCAT(
        v_suffix, SUBSTRING(v_chars, FLOOR(1 + RAND() * 32), 1));
      SET v_i = v_i + 1;
    END WHILE;
    SET v_code = CONCAT('JEX-', v_suffix);
    IF NOT EXISTS (SELECT 1 FROM reservations WHERE code = v_code) THEN
      LEAVE code_loop;
    END IF;
  END LOOP;

  INSERT INTO reservations (
    code, user_id, room_id, check_in, check_out,
    adults, children, contact_email, status
  ) VALUES (
    v_code, p_user_id, p_room_id, p_check_in, p_check_out,
    p_adults, p_children, p_contact_email, 'confirmed'
  );

  COMMIT;
  SET p_code = v_code;
END$$

CREATE PROCEDURE sp_set_reservation_status(
  IN p_code VARCHAR(10),
  IN p_status VARCHAR(10)
)
BEGIN
  DECLARE v_id INT UNSIGNED DEFAULT NULL;

  IF p_status NOT IN ('confirmed', 'completed', 'cancelled') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El estado indicado no es válido.';
  END IF;

  SELECT id INTO v_id FROM reservations WHERE code = p_code;

  IF v_id IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La reserva indicada no existe.';
  END IF;

  UPDATE reservations SET status = p_status WHERE id = v_id;
END$$

CREATE PROCEDURE sp_cancel_reservation(
  IN p_code VARCHAR(10),
  IN p_user_id INT UNSIGNED
)
BEGIN
  DECLARE v_id INT UNSIGNED DEFAULT NULL;

  SELECT id INTO v_id
  FROM reservations
  WHERE code = p_code
    AND (p_user_id IS NULL OR user_id = p_user_id);

  IF v_id IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La reserva indicada no existe.';
  END IF;

  UPDATE reservations SET status = 'cancelled' WHERE id = v_id;
END$$

CREATE PROCEDURE sp_search_reservations(
  IN p_term VARCHAR(100),
  IN p_status VARCHAR(10),
  IN p_from DATE,
  IN p_to DATE
)
BEGIN
  SELECT *
  FROM v_reservations_detail
  WHERE (
      p_term IS NULL
      OR p_term = ''
      OR code LIKE CONCAT('%', p_term, '%')
      OR guest_name LIKE CONCAT('%', p_term, '%')
      OR guest_email LIKE CONCAT('%', p_term, '%')
      OR contact_email LIKE CONCAT('%', p_term, '%')
      OR room_name LIKE CONCAT('%', p_term, '%')
    )
    AND (p_status IS NULL OR p_status = '' OR status = p_status)
    AND (p_from IS NULL OR check_in >= p_from)
    AND (p_to IS NULL OR check_in <= p_to)
  ORDER BY check_in DESC, id DESC;
END$$

CREATE PROCEDURE sp_occupancy_report(IN p_from DATE, IN p_to DATE)
BEGIN
  SELECT
    t.name AS room_type_name,
    COUNT(res.id) AS reservation_count,
    COALESCE(SUM(DATEDIFF(res.check_out, res.check_in)), 0) AS total_nights,
    COALESCE(SUM(res.adults + res.children), 0) AS total_guests
  FROM room_types t
  LEFT JOIN rooms rm ON rm.room_type_id = t.id
  LEFT JOIN reservations res
    ON res.room_id = rm.id
    AND res.status <> 'cancelled'
    AND res.check_in BETWEEN p_from AND p_to
  GROUP BY t.id, t.name
  ORDER BY total_nights DESC, t.name;
END$$

CREATE TRIGGER trg_users_before_insert
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
  SET NEW.email = LOWER(TRIM(NEW.email));
  SET NEW.name = TRIM(NEW.name);
END$$

CREATE TRIGGER trg_users_before_update
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
  SET NEW.email = LOWER(TRIM(NEW.email));
  SET NEW.name = TRIM(NEW.name);
END$$

CREATE TRIGGER trg_room_types_before_update
BEFORE UPDATE ON room_types
FOR EACH ROW
BEGIN
  IF OLD.is_active = 1 AND NEW.is_active = 0 AND EXISTS (
    SELECT 1
    FROM reservations res
    INNER JOIN rooms rm ON rm.id = res.room_id
    WHERE rm.room_type_id = OLD.id
      AND res.status = 'confirmed'
      AND res.check_out > CURDATE()
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT =
        'No se puede desactivar un tipo con reservas vigentes.';
  END IF;
END$$

CREATE TRIGGER trg_rooms_before_insert
BEFORE INSERT ON rooms
FOR EACH ROW
BEGIN
  IF NEW.capacity < 1 OR NEW.capacity > 10 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La capacidad debe estar entre 1 y 10 huéspedes.';
  END IF;
END$$

CREATE TRIGGER trg_rooms_before_update
BEFORE UPDATE ON rooms
FOR EACH ROW
BEGIN
  IF NEW.capacity < 1 OR NEW.capacity > 10 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La capacidad debe estar entre 1 y 10 huéspedes.';
  END IF;

  IF OLD.is_active = 1 AND NEW.is_active = 0 AND EXISTS (
    SELECT 1 FROM reservations
    WHERE room_id = OLD.id
      AND status = 'confirmed'
      AND check_out > CURDATE()
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT =
        'No se puede desactivar una habitación con reservas vigentes.';
  END IF;

  IF NEW.capacity < OLD.capacity AND EXISTS (
    SELECT 1 FROM reservations
    WHERE room_id = OLD.id
      AND status = 'confirmed'
      AND check_out > CURDATE()
      AND adults + children > NEW.capacity
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT =
        'Existen reservas vigentes que exceden la nueva capacidad.';
  END IF;
END$$

CREATE TRIGGER trg_reservations_before_insert
BEFORE INSERT ON reservations
FOR EACH ROW
BEGIN
  DECLARE v_capacity TINYINT UNSIGNED DEFAULT NULL;
  DECLARE v_room_active TINYINT(1) DEFAULT 0;
  DECLARE v_type_active TINYINT(1) DEFAULT 0;
  DECLARE v_message VARCHAR(128) DEFAULT '';

  SELECT r.capacity, r.is_active, t.is_active
  INTO v_capacity, v_room_active, v_type_active
  FROM rooms r
  INNER JOIN room_types t ON t.id = r.room_type_id
  WHERE r.id = NEW.room_id;

  IF v_capacity IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La habitación seleccionada no existe.';
  END IF;

  IF v_room_active = 0 OR v_type_active = 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La habitación no está disponible para reservas.';
  END IF;

  IF NEW.check_in < CURDATE() THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La fecha de llegada no puede ser anterior a hoy.';
  END IF;

  IF NEW.check_out <= NEW.check_in THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La salida debe ser posterior a la llegada.';
  END IF;

  IF DATEDIFF(NEW.check_out, NEW.check_in) > 30 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La estancia máxima es de 30 noches.';
  END IF;

  IF NEW.adults < 1 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Debe haber al menos un adulto en la reserva.';
  END IF;

  IF NEW.adults + NEW.children > v_capacity THEN
    SET v_message = CONCAT(
      'La capacidad máxima de la habitación es de ', v_capacity,
      ' huéspedes.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_message;
  END IF;

  IF NEW.contact_email NOT LIKE '%_@_%._%' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El correo de contacto no es válido.';
  END IF;

  IF fn_room_is_available(
    NEW.room_id, NEW.check_in, NEW.check_out, NULL) = 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT =
        'La habitación no está disponible en las fechas seleccionadas.';
  END IF;

  SET NEW.contact_email = LOWER(TRIM(NEW.contact_email));
END$$

CREATE TRIGGER trg_reservations_before_update
BEFORE UPDATE ON reservations
FOR EACH ROW
BEGIN
  DECLARE v_capacity TINYINT UNSIGNED DEFAULT NULL;
  DECLARE v_message VARCHAR(128) DEFAULT '';

  IF NEW.code <> OLD.code OR NEW.user_id <> OLD.user_id THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El código y el titular de la reserva son inmutables.';
  END IF;

  IF OLD.status <> NEW.status THEN
    IF OLD.status IN ('cancelled', 'completed') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
          'Una reserva cancelada o finalizada no puede cambiar de estado.';
    END IF;
    IF NEW.status = 'completed' AND OLD.check_in > CURDATE() THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
          'No se puede finalizar una reserva que aún no inicia.';
    END IF;
  END IF;

  IF NEW.status <> 'cancelled' AND (
    NEW.room_id <> OLD.room_id
    OR NEW.check_in <> OLD.check_in
    OR NEW.check_out <> OLD.check_out
    OR NEW.adults <> OLD.adults
    OR NEW.children <> OLD.children
  ) THEN
    SELECT capacity INTO v_capacity FROM rooms WHERE id = NEW.room_id;

    IF v_capacity IS NULL THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La habitación seleccionada no existe.';
    END IF;

    IF NEW.check_out <= NEW.check_in THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La salida debe ser posterior a la llegada.';
    END IF;

    IF DATEDIFF(NEW.check_out, NEW.check_in) > 30 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La estancia máxima es de 30 noches.';
    END IF;

    IF NEW.adults < 1 OR NEW.adults + NEW.children > v_capacity THEN
      SET v_message = CONCAT(
        'La capacidad máxima de la habitación es de ', v_capacity,
        ' huéspedes.');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_message;
    END IF;

    IF fn_room_is_available(
      NEW.room_id, NEW.check_in, NEW.check_out, OLD.id) = 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
          'La habitación no está disponible en las fechas seleccionadas.';
    END IF;
  END IF;
END$$

CREATE TRIGGER trg_reservations_after_insert
AFTER INSERT ON reservations
FOR EACH ROW
BEGIN
  INSERT INTO reservation_audit_log (
    reservation_id, action, new_status, details
  ) VALUES (
    NEW.id,
    'created',
    NEW.status,
    CONCAT('Habitación ', NEW.room_id, ', del ', NEW.check_in, ' al ',
      NEW.check_out)
  );
END$$

CREATE TRIGGER trg_reservations_after_update
AFTER UPDATE ON reservations
FOR EACH ROW
BEGIN
  IF OLD.status <> NEW.status THEN
    INSERT INTO reservation_audit_log (
      reservation_id, action, old_status, new_status, details
    ) VALUES (
      NEW.id,
      'status_changed',
      OLD.status,
      NEW.status,
      CONCAT('Cambio de estado de ', OLD.status, ' a ', NEW.status)
    );
  ELSEIF OLD.room_id <> NEW.room_id
    OR OLD.check_in <> NEW.check_in
    OR OLD.check_out <> NEW.check_out
    OR OLD.adults <> NEW.adults
    OR OLD.children <> NEW.children THEN
    INSERT INTO reservation_audit_log (
      reservation_id, action, old_status, new_status, details
    ) VALUES (
      NEW.id,
      'updated',
      OLD.status,
      NEW.status,
      CONCAT('Habitación ', NEW.room_id, ', del ', NEW.check_in, ' al ',
        NEW.check_out)
    );
  END IF;
END$$

DELIMITER ;
