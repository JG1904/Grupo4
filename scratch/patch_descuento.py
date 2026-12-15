import sys

path = r'c:\laragon\www\ingenieria_grupo_4\bd\concreto_importador.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

# Verify what we're looking for is there
marker = '$date = $this->parseDate($values[\'B\']);'
if marker in content:
    print("Found marker - patching...")
else:
    print("Marker not found with single quotes, trying escaped...")
    marker = '$date = $this->parseDate($values[\'B\'])'
    # Let's just find the line
    for i, line in enumerate(content.split('\n')):
        if 'parseDate' in line:
            print(f"Line {i}: {repr(line)}")

# The actual insertion: add discount skip BEFORE the parseDate call
# Find the exact spot after the filaVacia check
old_block = "            $date = $this->parseDate($values['B']);"
skip_block = "            // Ignorar filas marcadas explicitamente como DESCUENTO (col F)\n            $conceptoNorm = self::normalizarTexto($values['F']);\n            if ($conceptoNorm === 'DESCUENTO') {\n                continue;\n            }\n\n            " + "$date = $this->parseDate($values['B']);"

if old_block in content:
    new_content = content.replace(old_block, skip_block, 1)
    with open(path, 'wb') as f:
        f.write(new_content.encode('utf-8'))
    print("SUCCESS: Discount skip added")
else:
    print("Block not found, checking CRLF...")
    old_crlf = "            $date = $this->parseDate($values['B']);\r"
    if old_crlf in content:
        skip_crlf = "            // Ignorar filas marcadas explicitamente como DESCUENTO (col F)\r\n            $conceptoNorm = self::normalizarTexto($values['F']);\r\n            if ($conceptoNorm === 'DESCUENTO') {\r\n                continue;\r\n            }\r\n\r\n            " + "$date = $this->parseDate($values['B']);\r"
        new_content = content.replace(old_crlf, skip_crlf, 1)
        with open(path, 'wb') as f:
            f.write(new_content.encode('utf-8'))
        print("SUCCESS (CRLF): Discount skip added")
    else:
        print("ERROR: Could not find insertion point")
        for i, line in enumerate(content.split('\n')):
            if 'parseDate' in line:
                print(f"  Line {i}: {repr(line[:80])}")
