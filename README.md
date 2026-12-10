# evolWars: entorno de recuperación

## Abrir el entorno

Requisitos en el host: Docker con Compose y VS Code con **Dev Containers**
(`ms-vscode-remote.remote-containers`). Ejecuta **Dev Containers: Reopen in Container**.

El arranque espera a PostgreSQL y aplica Liquibase antes de abrir el contenedor PHP.
La primera construcción descarga las imágenes y compila las extensiones PHP.

- PHP 8.6 CLI, Symfony 8.2, Composer, PDO PostgreSQL, pgsql, intl, mbstring,
  Xdebug 3.6.0alpha1 y cliente `psql`.
- PostgreSQL 17 en un servicio separado con volumen persistente.
- Liquibase 4.31.1 en un servicio que termina después de migrar.
- Extensiones dentro del contenedor: Intelephense, PHP Debug, PostgreSQL de
  Microsoft (`ms-ossdata.vscode-pgsql`), Containers
  (`ms-azuretools.vscode-containers`), XML, YAML y EditorConfig.
- Feature `docker-outside-of-docker`: CLI Docker y Compose dentro del devcontainer,
  conectados al daemon del host; no arranca un segundo daemon Docker.
- Las carpetas originales [v1](evolWars_v1/) y [v2](evolWars_v2/) están montadas
  como **solo lectura**; VS Code también las marca como tales.

## Base de datos

Conexión **desde el devcontainer** (extensión PostgreSQL o `psql`):

| Campo | Valor |
| --- | --- |
| Host | `postgres` |
| Puerto | `5432` |
| Base | `evolwars` |
| Usuario | `evolwars` |
| Contraseña local | `evolwars_dev` |
| SSL | Desactivado en este entorno local |

`psql` ya recibe estas variables del entorno. Desde el host, VS Code reenvía
`postgres:5432` a localhost; consulta el puerto asignado en la pestaña **Ports**.
No se publica PostgreSQL en todas las interfaces del host.

```sql
SELECT * FROM legacy_v1.ew_war ORDER BY fecha DESC;
SELECT * FROM legacy_v2.ew_users;
```

Los esquemas son independientes porque ambas versiones llaman `ew_users` a tablas
con columnas incompatibles. No se configura un `search_path` global ambiguo.

### Migraciones

El [changelog](db/changelog/db.changelog.xml) aplica, en orden:

1. Las seis tablas del volcado v1 convertido a PostgreSQL.
2. Sus 703 registros históricos, incluidos los usuarios originales.
3. El esquema v2 reconstruido de los DAOs y modelos, sin datos inventados.

Los detalles y las limitaciones están en [la documentación de migración](docs/database-migration.md).
Liquibase registra los cambios en `public.databasechangelog`. Los cambios futuros
se añaden como nuevos changesets; no se editan los ya aplicados.

Desde el **host**, para aplicar nuevas migraciones:

```bash
docker compose -f .devcontainer/compose.yaml run --rm migrations update
```

Para ver los servicios:

```bash
docker compose -f .devcontainer/compose.yaml ps -a
```

Al cerrar el devcontainer se detienen los servicios; el volumen conserva los datos.

## Estado de las aplicaciones antiguas

La v1 tiene una adaptación mínima a PHP 8.3 y PostgreSQL conservando sus
pantallas. [La conexión](evolWars_v1/conexion.php) usa `PG*` y el esquema
`legacy_v1`; [el puente de compatibilidad](evolWars_v1/legacy_db.php) mantiene
las llamadas de datos originales. La migración `004-v1-runtime` añade los campos
que usan las pantallas posteriores al volcado; las estadísticas históricas por
mitad quedan vacías porque solo se recuperaron totales. Los selectores de equipos
y rangos se obtienen de los usuarios existentes. No se crea la tabla de respaldo
`ew_stats2`, ausente del volcado.

Con el servidor v1 y las migraciones arrancados, ejecuta desde el devcontainer:

```bash
python3 scripts/check-v1.py
```

