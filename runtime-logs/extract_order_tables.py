from pathlib import Path
src = Path(r"E:\fudong\online-code\super_eggshell.sql")
out = Path(r"E:\fudong\online-code\supereggshell-new\runtime-logs\super_eggshell_order_extract.sql")
tables = {
    'hy_store','hy_com','hy_carport','hy_carport_cate','hy_member',
    'hy_order_game','hy_order_game_sub','hy_prebook','hy_prebook_sub',
    'hy_order_pay_record','hy_order_card','hy_card'
}
out.parent.mkdir(parents=True, exist_ok=True)
keep_block = False
current = None
written = 0
with src.open('r', encoding='utf-8', errors='replace') as f, out.open('w', encoding='utf-8', newline='') as w:
    w.write('SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n')
    for line in f:
        stripped = line.strip()
        if stripped.startswith('DROP TABLE IF EXISTS `'):
            name = stripped.split('`')[1]
            keep_block = name in tables
            current = name if keep_block else None
            if keep_block:
                w.write('\n' + line)
                written += 1
            continue
        if stripped.startswith('CREATE TABLE `'):
            name = stripped.split('`')[1]
            keep_block = name in tables
            current = name if keep_block else None
            if keep_block:
                w.write(line)
                written += 1
            continue
        if keep_block and current:
            w.write(line)
            written += 1
            if stripped.startswith(') ENGINE') or stripped.startswith(')ENGINE'):
                keep_block = False
                current = None
            continue
        if stripped.startswith('INSERT INTO `'):
            name = stripped.split('`')[1]
            if name in tables:
                w.write(line)
                written += 1
    w.write('\nSET FOREIGN_KEY_CHECKS = 1;\n')
print(out)
print('written_lines=', written)
print('size=', out.stat().st_size)
