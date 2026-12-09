# Encargo para el Agente Frontend: SPA Angular 22 & Angular Material (evolWars v3 en Raíz)

**Codificación obligatoria:** Todos los archivos generados o modificados deben guardarse en **UTF-8**.
**Idioma de la interfaz:** Español (semanas empezando en **lunes**).

---

## 1. Misión y Contexto del Repositorio

Actúa como arquitecto Frontend responsable de construir la Single Page Application (SPA) de **evolWars** directamente en la **raíz del repositorio** (la rama actual ya representa la v3), consumiendo la API REST de Symfony en `/api`.

* **Auditoría obligatoria del código y hojas de estilo originales:** Tienes acceso directo en el repositorio a las carpetas `evolWars_v1` y `evolWars_v2` (así como a `evolWars_v3/calendar-demo` si existe como referencia previa antes de limpiar carpetas sobrantes). **Inspecciona directamente sus archivos CSS, plantillas y activos gráficos originales** para extraer la paleta cromática real, jerarquías, tipografías y assets sin inventar colores arbitrarios.
* **Referencias históricas intocables:** No modifiques ningún archivo dentro de `evolWars_v1` (`8081`) ni `evolWars_v2` (`8082`). No crees subcarpetas `evolWars_v3`.
* **Entorno Node / Angular 22:** Actualiza **Node.js** en el Dev Container (o en un contenedor coordinado) a la versión LTS compatible con **Angular 22** y configura el proxy de desarrollo/producción en el puerto `8080`.
* **Stack obligatorio:** **Angular 22** (standalone components, signals, control flow nativo `@if`/`@for`) + TypeScript + **Angular Material**. Prohibido usar PrimeNG, MUI o Bootstrap.

---

## 2. Identidad Visual, Sistema de Temas y Reglas de Diseño

### 2.1. Extracción desde los CSS originales (`v1` + `v2`) y Doble Tema
* **Lee los CSS de `evolWars_v1` y `evolWars_v2`** para extraer los valores exactos de fondos, superficies, tipografía, enlaces, bloques de avisos y cabeceras de tabla.
* **Fusión visual (`v2` base + acentos eclécticos de `v1`):**
  * Toma como estructura base la estética limpia y moderna de **`evolWars_v2`** (cabecera, navegación principal, tarjetas y pie de página).
  * Incorpora los **acentos eclécticos y retro de `evolWars_v1`** donde aportan identidad: especialmente el estilo y color amarillo/dorado característico de `evol` en las cabeceras de la tabla de **Próximos encuentros / Eventos**, los bloques destacados de avisos y los acentos de enlaces/acciones.
* **Generación de Dos Temas en Angular Material (`evol-dark-theme` y `evol-light-theme`):**
  * **Tema Oscuro (por defecto):** Construido fielmente a partir de la paleta oscura extraída de los CSS originales de `v2` y `v1`.
  * **Tema Claro Opuesto (`light`):** Genera su contraparte clara invirtiendo luminancias de fondos y textos para lograr alto contraste y legibilidad, manteniendo intactos los colores de acento de marca (`evol`) extraídos de los CSS originales.
  * Conecta ambos temas al botón **`Cambiar tema`** del menú desplegable de usuario y persiste la elección en `localStorage`.

### 2.2. Estructura de Header y Footer (Fiel a `evolWars_v2`)
* **Header inspirado en `evolWars_v2`:**
  * Barra superior oscura con el logotipo de marca **`evolWARS`** a la izquierda en su estilo visual característico.
  * Navegación principal horizontal limpia en tonos de acento (`Home`, `Eventos / Wars`, `Users`, `Teams`, `Squads`, `Stats`, `Announcements`, `Maestros`), adaptable a menú móvil mediante CSS Grid / Flexbox.
  * En el extremo derecho, botón circular de avatar de usuario que despliega una tarjeta flotante con: nombre de usuario y rol activo, `Editar perfil`, `Cambiar tema` y `Logoff`.
* **Footer inspirado en `evolWars_v2` + Emblema del Pollo con CSS3:**
  * Pie de página centrado de alto contraste con enlace `Volver arriba / Volver al índice`, créditos del proyecto (`Organizador de Wars · evolWARS`) y la **imagen clásica del pollo** recuperada de los activos originales (`v1`/`v2`).
  * **Tratamiento CSS3 del Pollo:** Replica los **bordes redondeados del emblema del pollo exclusivamente mediante CSS3** (`border-radius`, `overflow: hidden`, bordes y sombra suave), evitando recortes rasterizados antiguos.

---

## 3. Autenticación (OIDC / JWT) y Manejo de Fechas (`ISO 8601 + TZ`)

* **Almacenamiento de Tokens y "Recordar sesión":**
  * Guarda por defecto el token JWT en **`sessionStorage`**.
  * Incluye en el formulario de login clásico una casilla **"Recordar sesión"**; solo si el usuario la marca, persiste el token de renovación en `localStorage`.
  * Integra el botón de inicio de sesión con **Google Identity / OIDC** y un interceptor HTTP que adjunte `Authorization: Bearer <token>` y gestione expiraciones `401`.
