# Actualización segura de BookManager
1. Exporta una copia SQL completa de la base de datos desde phpMyAdmin y guarda una copia de htdocs.
2. Conserva htdocs/config/database.local.php (credenciales actuales). No lo sobrescribas ni lo compartas.
3. Extrae BookManager-deploy.zip y copia el CONTENIDO de su carpeta htdocs dentro del htdocs del dominio; reemplaza archivos de la aplicación. No crees htdocs/htdocs.
4. **Obligatorio para habilitar las escrituras:** importa únicamente migracion/bm-extension.sql en la base de datos EXISTENTE (crea bm_activity y bm_login_rate si faltan). NO reimportes dblibreria.sql ni el SQL original completo sobre tablas existentes.
5. Configura una contraseña administrativa independiente de MySQL. En un equipo con PHP, ejecuta:
   
   ```sh
   php -r '$p=trim(fgets(STDIN)); echo password_hash($p,PASSWORD_DEFAULT),PHP_EOL;'
   ```
   
   Escribe una contraseña fuerte y pulsa Enter. Copia el hash generado en config/auth.local.php:
   ```php
   <?php
   return 'PEGA_AQUI_EL_HASH';
   ```
   Conserva ese archivo privado y asegúrate de que config/.htaccess está presente. No publiques el hash en GitHub. Entrega la contraseña administrativa al profesor por un canal privado.
6. Comprueba HTTPS y abre el portal. Visita la URL /config/database.local.php: debe denegar acceso (403/404). Si se expone código o configuración, detén el despliegue.
7. Elimina diagnostico-bm.php si permanece en el alojamiento.
8. Comprueba modo claro/oscuro, login, alta/edición/eliminación con códigos nuevos, exportaciones, historial y recuperación. Elimina los datos de prueba. Si las tablas históricas no están presentes, el archivo indica módulo no instalado; no reemplaces tablas ya importadas.
9. Conserva capturas reales del sitio actualizado para el PDF académico.

El catálogo es de consulta pública; solo la sesión administrativa puede modificarlo. La copia JSON de catálogo no sustituye una copia SQL completa. MyISAM no permite una transacción conjunta con el historial ni con la importación masiva. Los eventos pendientes requieren revisión. No usar scripts de pruebas en producción.
