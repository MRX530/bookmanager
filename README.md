# BookManager
Proyecto académico individual: gestión de librería con PHP 8.1+, PDO MySQL y Bootstrap 5.3.6.

**Estado:** adaptado al SQL oficial del profesor. `database/dblibreria.sql` contiene las tres tablas requeridas y sus registros originales, sin cambios de esquema (MyISAM/latin1). Se excluyen las otras ocho tablas según lo permitido en el enunciado. Importar solo en una base vacía.

## Instalar localmente (XAMPP)
1. Iniciar Apache y MySQL. Copiar la carpeta `bookmanager` a `htdocs`.
2. Crear una base vacía `dblibreria` desde phpMyAdmin. Importar `database/dblibreria.sql` (7 tiendas, 18 títulos y 3 editoriales).
3. Copiar `config/database.example.php` a `config/database.local.php` y colocar las credenciales locales. Para XAMPP típico se usa root sin contraseña.
4. Abrir `http://localhost/bookmanager/`. Para PHP CLI: `php -S 127.0.0.1:8000` desde la raíz del proyecto (solo en desarrollo, requiere pdo_mysql).

## Arquitectura
- `config/database.php`: encapsula la conexión PDO, excepciones y consultas preparadas nativas.
- `models/Repositorio.php`: clase abstracta con conexión privada, ejecución de sentencias y validaciones comunes.
- `models/Tienda.php`, `models/Titulo.php`: CRUD y consulta de editoriales. Los IDs son manuales y no se editan.
- `views/`: controladores delgados y vistas por entidad; `includes/record.php` comparte el flujo de formularios.
- `includes/`: cabecera, navegación, mensajes de sesión, protección CSRF y escape HTML.
- `assets/`: Bootstrap 5 local y estilo propio de dashboard (sin CDN).

## Despliegue InfinityFree
1. Crear sitio y base de datos en InfinityFree; guardar host, nombre, usuario y contraseña localmente.
2. Importar `database/dblibreria.sql` en phpMyAdmin, con el nombre de base asignado por el proveedor.
3. Crear `config/database.local.php` con las credenciales remotas. No subir este archivo a GitHub.
4. Subir a `htdocs` el contenido de la raíz del proyecto: `assets`, `config`, `models`, `includes`, `views`, `index.php`. No subir `tests`, `database` ni `.git`.
5. Activar HTTPS, comprobar inicio y CRUD completo con registros temporales; eliminar los registros de prueba. El enunciado no exige login: este portal permite modificaciones a visitantes, por lo que solo debe exponerse con datos de práctica y durante la evaluación, o protegerse con autenticación si se autoriza.
6. Capturar el panel de hosting, el sitio público y phpMyAdmin (ocultar credenciales). Completar el PDF final con evidencias reales y URL pública.

## Pruebas
`php tests/validation.php` prueba validaciones con PDO simulado. `php tests/integration.php` ejecuta CRUD real sobre una base de pruebas MySQL ya configurada e importada; no usar contra la base de producción. MyISAM no admite rollback: se usan registros temporales con eliminación explícita. `php -l` comprueba sintaxis.

## GitHub
Crear un repositorio vacío llamado `bookmanager` y ejecutar:
```sh
git init
git add .
git commit -m "Implementar BookManager CRUD"
git branch -M main
git remote add origin https://github.com/USUARIO/bookmanager.git
git push -u origin main
```

Bootstrap distribuido bajo licencia MIT; consultar `assets/BOOTSTRAP-LICENSE.txt`.
