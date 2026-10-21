BEGIN;

CREATE TABLE IF NOT EXISTS obra_proyeccion_version (
  id SERIAL PRIMARY KEY,
  obra_id INTEGER NOT NULL REFERENCES obra(id) ON DELETE CASCADE,
  nombre VARCHAR(120) NOT NULL,
  es_original BOOLEAN NOT NULL DEFAULT FALSE,
  fecha_creacion TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT obra_proyeccion_version_nombre_unique UNIQUE (obra_id, nombre),
  CONSTRAINT obra_proyeccion_version_obra_id_unique UNIQUE (obra_id, id)
);

CREATE UNIQUE INDEX IF NOT EXISTS obra_proyeccion_version_original_unique
  ON obra_proyeccion_version (obra_id)
  WHERE es_original;
CREATE UNIQUE INDEX IF NOT EXISTS obra_proyeccion_version_nombre_ci_unique
  ON obra_proyeccion_version (obra_id, LOWER(nombre));

INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original)
SELECT id, 'Original', TRUE
FROM obra
ON CONFLICT (obra_id, nombre) DO NOTHING;

ALTER TABLE materiales_proyectados
  ADD COLUMN IF NOT EXISTS version_id INTEGER;
ALTER TABLE mano_obra_proyectados
  ADD COLUMN IF NOT EXISTS version_id INTEGER;
ALTER TABLE equipos_proyectados
  ADD COLUMN IF NOT EXISTS version_id INTEGER;
ALTER TABLE admin_proyectado
  ADD COLUMN IF NOT EXISTS version_id INTEGER;
ALTER TABLE utilidad_proyectado
  ADD COLUMN IF NOT EXISTS version_id INTEGER;

UPDATE materiales_proyectados p
SET version_id = v.id
FROM obra_proyeccion_version v
WHERE p.version_id IS NULL AND p.obra_id = v.obra_id AND v.es_original;

UPDATE mano_obra_proyectados p
SET version_id = v.id
FROM obra_proyeccion_version v
WHERE p.version_id IS NULL AND p.obra_id = v.obra_id AND v.es_original;

UPDATE equipos_proyectados p
SET version_id = v.id
FROM obra_proyeccion_version v
WHERE p.version_id IS NULL AND p.obra_id = v.obra_id AND v.es_original;

UPDATE admin_proyectado p
SET version_id = v.id
FROM obra_proyeccion_version v
WHERE p.version_id IS NULL AND p.obra_id = v.obra_id AND v.es_original;

UPDATE utilidad_proyectado p
SET version_id = v.id
FROM obra_proyeccion_version v
WHERE p.version_id IS NULL AND p.obra_id = v.obra_id AND v.es_original;

ALTER TABLE materiales_proyectados ALTER COLUMN version_id SET NOT NULL;
ALTER TABLE mano_obra_proyectados ALTER COLUMN version_id SET NOT NULL;
ALTER TABLE equipos_proyectados ALTER COLUMN version_id SET NOT NULL;
ALTER TABLE admin_proyectado ALTER COLUMN version_id SET NOT NULL;
ALTER TABLE utilidad_proyectado ALTER COLUMN version_id SET NOT NULL;

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'materiales_proyectados_version_fk') THEN
    ALTER TABLE materiales_proyectados
      ADD CONSTRAINT materiales_proyectados_version_fk
      FOREIGN KEY (obra_id, version_id) REFERENCES obra_proyeccion_version(obra_id, id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'mano_obra_proyectados_version_fk') THEN
    ALTER TABLE mano_obra_proyectados
      ADD CONSTRAINT mano_obra_proyectados_version_fk
      FOREIGN KEY (obra_id, version_id) REFERENCES obra_proyeccion_version(obra_id, id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'equipos_proyectados_version_fk') THEN
    ALTER TABLE equipos_proyectados
      ADD CONSTRAINT equipos_proyectados_version_fk
      FOREIGN KEY (obra_id, version_id) REFERENCES obra_proyeccion_version(obra_id, id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'admin_proyectado_version_fk') THEN
    ALTER TABLE admin_proyectado
      ADD CONSTRAINT admin_proyectado_version_fk
      FOREIGN KEY (obra_id, version_id) REFERENCES obra_proyeccion_version(obra_id, id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'utilidad_proyectado_version_fk') THEN
    ALTER TABLE utilidad_proyectado
      ADD CONSTRAINT utilidad_proyectado_version_fk
      FOREIGN KEY (obra_id, version_id) REFERENCES obra_proyeccion_version(obra_id, id);
  END IF;
END
$$;

CREATE INDEX IF NOT EXISTS materiales_proyectados_version_idx ON materiales_proyectados (version_id);
CREATE INDEX IF NOT EXISTS mano_obra_proyectados_version_idx ON mano_obra_proyectados (version_id);
CREATE INDEX IF NOT EXISTS equipos_proyectados_version_idx ON equipos_proyectados (version_id);
CREATE INDEX IF NOT EXISTS admin_proyectado_version_idx ON admin_proyectado (version_id);
CREATE INDEX IF NOT EXISTS utilidad_proyectado_version_idx ON utilidad_proyectado (version_id);

COMMIT;
