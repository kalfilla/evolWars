# Recuperación de la base de datos

## v1: conversión del volcado

Fuente: [natural.sql](../evolWars_v1/sql/natural.sql). Se conserva intacta.
El [conversor](../scripts/convert-v1-dump.py) interpreta el volcado como Windows-1252
(compatible con los caracteres españoles del latin1 usado entonces), y produce
SQL UTF-8 en [db/changelog](../db/changelog/).

Conversión aplicada:

- Tablas dentro de `legacy_v1`; identificadores delimitados con comillas dobles.
- `int(n)` pasa a `integer`; `auto_increment` a identidad PostgreSQL.
- `datetime` pasa a `timestamp without time zone`, sin alterar la hora histórica.
- Fechas cero pasan a NULL; las columnas que las admitían pasan a ser anulables.
- Cadenas MySQL se decodifican y vuelven a escapar como literales PostgreSQL.
- Se conservan las claves primarias y los valores originales. Las secuencias de
  `ew_avisos` y `ew_war` se sitúan después del máximo identificador importado.
- No se añaden claves foráneas al histórico: hay logins referenciados que no
  existen en el volcado y no se debe perder ningún registro por ello.

Tablas importadas: `ew_avisos`, `ew_convocados`, `ew_results`, `ew_stats`,
`ew_users` y `ew_war`. El código v1 también referencia `ew_equipos`, `ew_rangos`
y `ew_stats2`, ausentes del volcado. No se presentan como tablas recuperadas;
la adaptación mínima de v1 obtiene equipos y rangos de los usuarios existentes
y no mantiene el respaldo `ew_stats2`.

Para regenerar antes de la primera aplicación de Liquibase:

```bash
python3 scripts/convert-v1-dump.py
```

El conversor está limitado al formato del volcado suministrado: no es una
herramienta genérica de migración MySQL. No requiere una instancia MySQL.
No regenerar changesets ya aplicados: añadir una migración nueva.

## v1: campos necesarios para ejecutar las pantallas

[004-v1-runtime.sql](../db/changelog/004-v1-runtime.sql) añade provincia,
teléfono e imagen a usuarios, squad a resultados y estadísticas de cada mitad.
El squad se recupera del partido cuando existe; los totales históricos se
conservan y sus mitades quedan en NULL porque no pueden reconstruirse.
Los tres changesets de recuperación anteriores no se modifican.

## v2: reconstrucción inferida

No se ha encontrado DDL ni datos v2. [003-v2-schema.sql](../db/changelog/003-v2-schema.sql)
reconstruye `ew_users`, `ew_teams` y `ew_squads` dentro de `legacy_v2` a partir de
[los DAOs y modelos](../evolWars_v2/includes/), login y cookies.

Suposiciones explícitas:

- Identificadores enteros generados, login y nombres de equipos/squads únicos.
- Longitudes de cadenas inferidas; no son las originales verificadas.
- Fechas de auditoría en Unix seconds (`bigint`), como las usan los modelos;
  nacimiento como texto, porque el formato heredado no es uniforme.
- Indicadores de baja y administración enteros para conservar la semántica 0/1.
- Relación squad-equipo con clave foránea. Referencias de auditoría sin claves
  foráneas hasta verificar el comportamiento de los formularios.
- Mayúsculas internas de campos como `users_isAdmin` se conservan con comillas:
  la adaptación PDO tendrá que citar esos nombres expresamente en las consultas.
- `users_squad` y `users_rango` se incluyen porque el DAO los lee, aunque el
  modelo no implementa los métodos correspondientes.

No se copian usuarios de v1 automáticamente a v2: no existe una correspondencia
confirmada entre niveles, equipos, rangos y squads. No se inventan tablas de
partidos v2 que no estén implementadas en las fuentes disponibles.

[005-v2-announcements.sql](../db/changelog/005-v2-announcements.sql) añade
`ew_announcements`, sus recibos de lectura por usuario y el historial de eventos
de lectura/restablecimiento. Las tablas viven en `legacy_v2`; los avisos caducan
opcionalmente y los eventos conservan el nombre del usuario como snapshot para
mantener la trazabilidad aunque la cuenta se elimine.

[006-v2-user-level-default.sql](../db/changelog/006-v2-user-level-default.sql)
actualiza el nivel por defecto de las cuentas a `5` (usuario); el nivel `3` es
administrador y el `0`, superadmin.

No se añade una pool de conexiones PHP: `databaseConnection()` ya comparte una
única instancia PDO durante cada petición. Si el despliegue necesita multiplexar
conexiones entre muchos procesos PHP, debe añadirse un pool externo como
PgBouncer; las conexiones PDO persistentes no sustituyen a ese servicio.

## Trabajo posterior

Crear una copia de trabajo en otra carpeta y portar acceso a datos a PDO con
consultas parametrizadas, SQL PostgreSQL y esquema explícito. Resolver también
incompatibilidades de PHP moderno y errores previos, como los UPDATE sin WHERE
en los tres DAOs v2. Las fuentes permanecen como referencia de recuperación.
