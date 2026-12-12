# evolWars v3 · API

El backend Symfony vive en la raíz y no renderiza pantallas. El contrato REST es
[OpenAPI](http://localhost:8080/api/doc.json). Con `npm ci`, [Swagger UI](http://localhost:8080/api/doc) permite
consultar y probar los endpoints. Para una ruta protegida, usa «Authorize» con
el `accessToken` devuelto por el login; Swagger no lo persiste al recargar. El Dev Container sirve la SPA
compilada en el puerto 8080 y procesa las peticiones `/api/*` en Symfony. Las
referencias PHP escuchan en 8081 (v1) y 8082 (v2).

## Arranque y pruebas

La tarea de configuración del Dev Container ejecuta
`bash .devcontainer/setup-v3.sh`: instala Composer, crea `evolwars_v3`, genera
claves RSA y ejecuta las migraciones. Por defecto, deja la configuración y las
claves en `~/.config/evolwars/`. Fuera del Dev Container se puede proporcionar un
archivo mediante `EVOLWARS_ENV_FILE` o las variables de entorno de
[.env.example](../.env.example). La SPA se sirve desde `dist/evolwars/browser`
con `npm run build` y `npm run serve`. Para desarrollo, `npm start` usa el mismo
puerto y reenvía `/api` al backend privado en 8083.

En producción, usa `APP_ENV=prod`, una base independiente, HTTPS y claves
privadas fuera del directorio web. Para crear la primera cuenta administrativa,
ejecuta `php bin/console evolwars:create-admin <usuario> <correo>`. La
contraseña se solicita de forma oculta. El proceso de base de datos de v3 no
utiliza Liquibase: se conserva únicamente para preparar los esquemas históricos.

Para preparar cuentas locales de v3, ejecuta `php bin/console evolwars:fixtures`
en `dev` o `test`. Las cuentas usan como contraseña su nombre de usuario. Para
las pruebas automatizadas, configura `DATABASE_URL` con una base desechable cuyo
nombre termine en `_test` y ejecuta:

```bash
export APP_ENV=test
php bin/console doctrine:database:create --if-not-exists --no-interaction
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console evolwars:fixtures
vendor/bin/phpunit
```

## Integración

- Las fechas de entrada necesitan un desplazamiento explícito o `Z`. La API
  devuelve UTC y conserva hasta seis decimales. Los rangos son semiabiertos; en
  el calendario se incluyen los eventos que solapan el rango.
- El login devuelve un JWT de acceso de 15 minutos. `remember: true` añade un
  token de renovación que se rota en cada uso y caduca como máximo a los 30
  días. `POST /api/auth/logout` lo revoca; un JWT de acceso activo caduca por
  su propio TTL. Google se habilita con `GOOGLE_CLIENT_ID`; un administrador
  vincula la cuenta mediante `googleSubject`. No se vinculan cuentas por correo.
- Para una serie se envía `recurrence` con `frequency`, `weekdays` (lunes = 1),
  `count` o `until` cuando tenga fin, y opcionalmente `timeZone` (p. ej. `Europe/Madrid` para
  mantener la hora local al cambiar el horario). Las ocurrencias se crean en
  una sola transacción, tienen ID propio y se pueden editar por separado.
  Las series con fin se limitan a cinco años y 260 ocurrencias. En series mensuales se
  conserva el día del mes o, con `weekdays`, su posición semanal en el mes.
- Un evento nace como borrador. El organizador publica la convocatoria mediante
  `POST /api/events/{id}/publish`, opcionalmente para toda la serie, y puede
  fijar los usuarios seleccionados con `lineup`. Borrar un evento publicado lo
  cancela para que el cambio se propague al calendario. Una war publicada y
  finalizada puede recibir un resultado con rondas y estadísticas por jugador.
- `POST /api/calendar/token` devuelve una ruta de suscripción revocable. Para
  Google Calendar u Outlook, resuélvela contra una URL HTTPS accesible desde
  Internet. El feed muestra eventos publicados y cancelados de las escuadras
  accesibles; la descarga individual usa autenticación Bearer. Tratar la URL
  de suscripción como una credencial.
- `participationRatio` es la proporción de plazas de la convocatoria
  definitiva que figuran en los resultados de wars registradas.
  `confirmationRatio` mide confirmaciones entre todas las respuestas.
  Un denominador vacío produce `null`.
- Las bajas de usuario conservan sus resultados y auditoría. El historial de
  un aviso registra cada lectura y restablecimiento; ocultarlo no equivale a
  restablecer la lectura.

## Correspondencia con las referencias

La implementación parte de las reglas de pertenencia de v2, de sus
confirmaciones por persona y de su historial de lecturas. El modelo añade a los
eventos el rival, mapa, servidor, dificultad, convocatoria, rondas y
frags/bajas (incluido el desglose por mitades) presentes en las wars de v1.
La carga histórica de v1 se ejecuta con el comando de importación
descrito más abajo. Las referencias siguen utilizando sus propios datos.

## Teams independientes y conversiones

Un team independiente puede organizar sus propios eventos enviando
`teamId` en la creación. Para un team con squads, la creación usa
`squadId`. El detalle del team indica si funciona de forma independiente
y si tiene eventos propios.

Un propietario puede convertir un team independiente mediante
`POST /api/teams/{id}/convert-to-squad`. Por defecto, se crea el squad dentro
del propio team, que pasa a gestionar squads. El cuerpo puede indicar el
nombre del nuevo squad y el ID de otro team de destino del que también sea
propietario. La operación devuelve 409 si se indica un squad existente o si
el team de destino tiene eventos propios. En la conversión dentro del propio
team, sus administradores y propietarios conservan sus permisos de gestión.

`POST /api/squads/{id}/convert-to-team` convierte un squad en un team
independiente. El nombre puede identificar al team original cuando queda
un único squad y su reutilización conserva el ámbito de los permisos.
También se puede usar un nombre nuevo. Se conservan los ID de los eventos,
sus convocatorias, respuestas y resultados. El rol `war-arranger` también
se admite en los teams independientes.

## Maestros y preferencias

Los maestros se consultan en `GET /api/catalog`. La modificación requiere
el rol superadmin. Los juegos se asignan al team con `gameIds` y los
servidores se asignan al team o al squad con `serverIds`. El squad dispone
de sus propios servidores y los del team. El editor pide configurar los
juegos de los teams anteriores antes de crear eventos con los maestros.

El evento valida `gameId`, `eventTypeId` y, cuando se seleccionan,
`mapId` y `serverId`. El historial anterior conserva sus datos.
El catálogo inicial de mapas cubre la distribución de
[Counter-Strike: Source](https://steamdb.info/depot/241/) e incluye una
selección de mapas de
[Counter-Strike: Global Offensive](https://store.steampowered.com/news/posts/?appids=730&enddate=1682382786&feed=steam_community_announcements)
y [Counter-Strike 2](https://steamdb.info/depot/2347770/). Los
superadministradores pueden ampliar el catálogo según las rotaciones.

En `recurrence`, `interval` indica el número de semanas o meses entre
repeticiones. Si se omiten `until` y `count`, la serie queda abierta y
las ocurrencias se guardan al consultar un intervalo de calendario.
Cada consulta puede abarcar hasta cinco años. Cada ocurrencia conserva
su identificador al volver a consultar el intervalo.

El usuario guarda `settings.theme` y `settings.density` con
`PATCH /api/users/{id}` sobre su propio perfil. El inicio de sesión y
`GET /api/auth/me` devuelven estas preferencias.

Los administradores globales pueden crear avisos generales o de team.
Los propietarios pueden crear avisos para sus propios teams. Las personas
del team y de sus squads pueden leer los avisos de ese team.

## Perfil e historial de versiones

El perfil usa `displayName` para el nickname. Los datos personales se
devuelven al propio usuario y a quienes pueden gestionar su cuenta.
`birthDate` es una fecha civil con formato `AAAA-MM-DD`. Para cambiar una
contraseña propia que ya existe, envía `currentPassword` junto con
`password`. Los cambios de nivel se validan en la API.

`GET /api/changelog` devuelve públicamente `version` y `markdown`.
La versión se obtiene del primer encabezado `## [x.y.z]` de
[CHANGELOG.md](../CHANGELOG.md). Angular usa esos datos para el enlace
del pie y el historial de versiones.

## Carga de datos históricos y de demostración

Ejecuta estos comandos desde el Dev Container:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console evolwars:import:v1
php bin/console evolwars:demo seed
```

La importación toma una instantánea de solo lectura de `legacy_v1` en la
base `evolwars_legacy`. Puedes indicar otra base histórica del mismo
servidor con `--source-db`. Tanto la importación como la generación demo
son transaccionales y pueden repetirse sin duplicar registros.

El histórico queda bajo **natural-evolUTION**. Los grupos A, B y DOD se
convierten en los squads **evolA**, **evolB** y **DoD**. Los eventos de
evolA y evolB se vinculan a **Counter-Strike: Source**. La clasificación
usa **Oficial** para los resultados registrados y las wars oficiales y
**Entreno** para los entrenamientos. El resto conserva su etiqueta de
origen. Un mapa se vincula cuando coincide con el catálogo, incluidas
abreviaciones inequívocas como `dust2`. Se conservan como texto los mapas
compuestos o sin maestro y los servidores sin coincidencia. DoD conserva
su historial con el juego sin asignar.

Las fechas se interpretan en la zona `Europe/Madrid`. La duración real
no consta en v1 y se indica como desconocida en los eventos importados.
El final técnico se fija un segundo después del inicio para los
consumidores que requieren un intervalo válido. El registro de importación
conserva los datos de programación y de resultado cuando discrepan.
Las asistencias o resultados que no se pueden enlazar quedan registrados
en `dataset_records`.

Las cuentas históricas quedan inactivas y sin contraseñas ni roles
globales heredados. Los rangos explícitos de capitán, subcapitán,
administrador y organizador se traducen a propietario, administrador y
organizador del squad según corresponda. Para las demás cuentas se
conserva la pertenencia como miembro y se registra el rango original.
Una referencia inequívoca a un jugador sin perfil conserva su identidad
histórica inactiva. Los correos ausentes, inválidos o en conflicto usan
una dirección local `example.invalid`.

La demo contiene un team independiente, un team con dos squads, un
servidor, avisos y eventos pasados y próximos. Para retirar esos datos:

```bash
bash scripts/remove-v3-demo.sh
```

La limpieza identifica el conjunto por sus ID de origen, incluso si se
ha cambiado algún nombre. Si detecta un evento, aviso, squad o grupo
ajeno que utiliza recursos de la demo, cancela toda la limpieza. El
histórico importado pertenece a un conjunto separado.

## Announcement delivery and default servers

- `teamIds` and `squadIds` are destination arrays. Each field replaces its group when present in a PATCH. An omitted group retains its destinations. Two empty arrays create a global audience, which requires global management permissions. Clients using the legacy singular keys should send those keys alone. Managing an announcement requires permission for every destination. Reading requires access to any destination.
- `acknowledgementRequired` requests an explicit receipt. `PUT /api/announcements/{id}/acknowledge` records it for the authenticated viewer and returns `seenAt` and `acknowledgedAt`. A retry returns the original timestamps. Marking a notice as read leaves the acknowledgement pending. The audit history uses `ack` for this action. The existing read reset deletes the active receipt and preserves the audit trail. The email field records a delivery request.
- Teams and Squads expose nullable `defaultServerId`, constrained to their assigned server list. Clearing or removing the assignment clears the default. New events use the Squad default first, followed by its Team default, when the client omits the server. An explicit `serverId: null` creates an event without a server.
- Run the Doctrine migrations before serving the updated SPA. Version `20261212120000` backfills legacy announcement audiences. Rolling it back requires resolving audiences with multiple destinations. The rollback removes the acknowledgement and default server fields.

## Event scopes and game fields

- Create events with non-empty `teamIds` or `squadIds`. `separateByScope` defaults to false. With several scopes, false creates a shared event with one attendance list and no result. True creates an independent event and recurrence series per scope and returns `{ "events": [...] }`. All requested scopes must be valid and writable in one transaction. Each event response exposes `scopes`; the former singular Event fields are removed.
- `GET /api/games/{id}/event-fields` returns the current definitions. Only superadmins can replace the list with PATCH. Events store the definitions in effect when they were created or their game changed. An event with a recorded result cannot change games. Use `eventFields` and `resultFields` to update values by key. Omitted keys retain their values and null clears optional values.
- The result endpoint requires an ended, published war or PCW with a single scope. Enter both scores when recording a result for the first time. Counter-Strike starting side uses the dynamic `starting-side` result key. Published events with no result remain in the activity history.
- Migration `20261212220000` transfers existing scope relations and known starting sides on events with recorded scores. The former scalar columns are dropped. Scheduled side values on events without results are discarded. The migration cannot be downgraded because the previous schema cannot represent shared events or custom fields.
