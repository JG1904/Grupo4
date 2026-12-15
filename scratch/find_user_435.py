import openpyxl

wb = openpyxl.load_workbook('C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm', data_only=True)
sheet = wb['MACRO']

# Check all rows from row 8
rows = []
for r in range(8, sheet.max_row + 1):
    concepto = sheet.cell(r, 6).value # F
    tipo = sheet.cell(r, 8).value # H
    cant = sheet.cell(r, 10).value # J
    monto = sheet.cell(r, 12).value # L
    fecha = sheet.cell(r, 2).value # B
    mes = sheet.cell(r, 3).value # C
    obra = sheet.cell(r, 19).value # S
    cliente = sheet.cell(r, 5).value # E
    
    # Store
    rows.append({
        'row': r,
        'concepto': str(concepto or '').strip().upper(),
        'tipo': str(tipo or '').strip().upper(),
        'cant': cant,
        'monto': monto,
        'fecha': str(fecha or ''),
        'mes': str(mes or '').strip().upper(),
        'obra': str(obra or '').strip().upper(),
        'cliente': str(cliente or '').strip()
    })

print(f"Total data rows read: {len(rows)}")

# Find which filter gives 435!
# Try various filters:
concrete_rows = [r for r in rows if r['concepto'] == 'CONCRETO']
print(f"Filter concepto=='CONCRETO': {len(concrete_rows)}")

# With cant > 0:
c_cant_gt_0 = [r for r in concrete_rows if r['cant'] is not None and float(r['cant'] or 0) > 0]
print(f"With cant > 0: {len(c_cant_gt_0)}")

# Exclude incobrables?
c_no_incobrable = [r for r in c_cant_gt_0 if 'CUENTA INCOBRABLE' not in r['obra']]
print(f"No incobrable: {len(c_no_incobrable)}")

# Exclude cruce?
c_no_cruce = [r for r in c_no_incobrable if 'CRUCE' not in r['obra']]
print(f"No incobrable and no cruce: {len(c_no_cruce)}")

# By date: up to Nov 10?
# In Excel, how is fecha stored?
import datetime
def parse_dt(v):
    if isinstance(v, (datetime.datetime, datetime.date)):
        return v.strftime('%Y-%m-%d')
    try:
        f = float(v)
        dt = datetime.datetime(1899, 12, 30) + datetime.timedelta(days=f)
        return dt.strftime('%Y-%m-%d')
    except:
        return str(v)

c_semestre = []
for r in c_cant_gt_0:
    dt_str = parse_dt(sheet.cell(r['row'], 2).value)
    # Check if in semester
    if '2026-05-11' <= dt_str <= '2026-11-10':
        c_semestre.append(r)
    elif r['mes'] in ['MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE']:
        c_semestre.append(r)
    elif r['mes'] == 'NOVIEMBRE' and dt_str <= '2026-11-10':
        c_semestre.append(r)

print(f"c_semestre: {len(c_semestre)}")

# What if strictly date between 2026-05-11 and 2026-11-10?
c_strict_date = []
for r in c_cant_gt_0:
    dt_str = parse_dt(sheet.cell(r['row'], 2).value)
    if '2026-05-11' <= dt_str <= '2026-11-10':
        c_strict_date.append(r)
print(f"c_strict_date (cant > 0): {len(c_strict_date)}")

# What if no incobrables in strict date?
c_strict_no_inc = [r for r in c_strict_date if 'CUENTA INCOBRABLE' not in r['obra']]
print(f"c_strict_date and no incobrable: {len(c_strict_no_inc)}")

# Try to find exactly 435:
# Test all combinations:
for nov_cutoff in [4, 5, 6, 7, 8, 9, 10]:
    for no_inc in [False, True]:
        for no_cruce in [False, True]:
            for cant_pos in [False, True]:
                test = []
                for r in rows:
                    if r['concepto'] != 'CONCRETO': continue
                    if cant_pos and (r['cant'] is None or float(r['cant'] or 0) <= 0): continue
                    if no_inc and 'CUENTA INCOBRABLE' in r['obra']: continue
                    if no_cruce and 'CRUCE' in r['obra']: continue
                    
                    dt_str = parse_dt(sheet.cell(r['row'], 2).value)
                    if r['mes'] == 'NOVIEMBRE':
                        if dt_str > f'2026-11-{nov_cutoff:02d}': continue
                    test.append(r)
                if len(test) == 435:
                    print(f"MATCH 435! nov_cutoff={nov_cutoff}, no_inc={no_inc}, no_cruce={no_cruce}, cant_pos={cant_pos}")
