-- ============================================================================
-- MySQL schema for the Elementor custom contact form.
-- Compatible with XAMPP/phpMyAdmin, shared hosting, Docker, and Railway.
--
-- For local XAMPP setup, create `elementor_form_db` with utf8mb4_unicode_ci
-- (or uncomment the statements below) before running this file.
-- ============================================================================

-- CREATE DATABASE IF NOT EXISTS elementor_form_db
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_unicode_ci;
-- USE elementor_form_db;

CREATE TABLE IF NOT EXISTS contactos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  mensaje TEXT NOT NULL,
  fecha_envio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_contactos_fecha_envio (fecha_envio),
  INDEX idx_contactos_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
