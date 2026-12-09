# evolWars

## Alcance y comunicación

- Responde en castellano de España. Si la petición es solo una consulta, contesta sin modificar archivos.
- Conserva v1 como referencia histórica operativa. Trabaja sobre v2 cuando la tarea afecte a sus funcionalidades actuales.
- Si se inicia v3, desarróllala en una carpeta nueva. El puerto `8080` está reservado para ella. Node.js está disponible en el entorno. La elección de Angular o de un backend Node queda abierta.
- Si la documentación y el código discrepan, comprueba el comportamiento en las rutas y migraciones vigentes antes de aplicar una instrucción.

## Entorno y datos

- Usa el Dev Container existente con PHP 8.3, PostgreSQL 17 y Liquibase. v1 escucha en `8081` y v2 en `8082`.
- Mantén separados los esquemas `legacy_v1` y `legacy_v2`. Cualifica las tablas con el esquema cuando haya ambigüedad, especialmente `ew_users`.
- Añade los cambios de base de datos mediante nuevos *changesets* de Liquibase. Conserva intactos el volcado original y los *changesets* ya aplicados.
- Preserva los datos históricos de v1, incluidos los registros con referencias incompletas. Deja como desconocidos los valores que el volcado no permite recuperar. Para trasladar usuarios a v2, define primero la correspondencia de niveles, equipos, rangos y escuadras.

## Desarrollo de v2

- Reutiliza el router y sus mapas de rutas web y API. Mantén la preparación de datos en `logic/`, las vistas en `screen/` y los modelos y DAO en `bd/`. Conserva los alias de las URL antiguas.
- Usa PDO con consultas parametrizadas. Mantén el acceso a datos en los DAO y reutiliza la conexión compartida por petición. Para cambios ordinarios, sigue con esta estructura. La adopción de Laravel, Symfony o Doctrine sigue siendo una decisión pendiente.
- Reutiliza Bootstrap y Bootstrap Icons locales. Usa JavaScript nativo y respeta la preferencia de tema claro u oscuro.
- Conserva los flujos de autenticación. La web usa sesión PHP y cookie para «recordarme». La API usa tokens Bearer con renovación.
- Aplica los permisos por ámbito. Los roles son `member`, `war-arranger`, `admin` y `owner`. El rol `war-arranger` solo se asigna en escuadras. Los administradores y propietarios de equipo heredan sus permisos en las escuadras del equipo. Los niveles administrativos globales tienen acceso a todos los ámbitos.
- Conserva la confirmación individual de asistencia en los eventos de escuadra y el estado de lectura por usuario y su historial en los avisos.

## Pruebas antes de cerrar una tarea

- Si has cambiado código, ejecuta las pruebas aplicables desde el Dev Container antes de dar la tarea por terminada.
- Ejecuta `php -l <archivo>` para cada archivo PHP modificado.
- Si el cambio afecta a los flujos de v1, ejecuta `python3 scripts/check-v1.py` desde la raíz con v1 y PostgreSQL en marcha y las migraciones aplicadas.
- Si el cambio afecta a v2, comprueba el flujo modificado desde su ruta web o API. Si cambian los permisos, prueba un acceso permitido y otro denegado.
- Si el cambio afecta a los datos, comprueba el efecto sobre los registros existentes.
- Corrige los fallos causados por el cambio y repite las comprobaciones. Indica en el resumen qué has ejecutado, el resultado y el motivo concreto de cualquier comprobación pendiente.

## Validación visual de v2

- Si el cambio afecta a la interfaz, abre `http://localhost:8082` desde el Dev Container o mediante el puerto reenviado. Usa el navegador disponible o Playwright para recorrer el flujo afectado y revisar la pantalla en escritorio y móvil. Si puedes, adjunta capturas pertinentes.
- Prepara las cuentas locales con `php scripts/create-v2-test-users.php` desde el Dev Container. Usa `test_user_05` para el nivel 5, `test_admin_03` para el nivel 3 y `test_superadmin_00` para el nivel 0. Para permisos de equipos o escuadras, prepara también las pertenencias que requiera el caso.
- Inicia sesión con el formulario habitual. Carga la contraseña directamente desde `/tmp/evolwars-v2-test-users.json` dentro del Dev Container. Evita imprimir credenciales o conservar capturas, trazas o estados de sesión que las contengan.
- Si no hay navegador disponible o el entorno no arranca, indica qué comprobación visual queda pendiente y por qué.
