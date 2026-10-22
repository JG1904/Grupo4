BEGIN;

CREATE TABLE IF NOT EXISTS obra_deducciones (
  id SERIAL PRIMARY KEY,
  obra_id INTEGER NOT NULL REFERENCES obra(id) ON DELETE CASCADE,
  tipo_deduccion INTEGER NOT NULL REFERENCES tipo_deduccion(id),
  porcentaje NUMERIC(7, 4),
  monto_divisa NUMERIC(21, 8),
  CONSTRAINT obra_deducciones_modo_valido
    CHECK ((porcentaje IS NOT NULL) <> (monto_divisa IS NOT NULL)),
  CONSTRAINT obra_deducciones_tipo_unico
    UNIQUE (obra_id, tipo_deduccion)
);

-- The legacy table stores the calculated rate, so existing entries migrate as percentage rules.
INSERT INTO obra_deducciones (obra_id, tipo_deduccion, porcentaje)
SELECT DISTINCT ON (ingresos.obra_id, ingreso_deducciones.tipo_deduccion)
       ingresos.obra_id, ingreso_deducciones.tipo_deduccion,
       ingreso_deducciones.porcentaje
FROM ingreso_deducciones
INNER JOIN ingresos ON ingresos.id = ingreso_deducciones.ingreso_id
ORDER BY ingresos.obra_id, ingreso_deducciones.tipo_deduccion, ingreso_deducciones.id DESC
ON CONFLICT (obra_id, tipo_deduccion) DO NOTHING;

COMMIT;
