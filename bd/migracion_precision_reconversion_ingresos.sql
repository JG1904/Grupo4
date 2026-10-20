ALTER TABLE ingresos
  ALTER COLUMN reconversion TYPE numeric(15, 8)
  USING reconversion::numeric(15, 8);