[La comprobación](scripts/check-v1.py) recorre login, pantallas, confirmación,
convocatorias, resultados, estadísticas y edición/borrado con registros temporales
que elimina al terminar. No comprueba la entrega de correo externo.

La v2 tiene una adaptación mínima a PHP 8.3 y PostgreSQL: carga de clases,
login, sesión, cookie «recordarme» y altas de usuarios, equipos y squads.
La conexión usa las variables `PG*` del entorno y exclusivamente `legacy_v2`.
Se conservan las pantallas y el protocolo de contraseñas original.
El selector de rangos está desactivado porque no existe la tabla `ew_rango`;
las funciones originales sin implementar (listados, bajas y edición completa)
siguen pendientes.

La base v2 se reconstruyó sin usuarios. Para crear una cuenta administradora,
ejecuta desde la raíz del repositorio dentro del devcontainer:

```bash
php scripts/create-v2-user.php admin
```

[El script](scripts/create-v2-user.php) solicita una contraseña sin mostrarla
(1–15 caracteres, límite del formulario antiguo). No crea claves por defecto
ni modifica cuentas existentes. Después accede a <http://localhost:8082>.

Los servidores de referencia arrancan automáticamente con el contenedor:

- v1: <http://localhost:8081>
- v2: <http://localhost:8082>

PHP escucha en `0.0.0.0` en ambos puertos mediante
[el script de arranque](.devcontainer/start-php.sh). `php.ini` configura el
intérprete y Xdebug; no controla la interfaz HTTP del servidor CLI.
VS Code reenvía estos puertos hacia Windows. No es necesario publicar puertos en
Compose para acceder mediante Dev Containers. En **Ports** deben aparecer 8081 y
8082 con dirección local `localhost`; usa **Open in Browser** desde esa pestaña.
Si Docker está en un host remoto, `localhost` en Windows depende de ese reenvío.

Después de cambiar features o extensiones ejecuta **Dev Containers: Rebuild
Container**. La extensión PostgreSQL ya estaba declarada; reconstruir permite
que VS Code la instale dentro del nuevo entorno. Puedes comprobar su destino en
**Extensions → Installed in Dev Container** y ejecutar `docker version` y
`docker compose version` desde su terminal.

Xdebug escucha en 9003 y se activa con `XDEBUG_TRIGGER=1`.

La reconstrucción futura se desarrollará en carpetas nuevas. Las correcciones
de compatibilidad de v2 se aplican sobre sus fuentes originales. Node.js 24
y npm se utilizan para la SPA de v3.

## Memoria

PHP tiene un límite de contenedor de 768 MiB; PostgreSQL 384 MiB; Liquibase
512 MiB y heap Java de 256 MiB. Liquibase termina después de migrar.
Estos límites no garantizan un consumo total inferior a 2 GB: VS Code, extensiones,
Docker y la construcción de imágenes también requieren memoria.


## Codex: login desde el navegador de Windows

La extensión `openai.chatgpt` se instala dentro del devcontainer. El retorno OAuth
usa `http://localhost:1455/auth/callback`: el puerto **1455** está incluido en
`forwardPorts`, con `requireLocalPort: true` para evitar que VS Code elija otro
puerto local silenciosamente. También se reenvía **1457**, usado como alternativa
por versiones recientes de Codex si 1455 está ocupado. No se publican en Compose;
usan el túnel de VS Code. El puerto del callback debe coincidir con el indicado
en la URL de autorización de esa sesión.

1. Ejecuta **Dev Containers: Rebuild Container** para instalar las nuevas features
   y extensiones.
2. En **Ports**, comprueba que 1455 apunta exactamente a `localhost:1455`.
   Si está ocupado por otra ventana/contenedor, detén su reenvío antes del login.
3. En Codex, selecciona **Sign in with ChatGPT** y completa el flujo en Windows.
   El listener solo existe mientras hay un login en curso; un error al abrir
   1455 fuera del login no significa que el reenvío esté roto.

El puerto 9003 de Xdebug no necesita reenviarse a Windows: PHP y la extensión
PHP Debug se ejecutan juntos dentro del devcontainer.

### Herramientas incluidas

