# evolWars

## Pruebas antes de cerrar una tarea

- Si has cambiado código, ejecuta las pruebas aplicables desde el Dev Container antes de dar la tarea por terminada.
- Ejecuta `php -l <archivo>` para cada archivo PHP modificado.
- Si el cambio afecta a los flujos de v1, ejecuta `python3 scripts/check-v1.py` desde la raíz con v1 y PostgreSQL en marcha y las migraciones aplicadas.
- Si el cambio afecta a v2, comprueba el flujo modificado desde su ruta web o API. Si cambian los permisos, prueba un acceso permitido y otro denegado.
- Corrige los fallos causados por el cambio y repite las comprobaciones. Indica en el resumen qué has ejecutado, el resultado y el motivo concreto de cualquier comprobación pendiente.

## Validación visual de v2

- Si el cambio afecta a la interfaz, abre `http://localhost:8082` desde el Dev Container o mediante el puerto reenviado. Usa el navegador disponible o Playwright para recorrer el flujo afectado y revisar la pantalla en escritorio y móvil. Si puedes, adjunta capturas pertinentes.
- Prepara las cuentas locales con `php scripts/create-v2-test-users.php` desde el Dev Container. Usa `test_user_05` para el nivel 5, `test_admin_03` para el nivel 3 y `test_superadmin_00` para el nivel 0. Para permisos de equipos o escuadras, prepara también las pertenencias que requiera el caso.
- Inicia sesión con el formulario habitual. Carga la contraseña directamente desde `/tmp/evolwars-v2-test-users.json` dentro del Dev Container. Evita imprimir credenciales o conservar capturas, trazas o estados de sesión que las contengan.
- Si no hay navegador disponible o el entorno no arranca, indica qué comprobación visual queda pendiente y por qué.
