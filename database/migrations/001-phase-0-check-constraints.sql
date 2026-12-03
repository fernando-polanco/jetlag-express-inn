-- Migración controlada Fase 0: restricciones CHECK en instalaciones existentes.
-- Antes de ejecutar en una BD existente, verificar que no haya filas inválidas:
--   SELECT id, capacity FROM rooms WHERE capacity < 1 OR capacity > 10;
--   SELECT id, check_in, check_out, adults FROM reservations WHERE check_out <= check_in OR adults < 1;

ALTER TABLE rooms
  ADD CONSTRAINT chk_rooms_capacity CHECK (capacity BETWEEN 1 AND 10);

ALTER TABLE reservations
  ADD CONSTRAINT chk_reservations_dates CHECK (check_out > check_in),
  ADD CONSTRAINT chk_reservations_adults CHECK (adults >= 1);
