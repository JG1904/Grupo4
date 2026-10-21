CREATE SEQUENCE IF NOT EXISTS admin_proyectado_id_seq;
CREATE SEQUENCE IF NOT EXISTS utilidad_proyectado_id_seq;

ALTER TABLE admin_proyectado
  ALTER COLUMN id SET DEFAULT nextval('admin_proyectado_id_seq');

ALTER SEQUENCE admin_proyectado_id_seq
  OWNED BY admin_proyectado.id;

SELECT setval(
  'admin_proyectado_id_seq',
  COALESCE(MAX(id), 1),
  MAX(id) IS NOT NULL
)
FROM admin_proyectado;

ALTER TABLE utilidad_proyectado
  ALTER COLUMN id SET DEFAULT nextval('utilidad_proyectado_id_seq');

ALTER SEQUENCE utilidad_proyectado_id_seq
  OWNED BY utilidad_proyectado.id;

SELECT setval(
  'utilidad_proyectado_id_seq',
  COALESCE(MAX(id), 1),
  MAX(id) IS NOT NULL
)
FROM utilidad_proyectado;
