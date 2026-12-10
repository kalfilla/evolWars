## [3.0.0]

- [REFACTOR] Backend Symfony organizado por Core y features, con `GET /api/events` visible en su controlador de Events y arquitectura documentada.
- [ADD] Overview inicial de evolStats con selección múltiple filtrable de Teams y Squads, totales accesibles y premios ilustrados con recursos históricos o SVGs del proyecto.
- [ADD] Selector Team/Squad compartido con búsqueda sin distinguir mayúsculas ni acentos, usado en eventos, administración, avisos y estadísticas.
- [ADD] Enlaces profundos para abrir registros y eventos en vista o edición, con acción compartida para copiar el enlace.
- [ADD] Paginación común en grids y API con opciones 10, 20, 50 y 100, total de registros, páginas y navegación al encabezado.
- [ADD] Secciones plegables de avisos, próximos encuentros y partidos jugados en Inicio.
- [ADD] Administración de fondos y logos con ficheros fuera de la base de datos, servidos desde una ruta configurable; selector de fondo por usuario.
- [FIX] El filtrado CIAI se aplica por defecto en la API; la SPA omite el parámetro y no ofrece configuración.
- [FIX] Edición de usuarios limitada estrictamente a usuarios de nivel inferior, con protección de los campos de rol propios.
- [REFACTOR] Eventos usan el control nativo de fecha/hora con el tema global; eliminado `@danielmoncada/angular-datetime-picker`.
- [DOCS] Documentadas rutas profundas, paginación, selector común, filtros CIAI y almacenamiento externo de recursos de marca.

- [ADD] Avisos con alcance global, Team o Squad y permisos administrativos en su ámbito; las convocatorias publicadas generan un aviso asociado sin duplicarlo.
- [ADD] Avisos simples y enriquecidos con editor visual HTML o Markdown, prioridad de maestro, solicitud de email preparada y auditoría de lectura con restablecimiento individual o masivo.
- [SECURITY] Recuperación de contraseña mediante enlace de un solo uso, caducidad, respuesta no enumerable y Symfony Mailer configurado por `MAILER_DSN`.
- [REFACTOR] Esquema Doctrine consolidado en una migración reversible con tablas `ew_<dominio>_<tabla>` y registro de migraciones con nombre de dominio.
- [FIX] Filtros de texto configurables como case- y accent-insensitive y búsquedas de interfaz con CIAI activado.
- [ADD] evolStats abre con overview de Team, totales, ranking, trofeos, gráficas e historial; la clasificación permite abrir el detalle de cada jugador.
- [TEST] Pruebas API para recuperación de contraseña, autenticación, permisos, eventos, resultados, avisos, estadísticas y conversión Team/Squad.
- [REFACTOR] Componentes Angular ordenados por core, layout, shared y features con plantillas y hojas de estilo externas.
- [FIX] Dev Container inicia Angular en el puerto 8080 y reenvía `/api/*` al backend Symfony.
- [ADD] Aplicación Angular y API REST con Symfony y Doctrine.
- [ADD] Teams independientes, squads y conversiones que conservan permisos y resultados.
- [ADD] Eventos y series periódicas, asistencias y suscripciones de calendario.
- [ADD] Maestros de tipos de juego, juegos, mapas, tipos de evento y servidores.
- [ADD] Perfil con recorte de avatar, datos personales y preferencias por usuario.
- [DOCS] Documentación de la API con OpenAPI y Swagger UI.
- [ADD] Modales con cabecera compartida, cierre confirmado y acciones coherentes; formularios con títulos y secciones unificados.
- [ADD] Vista de calendario con contraste amarillo, agrupación del listado por día, juego, team o squad y preferencia de vista sincronizada en los ajustes de usuario.
- [ADD] evolStats con clasificación, historial de resultados y gráfica de evolución por jugador.
- [ADD] Dificultad como maestro asociado a eventos.
- [FIX] Validación y normalización de intervalos de fecha.
- [ADD] Changelog Markdown cargado bajo demanda y mensajes de error de API documentados en inglés.
- [ADD] Logo de cabecera como texto con la fuente LVDC-Common2 y navegación y acciones del header en amarillo.
- [FIX] Etiqueta `evolStats` corregida y ejecución agrupada documentada.
- [FIX] Colores de FullCalendar ajustados para los temas claro y oscuro y selección del header redondeada.
- [REFACTOR] Modales migrados al diálogo compartido y componentes comunes separados en HTML y CSS.
- [FIX] Botones de acción con separación visible y consistente entre icono y texto.
- [REFACTOR] Variables compartidas de tipografía, interlineado, espaciado, radios, controles y superficies para mantener la misma escala entre componentes y densidades.

