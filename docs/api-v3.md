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
  `count` o `until`, y opcionalmente `timeZone` (p. ej. `Europe/Madrid` para
  mantener la hora local al cambiar el horario). Las ocurrencias se crean en
  una sola transacción, tienen ID propio y se pueden editar por separado.
  Las series se limitan a cinco años y 260 ocurrencias. En series mensuales se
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
No se importan cuentas ni registros de ninguna versión: no se reutilizan
contraseñas MD5 ni se infiere la identidad de jugadores sin correspondencia.
Las referencias siguen utilizando sus propios datos.
