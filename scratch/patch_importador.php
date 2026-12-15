$path = 'c:/laragon/www/ingenieria_grupo_4/bd/concreto_importador.php';
$content = file_get_contents($path);

$old = '            $date = $this->parseDate($values[\'B\']);
            $month = $date ? (int) $date->format(\'n\') : self::mesNumero($values[\'C\']);
            $year = $date ? (int) $date->format(\'Y\') : $this->nullableInteger($values[\'A\']);
            $monthName = $month ? self::mesNombre($month) : self::texto($values[\'C\']);
            $statusText = self::normalizarTexto($values[\'R\']);
            $classification = \'normal\';
            if (strpos($statusText, \'CUENTA INCOBRABLE\') !== false) {
                $classification = \'incobrable\';
            } elseif (strpos($statusText, \'CRUCE\') !== false) {
                $classification = \'cruce\';
            }

            $movements[] = array(';

$new = '            // Ignorar filas marcadas explícitamente como DESCUENTO (col F)
            $conceptoNorm = self::normalizarTexto($values[\'F\']);
            if ($conceptoNorm === \'DESCUENTO\') {
                continue;
            }

            $date = $this->parseDate($values[\'B\']);
            $month = $date ? (int) $date->format(\'n\') : self::mesNumero($values[\'C\']);
            $year = $date ? (int) $date->format(\'Y\') : $this->nullableInteger($values[\'A\']);
            $monthName = $month ? self::mesNombre($month) : self::texto($values[\'C\']);
            $statusText = self::normalizarTexto($values[\'R\']);
            $classification = \'normal\';
            if (strpos($statusText, \'CUENTA INCOBRABLE\') !== false) {
                $classification = \'incobrable\';
            } elseif (strpos($statusText, \'CRUCE\') !== false) {
                $classification = \'cruce\';
            }

            $movements[] = array(';

$new_content = str_replace($old, $new, $content, $count);
echo "Replacements: $count\n";
file_put_contents($path, $new_content);