- [FIX] La SPA envía solo los campos editados en las actualizaciones y conserva la precisión de las fechas que no se tocan.
- [ADD] Borrado personal de avisos leídos con historial y restablecimiento de lectura.
- [ADD] Editor de resultados para convocados, con bajas, muertes, parciales, bando inicial y modalidad oficial o PCW.
- [ADD] evolStats incorpora gráficas comparativas, rendimiento por mitades y bandos, mapas, cara a cara, KPR, DPR, MVPs, sinergias y trofeos.
- [FIX] Resultados y fichas de jugadores de v1 asociados al partido histórico correcto. Datos ficticios de resultados disponibles por separado.
- [ADD] Navegación entre Maestros relacionados, creación por lotes y acción de asignar jugadores en Teams y Squads.
- [FIX] Cabeceras de tablas naranjas, nombre del Team en Squads y alineación de los iconos con texto.
- [FIX] Los owners pueden editar los eventos pasados de su ámbito y los administradores globales pueden gestionar grupos sin membresía.
- [BREAKING] Las nuevas respuestas de convocatoria son Disponible o No disponible. Las respuestas provisionales históricas se muestran sin respuesta.
- [DOCS] Convenciones ampliadas para las etiquetas del changelog.

## Historial de v1 y v2

El historial procede del changelog que acompañaba a evolWars v2.

### v.2.0b [KaL_Fa]
- [REENGINERING] Creación de una nueva versión del evolWars.

### v.1.9.3 [KaL_Fa]
- [FIX] Reajustados los sistemas de poderes en todo el proyecto.

### v.1.9.2 [KaL_Fa]
- [ADD] Modificada la select que muestra el nick en evolwars.php. Ahora muestra el "apodo" registrado en la BD.
- [ADD] Añadida la pagina cuenta.php
- [ADD] Diversos campos en la Base de Dados
- [ADD] Preparacion para sistema de rangos dinamico
- [ADD] Preparacion para sistema de equipos dinamico
- [ADD] Modificado la pagina members.php, ahora funciona de acuerdo con cuenta.php
- [FIX] Bug de la perdida de la variable SESSION en members.php al pasar a cuenta.php

### v.1.8.3 --> v.1.9 [KaL_Fa]
- [ADD] Añadido 2 campos a la base de datos, ahora se guardan los resultados especificos por partes en la stats´
- [ADD] Añadido nuevo archivo sesion_scripts.php que incluye dos funciones javascript
- [ADD] Añadido inicio de soporte para multisquad en evolstats.php y addresult.php, modificado el schema de la BD para soportar esta modificacion
- [ADD] Añadido sistema de control para usuarios SA, Capitan y WA en evolSTATS.php, estos pueden editar los partidos introducidos
- [ADD] Añadidos resultados en el evolstats.php
- [ADD] Columna SQUAD y ordenacion de las wars por squad y fecha en el apartado addresult.php
- [ADD] Mas informacion en la pantalla de warSTATS
- [ADD] Rediseñado el apartado del evolSTATS, se han reformado las tablas
- [ADD] Selector de nivel en el formulario addwar.php
- [ADD] Añadido nueva opcion modif_partido.php ke nos permite modificar el resultado en rondas de un partido determinado
- [ADD] Añadido nuevo sistema de introduccion de partidos (addwar.php), ahora tenemos la opcion de replicar al resto de la semana los entrenos
- [ADD] Añadido nuevo selector de fecha (addwar.php), ahora nos aparecera un agradable calendario
- [ADD] Modificada la redireccion en el formulario addwar.php, ahora nos redirige directamente a la pagina confirm.php
- [ADD] Añadidos selectores multiples al formulario confirm.php, ahora este permite confirmar diferentes wars a la vez
- [FIX] Corregido bug a la hora de introducir resultados
- [minor ADD] Facilitado la navegacion en los paneles del evolSTATS
- [minor FIX] Reorganizado el selector de usuarios en evolSTATS

### v.1.8.2 [Hr0d1C]
- [ADD] Añadido nueva pagina warstats.php con funciones:
- - Mostrar información de jugador, kill, death, dif y ratio de una war en concreto
- [ADD] Evolstats.php incorpora un nuevo enlace por cada war a warstats.php

### v.1.8.1.1 [KaL_Fa]
- [minor FIX] Reorganizado todos los complementos en las carpetas del evolWARS, ahora los archivos son los ultimos y estan actualizados.
- [FIX] Modificado el formulario de edicion de jugadores (members.php). Los usuarios de nivel 1 no podian modificar los members.
- [ADD] Añadido a la vista Super-Admin, ordenacion por equipos. De esta manera los SA pueden visualizar claramente todos los partidos.

### v.1.8.1 [KaL_Fa]
- [FIX] Corregido problema de validacion de nivel en el formulario confirm.php
- [FIX] Corregido problema de validacion de nivel en el formulario adduser.php
- [FIX] Corregido problema de validacion de nivel en el formulario deluser.php

