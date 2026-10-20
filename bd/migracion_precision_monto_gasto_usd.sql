ALTER TABLE gastos
  ALTER COLUMN monto_bruto_dolares TYPE numeric(15, 8)
  USING monto_bruto_dolares::numeric(15, 8);