| Tipo | Herramientas | Uso |
| --- | --- | --- |
| Extensiones PHP | Intelephense, PHP Debug | Análisis y depuración |
| Base de datos | PostgreSQL de Microsoft | Consultas y exploración |
| Contenedores | Containers de Microsoft | Inspeccionar imágenes, servicios y logs |
| Asistencia | Codex (`openai.chatgpt`) | Agente dentro del contenedor |
| API | REST Client | Peticiones HTTP desde archivos `.http` |
| Git | Git Graph | Historial y ramas |
| Configuración | XML, YAML, EditorConfig, Markdownlint, ShellCheck | Changelogs, Compose, documentos y scripts |
| Features | Docker outside of Docker, common-utils, GitHub CLI, Node.js 24 | CLI de Docker/Compose, utilidades, `gh`, Node y npm |

ShellCheck también se instala como ejecutable en la imagen PHP. Estas features
aportan herramientas; no arrancan servicios Node ni un segundo daemon Docker.

En **Windows** se recomienda Dev Containers; Remote WSL o Remote SSH según cómo
se acceda a este repositorio. Sus recomendaciones están en
[extensions.json](.vscode/extensions.json); no sustituyen las extensiones del
contenedor. Los plugins de Codex que conectan cuentas externas se configuran
por usuario y no se instalan ni autentican desde este repositorio.

