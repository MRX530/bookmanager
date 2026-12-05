"""Crear un ZIP de despliegue sin credenciales locales ni archivos de pruebas."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
ROOT=Path(__file__).resolve().parents[1]
DIST=ROOT/"dist"
DIST.mkdir(exist_ok=True)
ROOT_FILES=["index.php","login.php","logout.php","buscar.php","archivo.php","autor.php","reportes.php","historial.php","respaldo.php","importar.php"]
DIRS=["assets","models","includes","views"]
CONFIG=["database.php","database.example.php","auth.example.php",".htaccess"]
with ZipFile(DIST/"BookManager-deploy.zip","w",ZIP_DEFLATED) as z:
    for name in ROOT_FILES:
        z.write(ROOT/name,"htdocs/"+name)
    for folder in DIRS:
        for path in sorted((ROOT/folder).rglob("*")):
            if path.is_file():
                z.write(path,"htdocs/"+path.relative_to(ROOT).as_posix())
    for name in CONFIG:
        z.write(ROOT/"config"/name,"htdocs/config/"+name)
    z.write(ROOT/"database"/"bm-extension.sql","migracion/bm-extension.sql")
    z.write(ROOT/"DEPLOY.md","LEEME.md")
with ZipFile(DIST/"BookManager-deploy.zip") as z:
    names=set(z.namelist())
    assert "htdocs/index.php" in names and "htdocs/config/.htaccess" in names
    assert not any("local.php" in n or n.startswith("htdocs/tests/") or n.startswith("htdocs/database/") for n in names)
    assert z.testzip() is None
print("OK paquete de despliegue, sin credenciales locales")
