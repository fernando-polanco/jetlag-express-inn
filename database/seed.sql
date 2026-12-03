-- Datos iniciales del catálogo de Jetlag Express Inn
-- Nota: seleccionar previamente la base de datos antes de importar este script.

INSERT IGNORE INTO room_types (name, description) VALUES
  ('Estándar', 'Habitaciones funcionales para estancias cortas y escalas.'),
  ('Ejecutiva', 'Espacios amplios con zona de trabajo para viajes de negocios.'),
  ('Suite', 'Suites con sala de estar y servicios adicionales.'),
  ('Deluxe', 'Habitaciones con amenidades premium y vista a los jardines.'),
  ('Familiar', 'Distribución amplia pensada para grupos y familias.');

INSERT IGNORE INTO rooms
  (slug, name, room_type_id, capacity, description, image_path)
VALUES
  ('estandar', 'Habitación Estándar',
    (SELECT id FROM room_types WHERE name = 'Estándar'), 2,
    'Cama matrimonial, escritorio funcional y aislamiento acústico ideal para escalas cortas.',
    'room-1.png'),
  ('estudio-express', 'Estudio Express',
    (SELECT id FROM room_types WHERE name = 'Estándar'), 2,
    'Espacio compacto con cafetera, Wi-Fi de alta velocidad y check-in prioritario.',
    'room-2.png'),
  ('doble-ejecutiva', 'Doble Ejecutiva',
    (SELECT id FROM room_types WHERE name = 'Ejecutiva'), 4,
    'Dos camas queen, zona de trabajo ergonómica y desayuno continental incluido.',
    'room-3.png'),
  ('suite-junior', 'Suite Junior',
    (SELECT id FROM room_types WHERE name = 'Suite'), 3,
    'Sala de estar independiente, cama king size y ventanales con cortinas blackout.',
    'room-4.png'),
  ('deluxe-vista', 'Deluxe con Vista',
    (SELECT id FROM room_types WHERE name = 'Deluxe'), 3,
    'Vista panorámica a los jardines, minibar de cortesía y amenidades premium.',
    'room-5.png'),
  ('suite-familiar', 'Suite Familiar',
    (SELECT id FROM room_types WHERE name = 'Familiar'), 6,
    'Amplia distribución con dos recámaras conectadas para viajar cómodamente en grupo.',
    'room-6.png'),
  ('suite-panoramica', 'Suite Panorámica',
    (SELECT id FROM room_types WHERE name = 'Suite'), 4,
    'Terraza privada, tina de hidromasaje y acceso directo al área de spa.',
    'room-7.png'),
  ('suite-presidencial', 'Suite Presidencial',
    (SELECT id FROM room_types WHERE name = 'Suite'), 4,
    'Nuestra máxima experiencia de lujo con comedor privado y servicio personalizado 24/7.',
    'room-8.png');
