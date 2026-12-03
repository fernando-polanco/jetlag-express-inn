-- Migración controlada: columnas opcionales de perfil en users
-- Compatible con MariaDB >= 10.4 (XAMPP)

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS birth_date DATE NULL DEFAULT NULL AFTER avatar_path,
  ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL DEFAULT NULL AFTER birth_date,
  ADD COLUMN IF NOT EXISTS gender ENUM('femenino', 'masculino', 'otro') NULL DEFAULT NULL AFTER phone;
