ALTER TABLE ingresos
  ALTER COLUMN tasa_bcv TYPE numeric(15, 4)
  USING tasa_bcv::numeric(15, 4);
