# Resultado · evolWars v3

## Backend · API Symfony

La API REST de evolWars v3 vive en la raíz del repositorio. Se ha actualizado a PHP 8.6.0 y Symfony 8.2.0, las últimas versiones estables disponibles a 9 de diciembre de 2026. Usa Doctrine ORM y Doctrine Migrations sobre una base PostgreSQL independiente, `evolwars_v3`. Liquibase se conserva únicamente para preparar los esquemas históricos de v1 y v2. No se han importado cuentas ni registros históricos.

Versiones verificadas en el Dev Container. [PHP 8.6.0](https://www.php.net/releases/) · [Symfony 8.2.0](https://symfony.com/releases/8.2)

### Funcionalidad entregada

- **Autenticación:** JWT sin sesiones ni cookies, hashing moderno de Symfony, renovación opcional y rotatoria al recordar la sesión y validación de tokens OIDC de Google para cuentas vinculadas por su identificador de Google.
- **Permisos:** usuarios, equipos y escuadras con membresías, invitaciones y bajas. `war-arranger` solo se asigna en escuadras; los administradores y propietarios de equipo heredan permisos sobre sus escuadras. Los administradores globales pueden acceder a todos los ámbitos.
- **Avisos:** creación, edición, consulta y baja; lectura individual, ocultación, restablecimiento e historial con identificadores de lector y actor.
- **Eventos y estadísticas:** wars, entrenamientos y otros eventos; series semanales, quincenales y mensuales; convocatoria, respuesta individual y resultados por jugador. Estadísticas filtrables por usuario, escuadra y equipo.
- **Calendario:** descarga individual en iCalendar y feed personal revocable. La API acepta fechas ISO 8601 con zona horaria explícita y las devuelve en UTC.
- **Listados REST:** paginación, ordenación y filtros, incluidos rangos de fechas donde corresponde.

### OpenAPI y Swagger UI

| URL local | Uso |
| --- | --- |
| [Swagger UI](http://localhost:8080/api/doc) | Consultar y probar operaciones desde el navegador. |
| [OpenAPI JSON](http://localhost:8080/api/doc.json) | Contrato de la API para integrar clientes. |
| [SPA](http://localhost:8080/) | Aplicación Angular; no carga ni empaqueta Swagger UI. |

Swagger UI se sirve directamente desde Symfony. Sus archivos se instalan con `npm ci`, sin usar un CDN. Para probar una operación protegida, ejecuta `POST /auth/login` desde Swagger y pega únicamente el `accessToken` en **Authorize**. El token no se conserva al recargar la página.

El [arranque y las pruebas de la API](docs/api-v3.md) detallan la configuración, las migraciones, las cuentas de prueba y el proxy local. La SPA y la API se acceden a través del puerto 8080; el backend Symfony escucha internamente en 8083.

### Validación del backend

- **PHPUnit:** 8 pruebas y 222 aserciones correctas, incluida autenticación JWT/OIDC, permisos permitidos y denegados por rol, CRUD, filtros, recurrencia e iCalendar.
- **Base de datos y código:** migraciones verificadas desde una base vacía, esquema Doctrine validado y comprobación de sintaxis PHP superada.
- **Interfaz:** compilación de Angular correcta. Swagger verificado con Playwright en escritorio y móvil; al ejecutar una ruta protegida sin token devolvió `401`, como corresponde.
- **Referencias:** v1 en 8081 superó [check-v1.py](scripts/check-v1.py). En v2, puerto 8082, funcionaron el inicio de sesión y el acceso a la página principal con los tres niveles de prueba.

## Frontend · SPA Angular

La SPA vive en la raíz y consume la API Symfony en el mismo origen, bajo `/api`. Usa Angular 22 y Angular Material, componentes standalone, signals y control flow nativo. FullCalendar utiliza únicamente paquetes MIT. La interfaz está en español, las semanas empiezan en lunes y el tema oscuro es el predeterminado; la preferencia de tema se conserva en el navegador.

- **Inicio:** avisos activos con marcado de lectura, próximos encuentros con cabecera dorada de v1 e historial desplegable. El pollo original, redondeado mediante CSS, se muestra siempre en el pie y solo aparece en la tabla si está vacía.
- **Eventos y calendario:** cambio entre listado y calendario, detalle con asistencia y acciones según el rol, alta de eventos recurrentes, edición y cancelación de ocurrencias, publicación de convocatorias y registro de resultados. Incluye enlaces a Google Calendar y Outlook, descarga individual en iCalendar y generación de la URL privada de suscripción.
- **Gestión:** usuarios, equipos, escuadras, membresías, invitaciones, avisos y estadísticas. Desde el menú de usuario se puede editar el perfil, cambiar de tema y cerrar sesión.
- **Sesión:** el JWT de acceso se guarda en `sessionStorage`; el token de renovación solo se persiste en `localStorage` si se marca «Recordar sesión». El interceptor adjunta el token Bearer y gestiona la renovación tras un `401`.

El [arranque de la SPA](README.md#evolwars-v3-spa-angular) recoge los comandos de desarrollo y producción, el proxy del puerto 8080 y la configuración de Google Identity.

### Validación del frontend

- **Producción:** `ng build` terminó sin errores ni avisos con Node.js 24 LTS. Se comprobaron los proxies de desarrollo y producción contra el OpenAPI real.
- **Playwright contra Symfony:** en escritorio y móvil se verificaron los temas, el pollo condicional, el calendario y el selector de fechas con lunes como primer día. También se probaron la creación de una serie semanal, la confirmación de asistencia, los enlaces externos, la descarga `.ics` y la respuesta del feed. Las capturas de escritorio y móvil quedaron adjuntas a la sesión.
- **Gestión y permisos:** se verificaron alta y baja de equipos y avisos, lectura e historial, consulta de estadísticas, renovación tras un `401` provocado y denegación esperada con `403`. Los flujos ordinarios comprobados no registraron errores de consola ni peticiones fallidas.

### Límites funcionales actuales

- La API permite publicar una serie completa y editar o cancelar ocurrencias individuales, pero no editar ni cancelar la serie entera en una sola operación.
- Publicar la convocatoria definitiva permite fijar la alineación, pero no bloquea nuevas respuestas de asistencia.
- Maestros enlaza a los catálogos existentes de usuarios, equipos y escuadras; no dispone de un endpoint propio.

## Validaciones externas pendientes

- **Google OIDC real:** la validación automatizada usó claves de prueba. Falta comprobar el flujo con un cliente de Google configurado.
- **Suscripción externa:** el feed iCalendar se verificó localmente. Para comprobar la suscripción desde Google Calendar y Outlook hace falta una URL HTTPS accesible desde Internet.

La implementación de backend y frontend no editó las referencias históricas. El árbol de trabajo contiene cambios concurrentes en el [GIF de v1](evolWars_v1/img/pollo.gif) y el [GIF de v2](evolWars_v2/images/pollo.gif), que se dejaron tal cual.
