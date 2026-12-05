# Resultados de la verificación

- PHP 8.4.24: 20 archivos PHP con sintaxis válida.
- 19 comprobaciones de validación y consultas preparadas con doble PDO: aprobadas.
- Prueba HTTP con adaptador aislado SQLite y los datos originales: CRUD de tiendas y títulos, CSRF y precio negativo aprobados.
- Pendiente: MySQL real (el entorno no dispone del controlador pdo_mysql ni del servidor). GitHub Actions está preparado para esta prueba.
- Pendiente: despliegue y evidencias remotas.
