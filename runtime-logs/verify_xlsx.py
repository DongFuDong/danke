import zipfile, re
from pathlib import Path
p=Path(r"C:\Users\Thinkapd\Desktop\深大店遇见包间_20260627-20260628订单明细.xlsx")
print('exists', p.exists(), 'size', p.stat().st_size if p.exists() else 0)
with zipfile.ZipFile(p) as z:
    print('valid zip', z.testzip())
    wb=z.read('xl/workbook.xml').decode('utf-8')
    sheets=re.findall(r'<sheet name="([^"]+)" sheetId="(\d+)"', wb)
    print('sheets', sheets)
    for name, sid in sheets:
        xml=z.read(f'xl/worksheets/sheet{sid}.xml').decode('utf-8')
        rows=xml.count('<row ')
        print(name, rows)