* **Formato de Fechas:**
  * Envía y recibe todas las fechas hacia/desde la API en formato estricto **ISO 8601 con zona horaria (`TZ`)**.
  * Presenta todas las fechas en pantalla formateadas al **español** de forma clara y natural para el usuario (ej. `mar, 15 dic 2026 · 21:30`).

---

## 4. Pantallas y Funcionalidades Requeridas

### 4.1. Home (Dashboard Principal)
* **Bloque de Avisos (`Announcements`):** Lista de avisos activos con estilo destacado inspirado en `v1`/`v2`, opción de marcar como leído y consulta de historial según permisos.
* **Sección de Eventos / Encuentros (Recuperada de `v1` + Conmutador de Vista):**
  * **Esquina superior derecha de la sección:** Botón conmutador claro para alternar entre **Vista de Listado** y **Vista de Calendario (FullCalendar)**.
  * **En Vista de Listado:**
    * **Próximos encuentros / eventos:** Tabla con la cabecera amarilla característica de `evol` tomada de `v1` (columnas adaptadas al dominio: Tipo de evento, Dificultad/Categoría, Fecha, Rival/Descripción, Servidor/Sala, Mapa, Equipo/Squad, Comentarios y acciones rápidas).
    * **Regla condicional del Pollo en tabla vacía:** Cuando la tabla de **Próximos encuentros** no tenga eventos próximos, muestra centrado en el cuerpo de la tabla el **emblema del pollo con bordes redondeados por CSS3** (replicando el comportamiento visual de `v1`) junto con un mensaje claro. Si hay eventos, el pollo no aparece en la tabla (permaneciendo solo en el footer).
    * **Partidos y eventos anteriores:** Bloque o pestaña desplegable (`Mostrar los partidos jugados`) con el historial de resultados.

### 4.2. FullCalendar con Detalle estilo Google Calendar y Sincronización Externa
* **Librería:** Usa **FullCalendar** (verificando exclusivamente paquetes gratuitos/MIT, locale `es`, inicio de semana en **lunes**).
* **Popover / Modal estilo Google Calendar al pulsar un evento:**
  * Al hacer clic sobre cualquier evento en el calendario, abre una tarjeta flotante o diálogo compacto **al estilo de Google Calendar** (cabecera de color según tipo de evento, título, fecha y hora formateadas en español, recurrencia si aplica, equipo/squad, detalles del encuentro y lista rápida de asistentes confirmados/rechazados).
  * Incluye botones directos dentro de esa tarjeta para **Confirmar / Rechazar asistencia**, **Editar / Eliminar** (si el usuario tiene rol `war-arranger`, `admin`, `owner` o `superadmin`) y acciones de **Calendario Externo**.
* **Añadir, Mantener y Sincronizar con Google Calendar / Outlook:**
  * Desde el detalle del evento y desde la barra de herramientas del calendario, ofrece acciones explícitas para:
    1. **Añadir evento a Google Calendar** (enlace directo pre-rellenado con título, fechas ISO/UTC, descripción y ubicación).
    2. **Añadir evento a Outlook** (enlace directo Outlook Web + descarga de archivo `.ics` individual).
    3. **Sincronizar / Suscribir calendario completo:** Modal con la URL de suscripción **`.ics` (WebCal / iCalendar)** del usuario y guía en 2 pasos para mantener sincronizados todos los eventos y entrenamientos automáticamente tanto en **Google Calendar** como en **Microsoft Outlook**.

### 4.3. Mantenimiento Completo de Eventos, Recurrencia y Confirmación
* **CRUD completo de Eventos (`Wars`, `Entrenos`, `Otros`):**
  * Formulario tematizado con **Angular Material Datepicker** en español (lunes a domingo) y selector compacto de hora y minutos.
  * **Eventos Recurrentes:** Controles para configurar eventos periódicos (como entrenamientos semanales), eligiendo frecuencia, días de la semana y fecha de finalización, con opción de editar/cancelar una ocurrencia puntual o toda la serie.
* **Confirmación de Asistencia y Resultados:**
  * Flujo sencillo para que los jugadores confirmen o rechacen convocatoria, y vistas de gestión para que el `war-arranger` cierre convocatorias e introduzca resultados.

### 4.4. Módulos de Gestión (`Users`, `Teams`, `Squads`, `Stats`, `Announcements`)
* Vistas completas conectadas a los endpoints CRUD + List con filtros para administración de usuarios, equipos, squads (asignación de roles `member`, `war-arranger`, `admin`, `owner`), avisos y panel de **Stats** (estadísticas por jugador, squad y equipo).

---

## 5. Criterios de Validación Frontend

* Verifica que el build de producción (`ng build`) finaliza sin errores ni warnings críticos.
* Valida visualmente en navegador real (Playwright) sobre `http://localhost:8080` en escritorio y móvil:
  * Cambio fluido entre **tema oscuro** y **tema claro opuesto**.
  * Presencia del pollo redondeado por CSS3 en el footer y aparición condicional en la tabla de próximos eventos únicamente cuando está vacía.
  * Funcionamiento del conmutador a **FullCalendar**, tarjeta de detalle estilo Google Calendar y enlaces/modal de sincronización con Google Calendar y Outlook.
  * Ausencia de errores en consola o peticiones fallidas.
