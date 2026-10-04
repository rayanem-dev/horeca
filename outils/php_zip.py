"""Fabrique dist/Gestion_Restauration_PHP_MySQL.zip à partir de php_port/ (après : node outils/php_transpile.cjs)."""
import zipfile, os
root, out = 'php_port', 'dist/Gestion_Restauration_PHP_MySQL.zip'
os.makedirs('dist', exist_ok=True)
SKIP_TOP = {'tests', 'patches'}
n = 0
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for d, ds, fs in os.walk(root):
        if d == root: ds[:] = [x for x in ds if x not in SKIP_TOP]
        for f in sorted(fs):
            p = os.path.join(d, f); rel = os.path.relpath(p, root)
            if rel in ('config.php', '.gitignore') or rel.startswith('storage/backups') or rel == 'storage/app.log': continue
            z.write(p, 'gestion/' + rel); n += 1
print(n, 'fichiers', os.path.getsize(out) // 1024, 'Ko')
