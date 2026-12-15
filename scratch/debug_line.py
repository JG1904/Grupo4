path = r'c:\laragon\www\ingenieria_grupo_4\bd\concreto_importador.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

# The bad line has double-quoted string wrapping which breaks the PHP single-quoted string
# Replace the bad line with correct escaped version
bad = "               AND upper(trim(concepto)) <> 'DESCUENTO'\r\n"
good = "               AND upper(trim(concepto)) != \\''DESCUENTO\\''\\r\\n"
# Actually let's just see what's there and fix it properly

# Find the bad segment and replace
bad_crlf = "               AND upper(trim(concepto)) <> 'DESCUENTO'\r\n"
good_crlf = "               AND upper(trim(concepto)) != ''DESCUENTO''\r\n"
# No - in PostgreSQL inside a PHP single-quoted string, single quotes need to be escaped as \'
# Let's replace with NOT ILIKE approach (simpler) or != 
# In a PHP single-quoted string, we need: ... != \'DESCUENTO\' 
# but \' inside '' is the literal characters \  ' - PHP single-quoted doesn't interpret \'  as escape except for \\ and \'
# So: 'WHERE ... AND upper(trim(concepto)) != \'DESCUENTO\'' - this closes the string at \'
# CORRECT approach: use string concatenation OR use != with escaped quotes

# The actual content has the line in what format?
for i, line in enumerate(content.split('\n')):
    if 'DESCUENTO' in line:
        print(f"Line {i}: bytes={[hex(ord(c)) for c in line[:60]]}")
        print(f"Line {i}: {repr(line[:100])}")
