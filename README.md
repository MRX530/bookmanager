# BookManager
Proyecto académico individual: gestión de librería con PHP 8.1+, PDO MySQL y Bootstrap 5.3.6.

**Estado:** adaptado al SQL oficial del profesor. `database/dblibreria.sql` contiene las tres tablas requeridas y sus registros originales, sin cambios de esquema (MyISAM/latin1). Se excluyen las otras ocho tablas según lo permitido en el enunciado. Importar solo en una base vacía.

## Instalar localmente (XAMPP)
1. Iniciar Apache y MySQL. Copiar la carpeta `bookmanager` a `htdocs`.
2. Crear una base vacía `dblibreria` desde phpMyAdmin. Importar `database/dblibreria.sql` (7 tiendas, 18 títulos y 3 editoriales), después `database/bm-extension.sql` (obligatorio para las escrituras).
3. Copiar `config/database.example.php` a `config/database.local.php` y colocar las credenciales locales. Para XAMPP típico se usa root sin contraseña.
4. Abrir `http://localhost/bookmanager/`. Para PHP CLI: `php -S 127.0.0.1:8000` desde la raíz del proyecto (solo en desarrollo, requiere pdo_mysql).

## Acceso administrativo
Copia `config/auth.example.php` como `config/auth.local.php`. Genera un hash localmente (no uses la contraseña de MySQL):

```sh
php -r '$p=trim(fgets(STDIN)); echo password_hash($p,PASSWORD_DEFAULT),PHP_EOL;'
```

Introduce una contraseña exclusiva del portal y pega únicamente el hash generado dentro del archivo: `<?php return 'HASH_GENERADO';`. Alternativamente usa la variable BOOKMANAGER_ADMIN_HASH. Sin configuración válida, las escrituras permanecen bloqueadas. Mantén HTTPS y no subas auth.local.php a GitHub.

## Funciones adicionales
- Listados móviles en tarjetas con etiquetas por campo, navegación compacta y ordenación por selector; se conservan todas las acciones.
- Control de versiones de formularios y bloqueo compartido de escrituras; las sesiones se invalidan al cambiar el hash administrativo. La extensión SQL es obligatoria para las escrituras y permite detectar incluso la reutilización de un código con datos idénticos. Los cambios directos desde phpMyAdmin no participan del bloqueo de la aplicación.
- Filtros avanzados de títulos (precio, fecha, contrato), duplicación con código nuevo y exportación que conserva filtros.
- Confirmaciones modales con alternativa sin JavaScript, avisos descartables, navegación desde las categorías y atajo Ctrl/Cmd+K.
- Limitación de intentos entre sesiones mediante la extensión SQL; si no se instala, se conserva el bloqueo por sesión.
- Importación CSV de altas (plantillas por entidad, vista previa, 100 filas y 64 KB por lote, sin sobrescribir registros; resultados individuales).
- Historial y papelera: importar `database/bm-extension.sql` en la base existente (sin modificar tablas originales). Los registros borrados después de instalar esta extensión pueden recuperarse si conservan un código disponible y cumplen validaciones. MyISAM no permite atomicidad con el historial; revisar eventos pendientes.
- Respaldo JSON administrativo del catálogo; para una copia completa usar phpMyAdmin.
- Reportes imprimibles con guardado PDF del navegador y exportación CSV compatible con Excel.
- Archivo histórico administrativo: CRUD de autores con protección de relaciones, biografías, relaciones con títulos, órdenes y detalles, descuentos y derechos. Si faltan tablas, muestra un estado informativo. No modifica ventas históricas.
- CRUD de editoriales, búsqueda global y menú plegable.
- Protección de eliminación para referencias del esquema original (si sus tablas están presentes).
- Temas claro y oscuro en todas las páginas, con preferencia guardada localmente y diseño adaptable. No requiere servicios externos.
- Consulta pública y operaciones administrativas protegidas.
- Búsqueda por código/nombre; filtros por ciudad, editorial y categoría; paginación SQL.
- Detalles completos y exportación CSV filtrada con neutralización de fórmulas.
- Panel de métricas, distribución por categoría, totales de ventas y editoriales.

## Arquitectura
- `config/database.php`: encapsula la conexión PDO, excepciones y consultas preparadas nativas.
- `models/Repositorio.php`: clase abstracta con conexión privada, ejecución de sentencias y validaciones comunes.
- `models/Tienda.php`, `models/Titulo.php`: CRUD y consulta de editoriales. Los IDs son manuales y no se editan.
- `views/`: controladores delgados y vistas por entidad; `includes/record.php` comparte el flujo de formularios.
- `includes/`: cabecera, navegación, mensajes de sesión, protección CSRF y escape HTML.
- `assets/`: Bootstrap 5 local y estilo propio de dashboard (sin CDN).

## Despliegue InfinityFree
Descarga el artefacto `bookmanager-deployment` de una ejecución exitosa de Actions y sigue `DEPLOY.md`. El paquete excluye archivos de credenciales y pruebas. No sobrescribas `database.local.php`.
1. Crear sitio y base de datos en InfinityFree; guardar host, nombre, usuario y contraseña localmente.
2. Importar `database/dblibreria.sql` en phpMyAdmin, con el nombre de base asignado por el proveedor.
3. Crear `config/database.local.php` con las credenciales remotas. No subir este archivo a GitHub.
4. Subir a `htdocs` el contenido de la raíz del proyecto: `assets`, `config`, `models`, `includes`, `views`, `index.php`, `login.php`, `logout.php`, `buscar.php`, `archivo.php`, `reportes.php`, `historial.php`, `respaldo.php`, `importar.php`, `autor.php`. No subir `tests`, `database` ni `.git`.
5. Activar HTTPS, comprobar inicio y CRUD completo con registros temporales; eliminar los registros de prueba. El catálogo es público y las escrituras requieren sesión administrativa. Configura el acceso antes de probar CRUD. Comparte la clave de evaluación directamente con el profesor, nunca en Git.
6. Capturar el panel de hosting, el sitio público y phpMyAdmin (ocultar credenciales). Completar el PDF final con evidencias reales y URL pública.

## Pruebas
`php tests/validation.php` prueba validaciones con PDO simulado. `php tests/integration.php` ejecuta CRUD real sobre una base de pruebas MySQL ya configurada e importada; no usar contra la base de producción. MyISAM no admite rollback: se usan registros temporales con eliminación explícita. `php -l` comprueba sintaxis.

GitHub Actions también ejecuta pruebas HTTP reales en Chromium con MySQL aislado y conserva capturas de escritorio/móvil como artefactos. No ejecutar el script de navegador sobre el alojamiento público.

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