Referencias: [autenticación de Codex](https://developers.openai.com/codex/auth/),
[puerto de retorno en el código oficial](https://github.com/openai/codex/blob/main/codex-rs/login/src/server.rs),
[features oficiales](https://github.com/devcontainers/features).

### Rutas de v2

El puerto 8082 arranca con el [router de v2](evolWars_v2/router.php). Para
arrancarlo manualmente, ejecuta desde la raíz del repositorio:

```bash
cd evolWars_v2
php -S localhost:8082 -t . router.php
```

Las pantallas usan rutas como `/home`, `/users/list` y `/announcements/list`.
El router despacha desde los mapas de [web](evolWars_v2/includes/routing/web-routes.php)
y [API](evolWars_v2/includes/routing/api-routes.php). Cada ruta indica el método,
el acceso, la lógica que prepara los datos y la vista cuando corresponde. Los
[alias](evolWars_v2/includes/routing/aliases.php) conservan las URLs antiguas.
Los modelos, el conversor y los DAO viven en [bd/](evolWars_v2/bd/).

#### API y sesión

Configura `EVOLWARS_JWT_SECRET` en el proceso PHP con un secreto aleatorio
de al menos 32 caracteres. En desarrollo local se puede generar con
`openssl rand -hex 32`. Usa HTTPS cuando el servicio salga del equipo local.

- `POST /api/auth/login` con JSON `{"username":"usuario","password":"contraseña"}`
  devuelve `access_token`, `refresh_token` y sus caducidades Unix.
- `GET /api/auth/me` acepta `Authorization: Bearer <access_token>` sin cookies.
  Las operaciones `POST /api/users`, `/api/users/update`, `/api/squads` y
  `/api/teams` aceptan ese mismo encabezado y conservan sus campos de formulario.
- `POST /api/auth/refresh` recibe JSON `{"refresh_token":"…"}`. El token de
  acceso dura 15 minutos. La sesión de tokens vence a los siete días del login.
- El login web acepta el formulario habitual y usa una sesión PHP. La opción de
  recordar la cuenta permite recuperar esa sesión mediante la cookie.

Para activar el acceso de depuración, arranca el servidor PHP integrado con
`EVOLWARS_DEBUG_USER` igual al nombre de una cuenta activa de nivel 0 o 3 y
`EVOLWARS_DEBUG_KEY` igual a un secreto aleatorio de al menos 32 caracteres.
Envía el encabezado `X-EvolWars-Debug` con ese secreto desde loopback. La
respuesta crea una sesión web para esa cuenta. El modo queda desactivado sin
esas variables.

#### Equipos, escuadras y eventos

La asignación de usuarios se gestiona en la ficha de cada equipo o escuadra.
Cada ámbito tiene su propio rol. Los roles del catálogo de permisos son
`member`, `war-arranger`, `admin` y `owner`. El rol `war-arranger` solo se
puede asignar en escuadras. Los administradores y propietarios de equipo
heredan sus permisos en las escuadras del equipo. Los niveles administrativos
globales tienen acceso a todos los ámbitos.

Las escuadras disponen de eventos con confirmación individual. Un miembro
puede confirmar o rechazar su asistencia, y un war-arranger puede publicar
eventos. La [migración 009](db/changelog/009-v2-memberships.sql) recupera las
asignaciones antiguas de escuadra como rol `member`.

El tema de v2 usa Bootstrap y Bootstrap Icons locales. El selector bajo el
menú del perfil guarda la preferencia claro u oscuro en el navegador.

## evolWars v3: SPA Angular

El Dev Container ya instala Node.js 24 LTS. Se necesita al menos Node 24.15
para Angular 22. Si el contenedor todavía ejecuta el servidor PHP antiguo en
8080, reconstruye el Dev Container para liberar ese puerto para Angular.

Desde la raíz, con la API Symfony configurada y migrada:

```bash
npm ci
npm start
```

Abre <http://localhost:8080>. El proxy de desarrollo reenvía `/api` a
`http://127.0.0.1:8083`; si Symfony está en otro origen, define
`EVOLWARS_API_ORIGIN` antes de arrancar. La API publica el contrato en
[`/api/doc.json`](http://localhost:8080/api/doc.json).

Para servir la compilación de producción con el mismo proxy:

```bash
npm run build
npm run serve
```

Usa solo uno de los dos servidores en 8080. Para habilitar Google Identity,
configura el ID de cliente público en [config.json](public/config.json), el
mismo ID en Symfony y el origen de la SPA entre los orígenes autorizados en
Google. No incluyas secretos en la configuración pública.

Los enlaces de suscripción deben apuntar a un origen HTTPS accesible desde
Google Calendar u Outlook. Una URL emitida en `localhost` sirve para validar
el feed localmente, pero los proveedores externos no pueden acceder a ella.

### Suite visual y funcional con Playwright

La suite E2E usa Playwright Test con TypeScript en Microsoft Edge (`msedge`) y
Firefox. Requiere un usuario superadministrador dedicado al entorno de pruebas
y datos de desarrollo aislados; no uses cuentas ni bases de datos reales.

```bash
npm ci
npm run test:e2e:install
npm run test:mcp:install
npm run test:e2e:types
E2E_USERNAME=usuario_e2e E2E_PASSWORD=clave_e2e npm run test:e2e
```

El proyecto debe tener la API y PostgreSQL iniciados, y la SPA accesible en
`http://localhost:8080`. Para ejecutar un navegador concreto usa
`npm run test:e2e:edge` o `npm run test:e2e:firefox`; para abrir el último
informe, usa `npm run test:e2e:report`. Playwright conserva capturas, vídeos,
trazas y el informe HTML en `artifacts/ui-evidence/`.

El servidor oficial Playwright MCP queda configurado para Edge y Firefox en
`.vscode/mcp.json`. Úsalo desde la integración MCP del editor para explorar
rutas, inspeccionar elementos y diagnosticar cambios antes y después de
editarlos. Para inspección por terminal se puede arrancar con
`npx @playwright/mcp@0.0.86 --browser msedge --headless --isolated` o cambiar
`msedge` por `firefox`. Los artifacts de ejecución están excluidos de Git;
las referencias visuales estables están en `tests/e2e/visual/` y se actualizan
solo tras revisar las diferencias y confirmar que son intencionadas.

La emulación de densidad de píxeles se mide por separado (DPR 1, 1.25 y 2).
En los navegadores headless de este contenedor, el atajo `Control+-` no cambia
el zoom real de la ventana y el escalado del sistema operativo no está
disponible; la suite registra esta limitación y comprueba por separado los
anchos CSS responsive. Para validar zoom de interfaz real del navegador o
escalado del escritorio, repite la inspección MCP en un navegador con ventana
visible y el escalado configurado en el sistema.
