# Encargo para el Agente Backend: API Symfony & Doctrine (evolWars v3 en Raíz)

**Codificación obligatoria:** Todos los archivos generados o modificados deben guardarse en **UTF-8**.
**Idioma de negocio y mensajes de error:** Español.

---

## 1. Misión y Contexto del Repositorio

Actúa como arquitecto Backend responsable de construir la API REST de **evolWars** directamente en la **raíz del repositorio** (la rama actual ya representa la v3).

* **Auditoría obligatoria del código fuente original:** Tienes acceso directo en el repositorio a las carpetas `evolWars_v1` y `evolWars_v2`. Inspecciona sus modelos de datos, reglas de negocio, consultas SQL y lógica de permisos antes de diseñar tus entidades y servicios.
* **Referencias históricas intocables:** Mantén `evolWars_v1` y `evolWars_v2` intactas como carpetas de referencia operativa (servidas en los puertos `8081` y `8082`). No modifiques ningún archivo dentro de ellas ni crees subcarpetas `evolWars_v3`.
* **Puerto principal (`8080`):** El servidor web / reverse proxy del Dev Container debe exponer la aplicación principal en el puerto `8080`, enrutando `/api/*` hacia el backend Symfony y sirviendo el frontend SPA en `/`.
* **Actualización del Dev Container:** Configura **Composer**, extensiones PHP necesarias para **Symfony** y herramientas CLI en el Dev Container.

---

## 2. Arquitectura Symfony, Doctrine y Base de Datos

* **Base de partida (`evolWars_v2` + recuperación de `evolWars_v1`):**
  * Migra la lógica y separación de servicios de `evolWars_v2` transformando el proyecto en una **API REST pura** sin renderizado de vistas en servidor (elimina por completo la capa de *screens* y plantillas PHP legacy).
  * Recupera de `evolWars_v1` toda la funcionalidad de **Wars / Eventos** y **Stats (Estadísticas)** adaptándola al dominio unificado de eventos.
* **Doctrine ORM y Migrations:**
  * Sustituye Liquibase por **Doctrine ORM y Doctrine Migrations**.
  * Genera entidades limpias y migraciones reproducibles en la base de datos nueva, manteniendo aislados los esquemas históricos (`legacy_v1`, `legacy_v2`).
* **Estándar estricto de Fechas (`ISO 8601 + TZ`):**
  * Almacena todas las fechas en base de datos en tipos inequívocos (`DATETIME_IMMUTABLE` en UTC).
  * En la API REST, serializa y acepta **todas las fechas exclusivamente en formato ISO 8601 con zona horaria explícita (`TZ`)**, por ejemplo: `2026-12-15T21:30:00+01:00` o `2026-12-15T20:30:00Z`.

---

## 3. Seguridad, Autenticación (OIDC / JWT) y Usuarios de Prueba

* **Hashing de Contraseñas:** Sustituye los hashes `MD5` heredados por `PasswordHasher` moderno de Symfony (`bcrypt` / `argon2id`).
* **Arquitectura Stateless (OIDC / JWT):**
  * Elimina cualquier gestión manual de sesiones o cookies personalizadas.
  * Implementa autenticación basada exclusivamente en tokens **JWT** (`LexikJWTAuthenticationBundle`) siguiendo estándares **OpenID Connect (OIDC)**.
  * Soporta tanto el login clásico (`POST /api/auth/login` con soporte de token de renovación cuando el cliente solicite "Recordar sesión") como la validación de tokens de identidad externos (**Google Identity / OIDC** en `POST /api/auth/google`).
* **Fixtures y Usuarios de Prueba:**
  * Amplía los fixtures de datos de prueba (siguiendo la convención de que cada usuario de prueba tiene como contraseña su mismo nombre de usuario) para incluir **todos los roles dentro de equipos y squads**:
    * `member`
    * `war-arranger`
    * `admin`
    * `owner`
    * Además de administradores globales (`superadmin`).
  * Mantén las credenciales fuera de logs, capturas o código fuente en producción (usa variables de entorno y fixtures exclusivos de entorno `dev`/`test`).

---

## 4. Jerarquía de Permisos y Reglas de Negocio

Implementa **Symfony Security Voters** que hagan cumplir estrictamente:

1. **Ámbito de roles:** `member`, `war-arranger`, `admin` y `owner`.
2. **Restricción de `war-arranger`:** Solo puede asignarse a nivel de **squad**.
3. **Herencia en equipo:** Los roles `admin` y `owner` de un equipo heredan automáticamente permisos de gestión y organización sobre todos los squads pertenecientes a ese equipo.
4. **Administradores globales:** Acceso completo a todos los recursos.

---

## 5. Dominios Funcionales y Endpoints REST (`CRUD + List` con Filtros)

Todos los recursos deben seguir un diseño REST consistente con operaciones `CRUD` + `List`, soportando **paginación, ordenación y filtrado por query parameters** (incluyendo rangos de fechas en `ISO 8601 + TZ`), además de exponer una especificación **OpenAPI (`/api/doc.json`)** para el equipo Frontend:

1. **Usuarios, Equipos y Squads (de `v2`):**
   * CRUD + List de usuarios, equipos y squads.
   * Gestión de membresías, asignación de roles, invitaciones y bajas.
2. **Avisos / Announcements (de `v2`):**
   * CRUD + List de avisos.
   * Control de lectura individual por usuario, consulta de historial de lectura y acción para restablecer el estado de lectura.
3. **Eventos, Wars y Entrenos Recurrentes (recuperado de `v1` y ampliado):**
   * Unifica las antiguas *Wars* y los nuevos eventos periódicos (ej. entrenamientos) en una entidad/recurso de **Eventos** (`type`: `war`, `training`, `other`).
   * **Mantenimiento completo (CRUD + List):** Creación, edición, cancelación y consulta de eventos futuros y pasados.
   * **Recurrencia:** Soporte para eventos recurrentes (frecuencia semanal/quincenal/mensual, días de la semana, fecha de fin o número de ocurrencias) generando las instancias o expandiéndolas en consultas de calendario por rango `start` / `end` (`ISO 8601 + TZ`).
   * **Convocatorias y Confirmación de Asistencia:** Endpoints para que los miembros confirmen o rechacen asistencia (`confirmed`, `declined`, `tentative`), y para que el `war-arranger` publique la convocatoria definitiva y registre los resultados del encuentro.
   * **Exportación / Sincronización de Calendario (Google Calendar / Outlook):**
     * Endpoint público/firmado por token de usuario para suscripción de calendario en formato estándar **iCalendar (`.ics` / RFC 5545)** (`GET /api/calendar/feed/{userToken}.ics`) compatible con suscripción dinámica en **Google Calendar** y **Microsoft Outlook**.
     * Endpoint para descargar el `.ics` individual de cualquier evento (`GET /api/events/{id}/ics`).
4. **Estadísticas / Stats (recuperado de `v1`):**
   * Endpoints agregados y filtrables para consultar victorias, derrotas, empates, ratios de participación y rendimiento por **usuario**, **squad** y **equipo** a partir de los resultados registrados.

---

## 6. Criterios de Validación Backend

* Ejecuta pruebas automatizadas (PHPUnit) cubriendo autenticación JWT/OIDC, CRUD + List con filtros, expansión de eventos recurrentes, generación `.ics` y pruebas de autorización (`200` vs `403`) verificando cada rol (`member`, `war-arranger`, `admin`, `owner`, `superadmin`).
* Verifica que `evolWars_v1` (`8081`) y `evolWars_v2` (`8082`) siguen intactos y operativos.