### v.1.8.0 [Hr0d1C]
- [FIX] Corregido el problema al añadir candidato en war.php

### v.1.8.0b - BETA FASE[KaL_Fa]
- [ADD] Implementado nuevo sistema de colores para soportar multiples squad
- [ADD] Modificado el formulario de insercion de partidos (addwar.php). Adaptado al nuevo sistema de squads
- [ADD] Modificado el formulario de edicion de jugadores (members.php). Adaptado al nuevo sistema de squads
- [ADD] Modificado el formulario de insercion de jugadores (adduser.php). Adaptado al nuevo sistema de niveles
- [ADD] Modificado el formulario de insercion de resultados (addresult.php). Cambiado el modo de introducion de datos
- [ADD] Modificado el formulario de insercion de resultados (addstats.php). Cambiado el modo en que se introducen los stats
- [ADD] El envio de los partidos se hace en base al equipo al que pertenece el usuario.
- [ADD] Pollo bailongo
- [ADD] Ahora cualquier nivel puede insertar resultados
- [FIX] Solucionada la liberación de resultados en war.php.
- [FIX] Solucionado problema al AÑADIR un nuevo aviso
- [FIX] Solucionado problema al BORRAR un aviso
- [FIX] Solucionado un bug a la hora de introducir jugadores
- [FIX] Reajustado las columans del confirm.php
- [FIX] Solucionado el bug de la validacion por cookies, ahora podemos desloggear correctamente
- [FIX] Solucionado la perdida de id al pulsar "atras" desde el apartado roster. Ahora se recoge nuevamente la cookie en el evolwars.php
- [FIX] Eliminado las reestricciones de nivel en los formularios addwar y addstats

### v.1.7.3 [Hr0d1C]
- [FIX] Ahora los candidatos de los partidos se muestran ordenados por fecha de adición

### v.1.7.2 [TRoDi]
- [FIX] Corregido todo el sistema de envio de mails, se visualiza correctamente en todos los correos.

### v.1.7.1 [KaL_Fa]
- [FIX] Corregido bug addstats.php, no mostraba los jugadores en el desplegable.

### v.1.7 [Hr0d1C]
- [FIX] old_wars.php ahora permite paginar las wars antiguas
- [FIX] evolwars.php ahora solo muestra las wars proximas
- [FIX] Actualizada la BD con prefijo en las tablas
- [FIX] Actualizados todos los Scripts PHP con los nuevos prefijos de tablas
- [FIX] Optimizada la validación de cookies
- v 1.6 [KaL_Fa]
- [ADD] Sistema de validacion automatico mediante cookies.
- v 1.5.7 [KaL_Fa]
- [ADD] Añadido un sistema de generacion de cookies.
- v 1.5.6 [KaL_Fa]
- [FIX] La web calcula automaticamente que partidos se han mostrado en evolwars.php y los que no, los muestra en old_war.php
- [FIX] Cambiada minimamente la interfaz grafica para los partidos nuevos
- v 1.5.5 [KaL_Fa]
- [ADD] Añadido clasificacion de partidos por colores
- [FIX] Modificado el footer de la pagina, ahora se muestra bien en la pagina de inicio
- [FIX] Modificado el numero maximo de wars visibles a 12, ahora la web lo ajusta automaticamente.
- v 1.5.4 [KaL_Fa]
- [FIX] Reducido a 5 el numero maximo de wars anteriores que se mostraran por pagina
- v 1.5.3 [KaL_Fa]
- [ADD] Añadido form en el envio de los mails informativos.
- v 1.5.2 [KaL_Fa]
- [FIX] Retocado el diseño de evolStats, reducido el ancho de la tabla partidos.
- [FIX] Rediseñada la imagen de la portada. Ahora se muestran correctamente todos los nombres
- [FIX] Cambiado el color de los partidos jugados en la pagina central.
- [ADD] Añadido ID de war al formulario confirm.php
- [FIX] Rediseñado formato de mailing. Añadido la info del mapa y los comentarios

### v.1.5.1 [Hr0d1C]
- [FIX] Retocado el diseño de evolStats, aumentado el numero de estadísticas
- [FIX] Ya no se permite añadirse como jugador en partidos que hayan caducado
- [ADD] Ahora es posible visualizar las convocatorias de partidos ya expirados

### v.1.5.0 [Hr0d1C]
- [ADD] Nuevo enlace de usuario para acceder a las estadísticas (evolstats)
- [ADD] Nuevo enlace de administrador para acceder a la gestión de resultados
- [ADD] Nuevo script para añadir resultados de partidos
- [ADD] Nuevo script para añadir estadísticas de jugadores en partidos

### v.1.4.9 [Hr0d1C]
- [FIX] Ahora se puede especificar en la convocatoria para un partido si se puede asistir o no

### v.1.4.8 [Hr0d1C]
- [FIX] Ahora las wars se muestran en la página principal separadas en proximos partid
