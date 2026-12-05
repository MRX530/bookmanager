# Resultados de la verificación

- PHP 8.4.24: 20 archivos PHP con sintaxis válida.
- 19 comprobaciones de validación y consultas preparadas con doble PDO: aprobadas.
- Prueba HTTP con adaptador aislado SQLite y los datos originales: CRUD de tiendas y títulos, CSRF y precio negativo aprobados.
- MySQL 8.0 real: integración aprobada en GitHub Actions (run 47529350813, versión base).
- Despliegue base: InfinityFree, dashboard y conexión confirmados mediante capturas del usuario. Pendiente: CRUD remoto y despliegue de esta rama.

## Rama de mejora
- BM-01 (84194a2): CI autenticación + PHP + MySQL aprobada (47574337840).
- BM-02 (d3614a9): CI validaciones, paginación y MySQL aprobada (47574483799).
- BM-03/04: filtros, vistas, métricas y CSV incorporados; pruebas de navegador agregadas para verificarlos con MySQL aislado.
- No se ha desplegado esta rama. No se consideran aprobadas las pruebas de producción de escritura.
