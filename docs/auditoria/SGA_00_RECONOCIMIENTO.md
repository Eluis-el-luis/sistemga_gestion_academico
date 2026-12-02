# SGA-00 — Reconocimiento técnico y diagnóstico inicial

Fecha: 2026-12-01. Repositorio: `E:/laragon/www/sitema_gestion_academico`. Revisión: `74243c31e7c91f7d87f35a5369941b49fe732b4e`, rama `version_final`, con cambios previos del usuario.

## 1. Resumen ejecutivo

Se leyó **Contexto.md completo**, incluida la sección 15.6, antes de explorar la implementación. El reconocimiento fue estático: lectura de fuentes, metadatos de dependencias, código instalado del framework y estado de Git. No se inició Laravel ni se ejecutaron pruebas o conexiones de base de datos.

La aplicación es un monolito Laravel con sesiones y Blade. Su centro de dominio es la combinación año escolar–aula–asignación docente y la matrícula del estudiante. Existen servicios para aulas, notas, reportes, reparación, asistencia, año escolar, psicología y respaldos; buena parte de la autorización, selección de contexto y escritura sigue en los controladores.

Los asuntos prioritarios para preparar el laboratorio son:

- Las guardas de pruebas se ejecutan **después** de la preparación destructiva del framework; E2E también prepara la base mediante un subproceso anterior al centinela y a la guarda de instancia.
- `.env.dusk.local` declara PostgreSQL y un host de Supabase. Dusk puede seleccionarlo preferentemente desde el entorno local. Los XML y el lanzador fuerzan SQLite, pero eso no demuestra aislamiento de todos los caminos de ejecución.
- Hay escrituras con autorización de la asignación pero sin validar el estudiante, la actividad o el aula relacionados; también faltan comprobaciones por recurso en exportación masiva, apoyo familiar, disciplina y promoción.
- La protección de años cerrados verifica el año activo, no el año del recurso modificado. Además bloquea la administración del ciclo cuando no queda un año activo.
- El contexto RLS y el SQL de policies tienen contratos incompatibles; su instalación y eficacia remotas no se comprobaron.
- Existen rutas hacia métodos ausentes y 48 métodos de pruebas marcados únicamente con `@test`, que no son descubiertos como pruebas por el PHPUnit 12 instalado.

Estos son resultados preliminares de fuentes, **no resultados funcionales ni una certificación de seguridad**. Las deficiencias de controles de aplicación se confirman en código; su efecto en un despliegue concreto puede depender de RLS, privilegios de conexión y datos no inspeccionados. No se asignan identificadores CVE ni se reutilizan como hechos las conclusiones de auditorías históricas.

## 2. Estado del repositorio

| Elemento | Estado observado |
|---|---|
| Rama | `version_final` |
| Último commit | `74243c31e7c91f7d87f35a5369941b49fe732b4e` |
| Fecha del commit | 2026-11-24 11:07:09 -06:00 |
| Mensaje | `Mejoras del dia 3` |
| Cambios rastreados previos | Seis documentos eliminados de la raíz; 3,631 líneas eliminadas según `git diff --stat` |
| Archivos no rastreados previos | `backup_academico.sql`, `exit` y seis documentos bajo `docs/` |
| Cambios en staging | Ninguno mostrado por el estado inicial |
| AGENTS.md | No se encontró en la raíz ni entre los archivos enumerados del proyecto |

Los documentos con eliminación pendiente en la raíz y archivos homónimos no rastreados en `docs/` son `FINAL_IMPLEMENTATION_REPORT.md`, `IMPLEMENTATION_SUMMARY.md`, `REMEDIATION_SUMMARY.md`, `SECURITY_AUDIT_CHANGES.md`, `SECURITY_AUDIT_REPORT.md` y `SECURITY_AUDIT_ZERO_TRUST.md`. Esto parece una reorganización, pero **no se presupone identidad de contenido ni se registra como renombrado confirmado**. Se conservaron todos.

Documentación adicional: `Contexto.md` y `README.md` (plantilla general de Laravel). Los seis informes de `docs/` contienen afirmaciones históricas de implementación/seguridad; se catalogaron y contrastaron puntos pertinentes, sin considerarlos evidencia de ejecución actual ni revisar exhaustivamente todas sus conclusiones. Las instrucciones de skills bajo `.agents/skills/` no son documentación operativa del SGA.

Estructura: `app/`, `bootstrap/`, `config/`, `database/`, `lang/`, `public/`, `resources/`, `routes/`, `scripts/`, `tests/`, `storage/`, `docs/`; además `vendor/` y `node_modules/` presentes. Hay archivos con nombres atípicos en la raíz, como `date('fecha_fin')`, `date('fecha_inicio')`, `default(false)`, `id()`, `sgadb`, `string('nombre'` y `timestamps()`. Se constató su presencia, sin ejecutarlos, eliminarlos ni atribuirles una función. El volcado no rastreado no se importó ni se utilizó como prueba del servidor actual.

## 3. Stack tecnológico verificado

La declaración expresa rangos; el lock fija una resolución; la presencia instalada se verifica leyendo metadatos, sin cargar la aplicación. El anexo B enumera todas las dependencias directas declaradas y bloqueadas.

| Componente | Declarado | Bloqueado | Verificación local |
|---|---|---|---|
| PHP | `^8.3` | Requisito de plataforma, no binario fijado | PATH: 8.5.8; Laragon: 8.3.30, ambos mediante CLI sin iniciar Laravel |
| Laravel | `^13.8` | 13.25.0 | `vendor/composer/installed.json`: 13.25.0 |
| Spatie Permission | `^8.3` | 8.3.0 | Lock; no se ejecutó el paquete |
| Sanctum | `^4.3` | 4.3.3 | Modelo usa HasApiTokens; no demuestra API publicada |
| Dompdf / integración | `^3.1` integración | integración 3.1.2; motor 3.1.6 | Generación PDF en controladores |
| Excel | `^4.0` | 4.0.3 | Dependencia declarada; uso funcional no acreditado |
| PHPUnit | `^12.5.12` | 12.5.33 | Metadatos instalados y código de descubrimiento inspeccionados |
| Dusk / WebDriver | `^8.7` / transitiva | 8.7.2 / 1.16.0 | Código de infraestructura disponible; navegador no iniciado |
| Vite | `^8.0.0` | 8.2.1 | `node_modules/vite/package.json`: 8.2.1 |
| Tailwind | `^3.1.0` | 3.4.19 | Metadatos locales: 3.4.19 |
| Alpine | dev `^3.4.2`, producción `^3.16.1` | 3.16.1 | Metadatos locales: 3.16.1 |
| Plugins Tailwind 4 | postcss `^4.3.3`, vite `^4.0.0` | ambos 4.3.3 | Declarados junto con Tailwind 3; configs actuales usan pipeline de Tailwind 3 |
| Node | Sin engines en package.json | No fija binario | CLI local 24.20.0 |
| PostgreSQL | Conexión pgsql declarada | Versión del servidor no declarada por estos manifiestos | No verificada; `psql` y `pg_dump` no encontrados en PATH, lo que no descarta otra instalación |

El PHP de Laragon tiene disponibles `openssl`, `pdo_pgsql`, `pdo_sqlite`, `sqlite3` y `zip`, verificados con `php -m`. No se atribuyen esas extensiones al PHP del PATH. No se ejecutaron Composer, npm install, builds ni auditorías en línea de dependencias. La vigencia, vulnerabilidades publicadas y compatibilidad completa de versiones quedan pendientes.

`vite.config.js` usa Laravel Vite Plugin para CSS y JS; `postcss.config.js` carga `tailwindcss` y `autoprefixer`. `resources/js/app.js` arranca Alpine y administra tema/localStorage. Los layouts cargan fuentes externas, SweetAlert2 y Chart.js por CDN (`resources/views/layouts/app.blade.php:22-28`, `guest.blade.php:22-23`). No se descargaron esos recursos.

## 4. Inventario arquitectónico

Conteo de archivos: **43 controladores** (incluye clase base), **31 modelos**, **8 servicios**, **14 policies más un trait**, **5 middleware**, **14 Form Requests**, **60 migraciones PHP más un SQL manual**, **15 seeders**, **14 factories**, **132 archivos de vistas**, **2 comandos personalizados**. El anexo A conserva nombres y métodos para hacer el inventario revisable.

| Capa | Responsabilidad y dependencias |
|---|---|
| HTTP de identidad | UsuarioController, ProfileController y nueve controladores Auth; guard web, Usuario, Spatie, perfiles Docente/Alumno, correo de recuperación/verificación |
| Estructura académica | AnioEscolarController, AulaController, AulaAsignaturaController, AsignaturaController, MallaCurricularController, BloqueHorarioController, GrupoMateriaController, HorarioController, VisorHorarioController |
| Operación escolar | AlumnoController, MatriculaController, PrematriculaController, DocenteGuiaController, asistencia de aula/asignatura/personal, DashboardController |
| Evaluación | NotaController, ActividadEvaluativaController, CorteEvaluativoController, SolicitudEdicionNotaController, ExamenReparacionController |
| Seguimiento | AvanceContenidoController, ApoyoPadresController, ApoyoFamiliarController, IncidenciaDisciplinariaController |
| Salidas y administración | BoletinController, GestorBoletinController, BoletinPdfController, ReporteController, RespaldoController |
| Servicios | AulaService: clonación/borrado de estructura; NotaService: escala/consolidación/promedios; ReporteService: consultas y agregados; AnioEscolarService: transiciones/cierre; ReparacionService: resultado y upsert; AsistenciaService: catálogo/cálculo; RespaldoService: SQL/ZIP/retención/restauración; CitaPsicologiaService: justificación y listado de destinatarios |
| Policies | Alumno, AnioEscolar, ApoyoPadres, AsistenciaAula, Aula, AulaAsignaturaDocente, AvanceContenido, Boletin, ExamenReparacion, Horario, MallaCurricular, Matricula, Nota y Usuario; HasResourceOwnership reúne alias y pertenencia |
| Middleware | EnsureUserHasRole, EnsureRoleScope, EnsureAnioEscolarModificable, RateLimitAuth, SetSupabaseRLSContext |
| Requests | Validación de alumno, matrícula, nota, asistencia de aula, cita psicológica, aula, corte, perfil, login y tres requests de año escolar; no todos están conectados a endpoints |
| Providers/componentes PHP | AppServiceProvider registra expresamente AulaPolicy y AnioEscolarPolicy; las otras policies homónimas dependen del descubrimiento de Laravel. AppLayout y GuestLayout son componentes PHP |

No se encontraron directorios propios `app/Events`, `app/Listeners`, `app/Observers` ni `app/Jobs`; eso no implica que Laravel y los paquetes no emitan eventos. No hay API independiente: no existe `routes/api.php` en el inventario y `bootstrap/app.php:18-22` registra web, consola y health `/up`. Hay respuestas JSON dentro del router web con sesión.

`routes/web.php` organiza dashboard/perfil, grupo `academico.*`, subgrupos por rol, escritura con `anio.modificable`, tutor, visor, notas, asistencia, boletines, seguimiento, 21 entradas explícitas de reportes y respaldos. `routes/auth.php` conserva login, recuperación, confirmación, verificación y logout; el registro público está desconectado aunque permanece RegisteredUserController. No se ejecutó `route:list`: las rutas resource se interpretaron estáticamente y sus colisiones requieren validación posterior.

Vistas: predominan `academico/` por módulo; reportes tiene 22 vistas más tres parciales. Hay layouts, componentes de dashboard/UI, tres PDFs y vistas de autenticación/perfil/errores. El JS de negocio vive principalmente inline en Blade con Alpine, no en módulos JS separados. No se realizó revisión visual ni de accesibilidad en esta fase.

Consola: `RespaldoCrear`, `RespaldoRestaurar` y comando closure `inspire`. `routes/console.php:20-24` programa respaldo diario, evita solapamientos y registra fallo. `composer dev` inicia servidor, cola, logs, Vite y scheduler. Ninguno se ejecutó.

## 5. Mapa de dependencias del dominio

```mermaid
flowchart TD
  U[Usuario + roles/permisos Spatie] --> D[Docente]
  U --> E[Alumno]
  Y[Año escolar] --> A[Aula: grado, modalidad, guía]
  G[Grado + modalidad] --> M[Malla curricular]
  M --> X[Asignación aula/asignatura/docente/año]
  A --> X
  D --> X
  X --> H[Horario + bloque]
  E --> R[Matrícula]
  A --> R
  Y --> R
  Y --> C[Corte evaluativo + pesos]
  X --> V[Actividad evaluativa]
  C --> V
  R --> NA[NotaActividad]
  V --> NA
  NA --> N[Nota consolidada + indicador]
  C --> N
  X --> N
  R --> N
  X --> CC[CorteCerrado]
  C --> CC
  N --> S[SolicitudEdicionNota]
  S --> CC
  R --> AS[Asistencia aula/asignatura]
  R --> RE[ExamenReparacion]
  R --> F[Evaluación familiar / disciplina]
  N --> B[Boletines / PDF / reportes]
  RE --> B
  CC --> CY[Validación de cierre del año]
  N --> CY
  RE --> CY
  R --> P[Promoción: nueva matrícula]
```

Relaciones explícitas y no convencionales: Usuario usa tabla `usuario` y tiene perfiles hasOne Docente/Alumno; Matricula pertenece a Alumno, Aula y AnioEscolar y reúne notas, asistencias, boletines, evaluación familiar, disciplina y reparación. Aula pertenece a grado, modalidad, año y docente guía; tiene asignaciones y matrículas. La asignación pertenece además a asignatura/docente/año y tiene actividades, horarios, notas, cierres y avances. La asistencia de asignatura referencia **asignatura**, no directamente la asignación docente. Malla relaciona grado/asignatura con carga sugerida y no tiene versión por año.

ActividadEvaluativa usa relación `asignaturaAula`; Horario usa `bloqueHorario` (no `bloque`). NotaActividad es el puente matrícula–actividad. Nota guarda la combinación matrícula–asignación–corte y auditor `updated_by`. CorteCerrado guarda asignación–corte, bloqueo y auditor; SolicitudEdicionNota toma una Nota como referencia para desbloquear el corte completo. IndicadorLogro puede vincular modalidad y rango de grados.

SoftDeletes se usa en Usuario, Alumno, Docente y Matricula. Estado operativo y eliminación lógica son dimensiones diferentes; varias cascadas físicas pueden eliminar registros dependientes aunque estos modelos usen borrado lógico. Las FKs simples no garantizan que matrícula, aula, asignación y corte pertenezcan al mismo año.

Historial y promoción no se apoyan en una entidad independiente de historial: se reconstruyen desde matrículas/notas/años, y promover crea o actualiza la matrícula del año siguiente. No se encontró persistencia específica de una prematrícula separada. Respaldos recorre tablas mediante DB/PDO, fuera de relaciones y scopes Eloquent.

## 6. Matriz preliminar de módulos y flujos

La columna de control describe lo observado; no acredita funcionamiento.

| Módulo / entrada | Orquestación y control visible | Persistencia / efectos secundarios |
|---|---|---|
| Login, perfil, usuarios | Auth controllers, LoginRequest, RateLimitAuth; UsuarioPolicy y middleware de roles; transacciones en store/update | usuario, roles/pivotes; creación/upsert de docente; sesiones, hash y correo de recuperación |
| Expediente `/alumnos` | AlumnoController + requests/policy; listados con scopes por perfil | alumno y borrado lógico; consulta de matrículas/datos sensibles |
| Años `/anios-escolares` | authorizeResource, requests y AnioEscolarService; cambiarEstado tiene autorización distinta de cerrar | estado, fecha/autor/observaciones de cierre; auditoría en logs |
| Aulas y malla | AulaController → AulaService; policy/request; sincronizarMalla borra asignaciones y las recrea | aula, aula_asignatura_docente; posibles cascadas a notas/actividades/horarios |
| Asignaciones y horarios | AulaAsignaturaController/HorarioController; ownership y consultas de choques | asignación, horario y bloque; no hay scheduler que genere horarios automáticamente |
| Matrícula `/matriculas` | StoreMatriculaRequest, MatriculaPolicy, conteo de cupo | matrícula, retiro/reactivación y soft delete; rutas edit/update sin implementación correspondiente |
| Prematrícula `/prematricula` | index busca aula guía; promover confía en estado del request y secuencia de IDs | updateOrCreate matrícula futura; remitir solo devuelve un mensaje |
| Notas `/notas/{asignacion}` | autoriza calificar, consulta cierre, transacción por lote, NotaService | nota_actividad + nota + indicador + updated_by; suma del lote recibido |
| Actividades | autoriza calificar; valida puntaje por tipo/peso | actividad_evaluativa; al editar/eliminar recalcula notas de alumnos activos; sin transacción conjunta visible |
| Cerrar / desbloquear corte | NotaController + SolicitudEdicionNotaController; autorización de dirección en resolución | corte_cerrado y solicitud_edicion_nota; aprobar elimina cierre y actualiza solicitud en transacción |
| Asistencia de aula | AsistenciaAulaController + GuardarAsistenciaAulaRequest y policy; aula del guía | upsert matrícula/fecha |
| Asistencia por materia | AsistenciaAsignaturaController; valida aula activa al crear y modalidad/turno del bloque | upsert matrícula/asignatura/bloque/fecha; al eliminar solo compara asignatura |
| Asistencia personal | AsistenciaPersonalController y dashboard | asistencia_personal por usuario/fecha |
| Reparación | ExamenReparacionController → ReparacionService; policy; listado usa notas individuales inferiores a 60 | examen_reparacion matrícula/asignatura, nota, fecha y resultado; no modifica directamente Nota |
| Avance y apoyo de padres | controllers con policies; selección por asignación/aula y filtros | avance_contenido, apoyo_padres; comprobar scopes de IDs enviados |
| Apoyo familiar | index selecciona aula guía; store valida forma pero no propiedad | evaluacion_familiar mediante updateOrInsert en transacción |
| Disciplina | index global; store exige perfil docente; update no comprueba coordinador | incidencia_disciplinaria y autor/resolución/citación |
| Psicología | CitaPsicologiaService/StoreCitaPsicologiaRequest sin consumidor HTTP encontrado | puede justificar asistencia; devuelve destinatarios y registra log; no persiste cita ni envía notificaciones reales en ese servicio |
| Boletines, constancias, certificados | BoletinController/BoletinPdfController → NotaService/ReporteService; autorización individual sobre matrícula | boletin y aprobación; PDF/ZIP temporal, descarga; exportación masiva carece de autorización equivalente |
| Reportes/historial | ReporteController + ReporteService y fórmulas inline; permisos generales y filtros | lectura de notas, matrículas, reparación, asistencia, expediente; generación de estructuras para Blade |
| Cierre anual | AnioEscolarService → validaciones en AnioEscolar | estado/auditoría; exige cierres y nota de IV corte; no genera por sí mismo todas las notas ni crea un historial inmutable separado |
| Respaldos web/CLI/schedule | RespaldoService, controles de rol en controller, confirmación UI/CLI | ZIP/SQL local, retención que elimina archivos antiguos, restauración de datos mediante SQL; no DDL |

## 7. Dependencias de PostgreSQL y Supabase

### 7.1 Configuración y servicios externos

`config/database.php` declara SQLite, MySQL, MariaDB, PostgreSQL, SQL Server y Redis; el default se toma de DB_CONNECTION, con fallback SQLite. pgsql usa DB_URL y DB_HOST/PORT/DATABASE/USERNAME/PASSWORD, `search_path=public`, SSL configurable con default `prefer`, PDO persistente por defecto y prepares emulados (`config/database.php:87-104`). Esto es configuración declarada, no conexión resuelta comprobada.

La clasificación segura de archivos locales mostró:

| Archivo | Clasificación sin datos sensibles |
|---|---|
| `.env` | APP_ENV local; DB_CONNECTION pgsql; host con referencia a Supabase |
| `.env.dusk` | APP_ENV dusk; SQLite; archivo que contiene `dusk.sqlite` en su destino |
| `.env.dusk.local` | APP_ENV local; DB_CONNECTION pgsql; host con referencia a Supabase; destino distinto de dusk.sqlite |
| `.env.example` | Plantilla de variables y BACKUP_*; no prueba de configuración efectiva |

No se imprimen aquí hosts concretos, cuentas, contraseñas, claves ni DSN. No se leyó configuración cacheada para revelar sus valores. Las variables heredadas del proceso y la precedencia del cache podrían alterar la resolución: quedan pendientes.

`scripts/verificar-supabase.php:6-9` construye una conexión PDO a un pooler remoto, puerto 6543, con parámetros literales de acceso; no se ejecutó. `scripts/diagnostico-alumno.php:6-14` arranca Laravel, ejecuta un seeder y crea un usuario; no es un diagnóstico de solo lectura y no hereda la guarda de Tests/TestCase.

La integración observada es PostgreSQL por Laravel/PDO, no un cliente Supabase JS. No se encontró implementación de Auth, Storage, Realtime o Edge Functions de Supabase en los componentes inventariados. `config/services.php` declara Postmark, Resend, SES y Slack; filesystems/mail/queue/cache admiten servicios externos, pero su uso real no se verificó. CDN y fuentes externas afectan un laboratorio sin Internet. La copia externa de respaldos sigue sin implementación identificada.

### 7.2 SQL, RLS y esquema reconstruible

Existe `database/migrations/2026_11_09_000001_enable_rls_all_tables.sql`, con instrucciones para ejecución manual en SQL Editor. **No es una migración PHP ejecutable por el migrador normal**: este enumera `*_*.php` (`vendor/laravel/framework/src/Illuminate/Database/Migrations/Migrator.php:578-586`). Por ello, reconstruir con migraciones no acredita instalar RLS.

Ese SQL define funciones `current_user_id`, `current_user_roles`, `has_role`, `has_any_role`, `has_permission`, `current_docente_id`, `is_super_admin`, `is_coordinador` y `current_coordinador_modalidad_id`, marcadas SECURITY DEFINER; habilita RLS y crea policies en tablas de negocio y catálogos. Lee `app.current_*` y tiene fallback `request.jwt.claims` para el ID. El fallback castea `sub` a bigint; no demuestra compatibilidad con identidades UUID de Supabase Auth. Las policies usan roles de negocio Spatie y no equivalen a los roles PostgreSQL `anon`, `authenticated` o `service_role`.

No se encontraron en las migraciones inspeccionadas definiciones CREATE TRIGGER o CREATE EXTENSION ni provisión explícita de roles de Supabase. No se deduce su ausencia en el servidor. Ownership de tablas/funciones, BYPASSRLS, GRANT/REVOKE, esquemas `auth`/`storage`, extensiones, triggers, índices externos y policies efectivamente instaladas son **pendientes remotos**.

Incompatibilidades relevantes: el middleware envía roles JSON y la función espera un array PostgreSQL de texto; utiliza SET LOCAL sin una transacción que envuelva el request; captura Throwable alrededor también de la ejecución del controlador y puede volver a invocarlo. Ver H-04/H-05.

El código usa SQL específico de motor en respaldos (`information_schema`, PRAGMA, secuencias y setval) y en el dashboard. La selección de mes distingue SQLite de otros motores (`DashboardController.php:206-208`); no se presupone que todas las ramas no SQLite sean portables. Los reportes contienen agregados SQL y búsqueda normalizada; la referencia histórica a ILIKE no coincide con la búsqueda inspeccionada actual. `database/schema/` está vacío: no está el dump vacío de pgsql descrito en el incidente.

Elementos no representados coherentemente por las migraciones: `Nota::$fillable/$casts` incluye `porcentaje_avance`, pero la creación y alteraciones de `nota` no lo agregan; tablas `envio_boletines` y `sustitucion_docente` tienen migraciones sin modelo propio correspondiente. La existencia remota de columnas adicionales no se asumió.

### 7.3 Motor de respaldos

`RespaldoService` exporta **datos**, no esquema: obtiene tablas de `public` en pgsql, dependencias de FKs, columnas y defaults, ordena topológicamente, genera DELETE inverso e INSERT por lotes, ajusta secuencias y comprime. Tiene ramas pgsql, SQLite y ahora también MySQL; no soporte general de todos los motores configurables. En ciclos de dependencias usa orden alfabético, sin garantizar restauración satisfactoria.

Restaurar extrae SQL, comprueba marca/motor y presencia textual de BEGIN/COMMIT, crea respaldo previo y ejecuta una llamada `DB::unprepared`. Esto busca operar con un único envío compatible con pooler transaccional, pero **no se probó contra pooler ni PostgreSQL local**. La atomicidad total prometida por mensajes no se puede extrapolar a MySQL ni a todos los efectos de secuencias PostgreSQL. El backup de origen tampoco abre una transacción de snapshot consistente mientras lee varias tablas (`RespaldoService.php:21-86,112-175,317-357`).

La retención elimina archivos locales al crear un respaldo; no convierte el comando en una operación sin efectos secundarios. Se validan nombres mediante regex/basename. La cabecera guarda metadatos de destino y autor; los ZIP contienen datos escolares y autenticación si no se excluyen. No se verificó su custodia, cifrado, copia externa ni restaurabilidad efectiva.

## 8. Estado de las salvaguardas de pruebas

### Suite regular

`phpunit.xml:24-41` fuerza todas sus variables declaradas: testing, SQLite, `:memory:`, DB_URL/host/port vacíos, cache y sesión en array, correo array y cola sync. No fuerza todas las variables DB_* posibles: por ejemplo usuario/contraseña no están declarados allí. La protección depende de que ese XML se cargue y de que el bootstrap no utilice configuración cacheada incompatible.

Orden rastreado: PHPUnit carga configuración → bootstrap/autoload → TestCase::setUp → **parent::setUp → creación de aplicación y setUpTraits → RefreshDatabase → migrate:fresh** → retorna al setUp del proyecto → verifica SQLite y `:memory:`. Referencias: `tests/TestCase.php:16-34`; `vendor/laravel/framework/src/Illuminate/Foundation/Testing/Concerns/InteractsWithTestCaseLifecycle.php:96-106,222-235`; `RefreshDatabase.php:17,119`. Por tanto la afirmación histórica «aborta antes de cualquier migrate/fresh» no se sostiene para esa guarda. No se comprobó que se haya producido otro incidente.

### Suite Browser/Dusk

`phpunit.dusk.xml` fuerza SQLite y una ruta **absoluta de este equipo** hacia dusk.sqlite, APP_ENV dusk, URL loopback:8299, sesión/cache file, correo array y cola sync. Dusk selecciona `.env.dusk.<entorno>` si existe y luego `.env.dusk`; además puede copiar temporalmente ese archivo sobre `.env` (`vendor/laravel/dusk/src/Console/DuskCommand.php:268-304,382-388`). Ejecutarlo habría violado la restricción de esta fase, incluso antes de considerar las pruebas.

Orden de E2eTestCase (`tests/Browser/E2eTestCase.php:163-221`): preparación de clase/ChromeDriver → comprobar servidor por `/up` → preparar archivo → **subproceso migrate:fresh --seed --force**, con entorno heredado y sin guarda propia del destino → subproceso de escenario E2E → login centinela → marcar migrated → preparación de instancia → parent::setUp y DatabaseTruncation → finalmente comprobar conexión/archivo y disponibilidad del servidor.

El centinela no prueba identidad física de la base: usa credenciales de fixture y evalúa algunos fallos de respuesta. Su condición rechaza 419 o redirecciones que no contienen dashboard; una respuesta 200 o 500 puede escapar de ese rechazo (`E2eTestCase.php:151`). Además el login ya puede escribir sesión, limitadores y contexto; no es una sonda sin efectos.

La guarda de archivo acepta una subcadena `dusk.sqlite`, no una ruta canónica exacta. DatabaseTruncation conserva catálogos y cinco tablas Spatie mediante exceptTables; trunca negocio y resiembra. Su contrato de exclusiones y FKs debe comprobarse especialmente en PostgreSQL, no extrapolarse de SQLite.

`scripts/servidor-e2e.cmd:20-44` fuerza DB_* a SQLite, sesión file, correo array y cola sync; arranca con `--env=dusk --no-reload`. La selección del PHP toma el último directorio enumerado y tiene fallback al PATH; no garantiza la versión por sí sola. `composer e2e` limpia cache, inicia servidor en segundo plano y ejecuta Dusk. `scripts/activar-wal-dusk.php` abre SQLite y cambia el journal; tampoco se ejecutó. DuskTestCase espera ChromeDriver por socket; eso valida un puerto, no identidad de base o servidor.

**Adaptación requerida posteriormente:** guardas anteriores a traits y a todo subproceso; entorno explícito y coherente para servidor/test/Artisan; allowlist de conexión local con driver, host loopback, puerto, base, usuario y marca de laboratorio; validación de configuración resuelta y DB_URL; red sin salida hacia Supabase; usuario PostgreSQL limitado al laboratorio; prueba negativa de aislamiento antes de habilitar destrucción. No basta cambiar sqlite por pgsql en una condición.

## 9. Inventario y cobertura aparente de pruebas

Se identificaron **37 archivos `*Test.php`**: dos Unit, 30 Feature y cinco Browser. Hay **177 métodos públicos cuyo nombre empieza por `test`** (165 regulares y 12 Browser), más **48 métodos con docblock `@test`** en siete archivos Feature, sin prefijo test ni atributo Test. El anexo C detalla cada archivo. Son conteos estáticos, sin expansión de providers, descubrimiento por runner, ejecución ni medición de cobertura.

El PHPUnit instalado considera pruebas los métodos públicos con prefijo test o metadatos de atributos: `vendor/phpunit/phpunit/src/Util/Test.php:42-59` y `src/Metadata/Parser/Registry.php:29-32`. No interpreta esos docblocks mediante su parser actual. Por tanto las 48 intenciones de prueba de autorización/logging/rate limit/RLS **no constituyen cobertura ejecutable reconocida por ese mecanismo**.

| Grupo | Cobertura que su contenido intenta ejercer | Límites visibles |
|---|---|---|
| Unit/NotaServiceTest | 15 métodos de indicadores, promedios y aprobación | Extiende TestCase Laravel; no acredita contexto histórico ni PostgreSQL |
| Auth y Profile | Login, recuperación, verificación, contraseña, registro deshabilitado y perfil | No acredita configuración externa del correo o seguridad del despliegue |
| UsuarioModule, PermisoMatriz, AutorizacionPorRol | CRUD, roles/jerarquía y nombres de permisos | No demuestra restricción de todos los roles enviables por ID |
| AulaModule, AulaShowDiagnostico, MallaBloquesHorario | Clonación, edición, duplicados, pertenencia y choques | Cambios de middleware pueden contradecir expectativas históricas |
| AlumnoMatricula | Expediente, matrícula, retiro y promoción | Fixture envía estado académico; no acredita cálculo independiente |
| NotasModule, Idempotencia | Límites de actividades, cierre y consolidación; claves de negocio | No cubre por su sola existencia mezcla de alumnos/cortes/actividades ajenos |
| Fase7 | Reparación, avance y apoyo | No sustituye pruebas de todas las variantes de apoyo/disciplinarias |
| ReporteTest/Filtros, CertificadoNotas, RendimientoMined | Salidas de servicio, filtros, certificado y formato MINED | El servicio MINED no es necesariamente el endpoint que usa la interfaz |
| Authorization/* y Middleware/* | Policies, logging, rate limit, contexto RLS | 48 métodos solo @test; RLS admite explícitamente que SQLite no verifica SET de PostgreSQL |
| RespaldoServiceTest | Seis métodos; creación, restauración, retención, nombres y motor cruzado | Trabaja con tablas SQLite; no cubre snapshot, RLS, pooler, esquema/roles o atomicidad PostgreSQL |
| Browser | Login/logout (4), ciclo (3), docente (2), desbloqueo (2), reparación (1) | 12 métodos actuales, no ocho; no se arrancaron navegador ni servidor |

Hay uso extendido de RefreshDatabase en Feature, DatabaseTruncation en la base Browser y preparación manual de tablas de backup. No se encontraron pruebas específicas de cierre anual, del laboratorio PostgreSQL, de precedencia maliciosa de entorno/cache ni de la totalidad de caminos de entrada destructivos. Algunas fixtures aún envían `AnioEscolar::factory()->create(['activo' => true])` (`tests/Feature/AutorizacionPorRolTest.php:72`), aunque la migración eliminó ese campo: anticipa incompatibilidad de fixture, no un fallo ejecutado.

## 10. Diferencias entre Contexto.md y el código

| Afirmación histórica | Contraste actual |
|---|---|
| Laravel 13.8, Vite 8, Tailwind 3.1 | Rangos declarados; lock resuelve Laravel 13.25.0, Vite 8.2.1 y Tailwind 3.4.19 |
| Grupo académico principalmente auth | Actualmente auth + role y varios grupos rol.acceso/anio.modificable |
| before concede poder absoluto a dirección | AulaPolicy y AulaAsignaturaDocentePolicy restringen before a lectura; otros métodos deciden escritura |
| Horario tiene bloque/bloqueHorario | Modelo actual solo define bloqueHorario; las cargas inspeccionadas usan ese nombre |
| Guarda antes de migrate:fresh | Está después de parent::setUp y de sus traits; E2E tiene un subproceso anterior incluso a la guarda |
| Las salvaguardas impiden llegar a Supabase | No puede afirmarse: entorno dusk.local peligroso, orden insuficiente y scripts independientes |
| E2E ocho tests | Se cuentan 12 métodos Browser en cinco archivos |
| 160 tests / 491 aserciones verdes | Resultado histórico no reproducido ni extrapolable; 165 métodos regulares con prefijo test, más 48 docblocks no descubiertos |
| Estado activo→planificación permitido | AnioEscolar::puedeCambiarAPlanificacion retorna false para activo, aunque el servicio permite esa operación |
| No activar si existe otro año activo | Request/modelo lo restringe; servicio activar puede desactivar el anterior y activar el solicitado |
| Cierre solo Director/Subdirector | Policy cerrar existe, pero cambiarEstado no la invoca y su request admite configuracion.gestionar; Gestor posee ese permiso |
| Año cerrado garantiza historial inmutable | Middleware comprueba el activo, no el año asociado al recurso; también hay cascadas físicas |
| Promoción es deuda accesible a cualquier autenticado | Hay restricción de roles en rutas, pero persiste ausencia de ownership y cálculo servidor en promover |
| Actividades respetan cierre de corte | Nota::store sí consulta cierre; store/update/destroy de actividades no lo comprueban |
| Módulo de backup pgsql/SQLite | Código agrega MySQL; atomicidad y quoting requieren validación por motor |
| Backup crear es solo lectura | Lee DB, pero escribe ZIP/SQL, registra logs y elimina respaldos por retención |
| ILIKE en búsqueda de asistencia | La búsqueda actual inspeccionada no contiene ese operador; no se extrapoló la deuda antigua |
| Actividad tipo se agrega y elimina | La eliminación aparece en down de su migración, no en una segunda migración up identificada |
| Correcciones de importaciones/estado vacío | Imports y carga defensiva pertinentes están presentes en DocenteGuia/Notas; su ejecución no fue validada |

## 11. Riesgos y hallazgos preliminares

Convenciones: **confirmado estáticamente** significa que la ruta o contradicción se ve en fuentes; no implica reproducción ni daño remoto observado. **Sospecha** requiere comprobar una condición o efecto. **Pendiente de verificación** depende de información no accesible en esta fase. Severidades son preliminares y relativas al impacto descrito; en sospechas se indica prioridad de validación, no vulnerabilidad acreditada. Todas las referencias son relativas a la raíz; rangos inclusivos.

### H-01 — Guardas posteriores a operaciones destructivas

- **Módulo / severidad / estado:** pruebas; alta; confirmado estáticamente.
- **Referencias:** `tests/TestCase.php:16-34`; `tests/Browser/E2eTestCase.php:81-98,163-221`; `vendor/laravel/framework/src/Illuminate/Foundation/Testing/Concerns/InteractsWithTestCaseLifecycle.php:96-106,222-235`; `DatabaseTruncation.php:27-46`.
- **Evidencia:** parent::setUp ejecuta traits antes de las condiciones locales; prepararBaseDatos lanza migrate:fresh sin una comprobación previa propia del destino resuelto.
- **Esperado:** fallar antes de conectar/escribir/migrar/truncar en cada proceso.
- **Impacto potencial:** repetición de un incidente destructivo si XML, variables o cache dirigen al destino incorrecto.
- **Validación posterior:** laboratorio sin red externa; sustituir temporalmente las operaciones destructivas por observadores y verificar rechazo previo ante entorno/cache/destino no permitido, incluidos hijos.

### H-02 — Entorno alternativo Dusk apunta a Supabase

- **Módulo / severidad / estado:** aislamiento E2E; alta como prioridad; pendiente de verificación de resolución efectiva.
- **Referencias:** `.env.dusk.local:2,23-26` (claves APP_ENV y DB_*; valores omitidos); `.env.dusk:6,21-22`; `vendor/laravel/dusk/src/Console/DuskCommand.php:268-304,382-388`; `scripts/servidor-e2e.cmd:28-44`; `phpunit.dusk.xml:22-33`.
- **Evidencia:** archivo alternativo declara pgsql/host Supabase; Dusk prefiere archivo específico del entorno. XML y lanzador fuerzan SQLite, pero operan en distintos procesos/momentos.
- **Esperado:** ningún archivo seleccionable de pruebas ni subproceso puede resolver infraestructura real.
- **Impacto potencial:** resolución remota durante bootstrap o lanzamiento alternativo; no se afirma que XML haya sido eludido en esta sesión.
- **Validación posterior:** matriz de precedencia en copia aislada, incluyendo ejecución directa, composer, --env, variables heredadas y cache, sin credenciales reales.

### H-03 — Centinela y guarda de archivo insuficientes

- **Módulo / severidad / estado:** E2E; media; confirmado estáticamente.
- **Referencias:** `tests/Browser/E2eTestCase.php:85-86,107-158,167-170`.
- **Evidencia:** valida nombre por subcadena; login rechaza 419 y ciertas redirecciones, pero no exige éxito/redirect exacto y puede aceptar 200/500. Se ejecuta después de preparar la base.
- **Esperado:** ruta canónica o identidad inequívoca de laboratorio y fallo cerrado frente a cualquier respuesta inesperada, antes de efectos destructivos.
- **Impacto potencial:** falsa confianza de que servidor/tests comparten una base segura.
- **Validación posterior:** respuestas simuladas 200/302/419/500 y dos destinos locales distintos; comprobar rechazo sin escrituras previas.

### H-04 — Contrato RLS incompatible y no instalado por migraciones normales

- **Módulo / severidad / estado:** persistencia/RLS; media para la inconsistencia; confirmado estáticamente, eficacia remota pendiente.
- **Referencias:** `app/Http/Middleware/SetSupabaseRLSContext.php:17-36`; `database/migrations/2026_11_09_000001_enable_rls_all_tables.sql:16-29`; `vendor/laravel/framework/src/Illuminate/Database/Migrations/Migrator.php:578-586`.
- **Evidencia:** escribe JSON para roles, SQL hace cast a text[]; SET LOCAL no está rodeado por una transacción de request en el middleware; archivo SQL no entra en el glob PHP del migrador.
- **Esperado:** formato y vida del contexto compatibles con policies y pooler; instalación reproducible explícita.
- **Impacto potencial:** rechazo de consultas o ausencia efectiva de controles si el rol propietario/bypass omite RLS. No se infiere el rol remoto.
- **Validación posterior:** dos usuarios sintéticos, rol PostgreSQL sin bypass, transacciones y reconexiones; comparar contexto antes/durante consultas; inspeccionar catálogos locales.

### H-05 — Middleware puede ejecutar dos veces el controlador

- **Módulo / severidad / estado:** middleware RLS; media; confirmado estáticamente.
- **Referencias:** `app/Http/Middleware/SetSupabaseRLSContext.php:39-47`; registro global en `bootstrap/app.php:34-36`.
- **Evidencia:** el try incluye return $next; ante Throwable de cualquier capa posterior, catch vuelve a llamar $next.
- **Esperado:** una sola ejecución del pipeline por request; errores posteriores no deben reintentar la acción implícitamente.
- **Impacto potencial:** duplicación de efectos parcialmente realizados, cambio de error observado y escrituras repetidas.
- **Validación posterior:** acción ficticia que incrementa contador y lanza excepción; observar un único intento, sin datos reales.

### H-06 — Notas permite matrículas y cortes sin correspondencia de contexto

- **Módulo / severidad / estado:** calificaciones; alta; confirmado estáticamente en la capa de aplicación.
- **Referencias:** `app/Http/Controllers/NotaController.php:241-306,319-344`; `app/Services/NotaService.php:14-38`; migración `2026_08_13_071628_create_notas_table.php:11-18`.
- **Evidencia:** autoriza la asignación; recorre IDs de matrícula del request sin restringirlos al aula/año/estado. El corte solo debe existir. Las FKs simples aceptan combinaciones entre entidades existentes de contextos diferentes.
- **Esperado:** matrícula activa del aula/año de la asignación, corte del mismo año y valores válidos antes de escribir.
- **Impacto potencial:** docente autorizado para una asignación registra notas de otro estudiante/año; contaminación de historial, condicionada a controles de DB efectivos.
- **Validación posterior:** dos aulas/años y alumnos sintéticos; sustituir claves del lote y corte, esperar rechazo y ausencia de cambios.

### H-07 — Actividades ajenas y corte cerrado sin control equivalente

- **Módulo / severidad / estado:** actividades/notas; alta; confirmado estáticamente en aplicación.
- **Referencias:** `app/Http/Controllers/ActividadEvaluativaController.php:78-185`; `routes/web.php:193-195`; `app/Policies/AulaAsignaturaDocentePolicy.php:136-161`.
- **Evidencia:** update/destroy autorizan $asignacion pero operan sobre $actividad independientemente enlazada; no comprueban pertenencia entre ambos. No consultan CorteCerrado en los tres métodos de escritura. La policy calificar tampoco lo verifica.
- **Esperado:** validar asociación actividad–asignación–corte/año y respetar bloqueo en todos los caminos que alteren notas.
- **Impacto potencial:** editar/borrar actividades ajenas y alterar consolidado cerrado; destroy borra notas de la actividad y recalcula usando la asignación de la URL.
- **Validación posterior:** actividad de otra asignación y corte bloqueado; comprobar 403/422 y datos intactos por cada verbo.

### H-08 — Guardado parcial puede desincronizar consolidado

- **Módulo / severidad / estado:** notas; media; confirmado estáticamente para lotes parciales.
- **Referencias:** `app/Http/Controllers/NotaController.php:280-311`; `resources/views/academico/notas/evaluar.blade.php:71`; `planilla.blade.php:68`.
- **Evidencia:** suma solo los valores enviados/no vacíos, conserva otras NotaActividad persistidas y usa esa suma para Nota. Además convierte negativos mediante abs y limita máximos en backend, mientras los cálculos inline no comparten toda esa normalización.
- **Esperado:** contrato explícito de reemplazo o parche; consolidado igual a las notas individuales persistidas; validación y cálculo coherentes.
- **Impacto potencial:** total menor al real al guardar un subconjunto/vacío; diferencias entre pantalla y persistencia.
- **Validación posterior:** dos actividades con notas previas; actualizar solo una, vaciar otra y comparar registros, suma persistida y total mostrado.

### H-09 — Año activo no protege el año del recurso; bloqueo de administración sin activo

- **Módulo / severidad / estado:** ciclo/historial; alta; confirmado estáticamente.
- **Referencias:** `app/Http/Middleware/EnsureAnioEscolarModificable.php:18-39`; `routes/web.php:128-132,186-195`; `app/Http/Controllers/SolicitudEdicionNotaController.php:62-80`.
- **Evidencia:** obtiene únicamente obtenerActivo; si existe otro activo deja continuar sobre un recurso histórico. Si no existe activo bloquea también crear/activar año y operaciones administrativas que comparten middleware. El chequeo es_cerrado sobre una consulta de estado activo no protege el recurso.
- **Esperado:** reglas según el año del objeto y excepciones deliberadas para administrar/abrir un ciclo.
- **Impacto potencial:** modificación/desbloqueo de historia cerrada; imposibilidad de arrancar un nuevo ciclo desde la UI después del cierre del único activo.
- **Validación posterior:** año cerrado A y activo B; luego ningún activo; intentar escritura histórica, creación y activación con actores autorizados.

### H-10 — Promoción confía en el cliente y no valida propiedad; remisión sin persistencia

- **Módulo / severidad / estado:** prematrícula; alta; confirmado estáticamente.
- **Referencias:** `app/Http/Controllers/PrematriculaController.php:88-142,149-153`; `routes/web.php:100-102`.
- **Evidencia:** basta no enviar exactamente el estado de reparación bloqueante; no recalcula aprobación ni autoriza matrícula. El grupo admite varios roles. Grado/año siguiente se decide por ID mayor; remitir devuelve éxito sin actualizar expediente.
- **Esperado:** validar autoridad sobre aula, notas/reparación completas, destino por orden académico/modalidad, cupo y estado; remisión debe tener efecto comprobable.
- **Impacto potencial:** promoción indebida o de otro aula, destino incorrecto, sobrescritura de matrícula futura y falsa confirmación de bloqueo.
- **Validación posterior:** omitir/manipular estado, matrícula ajena, IDs no cronológicos, cupo lleno y registro previo; comprobar persistencia real de remisión.

### H-11 — Exportación masiva omite autorización del recurso

- **Módulo / severidad / estado:** boletines/PDF; alta; confirmado estáticamente en aplicación.
- **Referencias:** `app/Http/Controllers/BoletinPdfController.php:105-162,321-338`; `routes/web.php:220`; comparar métodos individuales `BoletinPdfController.php:30-100`.
- **Evidencia:** valida existencia de aula y genera documentos de todas sus matrículas sin authorize sobre aula o matrícula; el helper de generación tampoco lo hace. Ruta exige auth/role pero no propiedad.
- **Esperado:** aplicar al lote los controles de lectura de documentos individuales y delimitar corte/año.
- **Impacto potencial:** usuario operativo descarga documentos de otro aula si DB no impide la lectura.
- **Validación posterior:** docente de aula A solicita lote de B por GET y POST; verificar rechazo y ausencia de ZIP descargable.

### H-12 — Apoyo familiar y disciplina carecen de autorización suficiente

- **Módulo / severidad / estado:** seguimiento; alta; confirmado estáticamente en aplicación.
- **Referencias:** `app/Http/Controllers/ApoyoFamiliarController.php:74-104`; `app/Http/Controllers/IncidenciaDisciplinariaController.php:13-35,41-94`; `routes/web.php:225-241`.
- **Evidencia:** apoyo escribe claves de matrícula del request sin comprobar aula/rol/corte relacionado; disciplina lista globalmente y update cambia cualquier incidencia sin comprobar rol coordinador/propiedad. Store solo exige un perfil docente.
- **Esperado:** policy y alcance de matrícula/modalidad/aula/año en lectura/escritura; resolución disciplinaria limitada al actor competente.
- **Impacto potencial:** lectura de incidencias sensibles o alteración de evaluación familiar/resoluciones por otro usuario operativo.
- **Validación posterior:** matriz de roles con recursos propios/ajenos e históricos; comprobar HTTP y persistencia.

### H-13 — Borrado de asistencia contrasta materia, no aula

- **Módulo / severidad / estado:** asistencia de asignatura; alta; confirmado estáticamente en aplicación.
- **Referencias:** `app/Http/Controllers/AsistenciaAsignaturaController.php:120-138`.
- **Evidencia:** destroy autoriza asignación y compara únicamente asignatura_id; no verifica matrícula/aula/año de la incidencia.
- **Esperado:** limitar la incidencia a matrículas de la asignación autorizada.
- **Impacto potencial:** borrar una incidencia de otra sección con la misma materia.
- **Validación posterior:** dos aulas con la misma asignatura y docentes diferentes; intercambiar incidencia y confirmar rechazo.

### H-14 — Autorización específica de cierre anual desconectada

- **Módulo / severidad / estado:** año escolar; alta; confirmado estáticamente.
- **Referencias:** `app/Http/Controllers/Academico/AnioEscolarController.php:114-126`; `app/Http/Requests/AnioEscolar/CambiarEstadoAnioEscolarRequest.php:12-14`; `app/Policies/AnioEscolarPolicy.php:63-67`; `database/seeders/PermisoSeeder.php:136-137`.
- **Evidencia:** cambiarEstado no invoca cerrar policy; request acepta configuracion.gestionar. Gestor tiene ese permiso y está admitido por las rutas. authorizeResource cubre acciones resource, no ese método adicional.
- **Esperado:** cerrar exclusivamente por Dirección/Subdirección según contrato documentado.
- **Impacto potencial:** Gestor puede solicitar cierre si se satisfacen las validaciones académicas.
- **Validación posterior:** año sintético listo para cerrar, Gestor contra endpoint real; esperar 403 y estado intacto.

### H-15 — Rutas apuntan a acciones inexistentes y rutas resource susceptibles de sombreado

- **Módulo / severidad / estado:** navegación/HTTP; media; confirmado estáticamente para métodos ausentes; sospecha para sombreado.
- **Referencias:** `routes/web.php:94-95,114-131,145-149`; `app/Http/Controllers/MatriculaController.php`; `AulaAsignaturaController.php`; `AulaController.php:51`; `vendor/laravel/framework/src/Illuminate/Routing/Controller.php`.
- **Evidencia:** MatriculaController no tiene edit/update aunque las rutas los nombran. destroyAsignatura se enruta a AulaAsignaturaController, que no lo define; existe en AulaController. Además resource de lectura registra show antes de resource create para aulas/años.
- **Esperado:** cada ruta ejecuta el método correcto y el literal create no se interpreta como ID.
- **Impacto potencial:** endpoints inaccesibles/errores al editar o borrar; enlaces que muestran un recurso inexistente.
- **Validación posterior:** inspección de rutas registradas y requests locales a cada literal/verbo; no se ejecutó route:list aquí.

### H-16 — Cobertura de autorización aparente no descubierta por PHPUnit

- **Módulo / severidad / estado:** calidad/pruebas; media; confirmado estáticamente.
- **Referencias:** `tests/Feature/Authorization/NotaPolicyTest.php:50-52` y los siete archivos listados en anexo C; `vendor/phpunit/phpunit/src/Util/Test.php:42-59`; `src/Metadata/Parser/Registry.php:29-32`.
- **Evidencia:** 48 métodos con @test, sin prefijo test ni atributo; parser instalado solo de atributos. Hay además uso de Nota::factory() en NotaPolicyTest, sin factory ni HasFactory en Nota (`app/Models/Nota.php:9`).
- **Esperado:** todas las pruebas que se declaran deben ser descubribles y sus fixtures construibles.
- **Impacto potencial:** omisión silenciosa de controles críticos en la suite y fallos de preparación cuando se habiliten.
- **Validación posterior:** tras aislar laboratorio, listar descubrimiento, corregir fixtures en fase autorizada y contrastar métodos/ejecuciones.

### H-17 — Integridad concurrente no protegida por las comprobaciones de formulario

- **Módulo / severidad / estado:** matrícula/año/actividades; prioridad media; sospecha.
- **Referencias:** `app/Http/Requests/StoreMatriculaRequest.php:18-34`; `app/Http/Controllers/MatriculaController.php:102-111`; `database/migrations/2026_08_12_171835_create_matriculas_table.php:11-19`; `2026_11_04_000001_update_anio_escolar_add_estados_y_cierre.php:26-27`; `app/Http/Controllers/ActividadEvaluativaController.php:91-112`; `app/Services/AnioEscolarService.php:41-51`.
- **Evidencia:** unique de validación y conteo de cupo preceden insert sin bloqueo; no se identificó unique persistente alumno/año ni exclusión de múltiples activos; suma de pesos y create separados.
- **Esperado:** invariantes atómicas ante concurrencia, además de validación HTTP.
- **Impacto potencial:** doble matrícula, sobrecupo, exceso de actividades o más de un activo; índices remotos adicionales podrían cambiar el resultado.
- **Validación posterior:** dos transacciones locales concurrentes y revisión del catálogo de constraints del laboratorio.

### H-18 — Historial expuesto a cascadas al editar/borrar aulas

- **Módulo / severidad / estado:** aulas/historial; alta; confirmado estáticamente.
- **Referencias:** `app/Services/AulaService.php:35-62,76-84`; `app/Http/Controllers/AulaController.php:251-255,266-270`; migraciones `2026_08_13_071628_create_notas_table.php:13-15` y `2026_08_28_155727_create_actividad_evaluativa_table.php:18-19`.
- **Evidencia:** cambiar grado elimina/recrea asignaciones; borrar aula forceDelete de matrículas; cascadas eliminan dependientes. Actualizar aula y sincronizar no están en una transacción conjunta en update.
- **Esperado:** conservar registros académicos existentes y validar explícitamente si la estructura puede cambiar; fallo atómico de toda la operación.
- **Impacto potencial:** pérdida de notas/actividades/asistencias y estado parcialmente actualizado, especialmente sobre datos históricos (H-09).
- **Validación posterior:** aula sintética con historia completa; cambio de grado, eliminación y fallo inducido a mitad; comprobar retención e integridad.

### H-19 — Cálculo final y reparación usan criterios diferentes

- **Módulo / severidad / estado:** cierre/reparación/promoción; prioridad alta; sospecha de incumplimiento de regla académica.
- **Referencias:** `app/Services/NotaService.php:83-91,122-129`; `app/Models/AnioEscolar.php:339-365`; `app/Http/Controllers/ExamenReparacionController.php:34-54`; `app/Http/Controllers/PrematriculaController.php:60-73`.
- **Evidencia:** NotaService exige cuatro cortes para NF y su resumen consulta cortes del año activo; cierre evalúa la nota del IV y basta existencia de reparación; listado de reparación toma cualquier nota de corte <60; prematrícula promedia cortes presentes. No se ve una única regla final usada en los cuatro caminos.
- **Esperado:** especificación institucional única para notas faltantes, NF, grados auto-promovidos, reparación y certificado histórico.
- **Impacto potencial:** estudiantes listados/cerrados/promovidos con resultados contradictorios. El contrato pedagógico exacto requiere confirmación.
- **Validación posterior:** tabla de decisión aprobada y casos de cuatro cortes, incompletos, reparación y cambio de año activo; comparar cada salida.

### H-20 — Desfase modelo/esquema de nota y componentes desconectados

- **Módulo / severidad / estado:** persistencia/arquitectura; media; confirmado estáticamente en repositorio.
- **Referencias:** `app/Models/Nota.php:17-25`; `database/migrations/2026_08_13_071628_create_notas_table.php:11-19`; `app/Services/CitaPsicologiaService.php:12-16,77-94`; `app/Http/Requests/StoreNotaRequest.php:11`; `UpdateMatriculaRequest.php:7`.
- **Evidencia:** porcentaje_avance declarado en Nota sin migración correspondiente sobre esa tabla; servicio/request de cita y StoreNotaRequest/UpdateMatriculaRequest sin consumidor encontrado. NotaController recibe Request genérico.
- **Esperado:** esquema reconstruible y validadores realmente conectados al flujo que protegen.
- **Impacto potencial:** laboratorio diferente del remoto, funcionalidad de preescolar incompleta y falsa impresión de validación/psicología implementada.
- **Validación posterior:** comparar columnas construidas desde cero con modelo y fixture; rastrear puntos de entrada antes de declarar código muerto definitivamente.

### H-21 — Respaldo sin snapshot; promesa de restauración total no demostrada por motor

- **Módulo / severidad / estado:** respaldos; prioridad alta; sospecha sobre recuperabilidad efectiva.
- **Referencias:** `app/Services/RespaldoService.php:21-86,112-175,317-357,485-503,582-596`; `tests/Feature/RespaldoServiceTest.php:107-218`.
- **Evidencia:** lee tablas por bloques sin snapshot de origen; secuencias se restauran con setval; ciclos FK se ordenan alfabéticamente; rollback se afirma genéricamente y hay soporte MySQL además de pgsql/SQLite.
- **Esperado:** recuperación verificable de conjunto consistente con contrato explícito por motor y efectos de secuencias/retención conocidos.
- **Impacto potencial:** dump lógicamente inconsistente, restauración fallida o diferencias tras fallo; no hay ensayo PostgreSQL que lo descarte.
- **Validación posterior:** fixtures con escrituras concurrentes, ciclos, tablas sin id, fallos intermedios y secuencias; ensayo exclusivamente en bases desechables y verificación de snapshot resultante.

### H-22 — Scripts de diagnóstico fuera de las guardas

- **Módulo / severidad / estado:** herramientas locales; alta; confirmado estáticamente.
- **Referencias:** `scripts/diagnostico-alumno.php:6-14,30-44`; `scripts/verificar-supabase.php:6-9` (valores deliberadamente omitidos).
- **Evidencia:** primer script carga aplicación activa, siembra y crea cuentas; segundo conecta mediante PDO con literales a pooler. Ninguno está protegido por Tests/TestCase o phpunit.xml al ejecutarse directamente.
- **Esperado:** diagnóstico seguro con destino explícito de laboratorio, sin secretos incrustados ni escrituras implícitas.
- **Impacto potencial:** acceso o modificación accidental de Supabase al seguir instrucciones de diagnóstico; posible exposición de credenciales en fuentes.
- **Validación posterior:** revisión privada de parámetros y clasificación del secreto por el propietario; en laboratorio, observadores que demuestren rechazo previo a conexión. No ejecutar estos scripts para verificarlo ahora.

### H-23 — Asignación de roles no restringida por actor en backend

- **Módulo / severidad / estado:** usuarios; prioridad alta; sospecha condicionada a roles existentes y semántica de IDs.
- **Referencias:** `app/Http/Controllers/UsuarioController.php:134-172,204-241`; `app/Policies/UsuarioPolicy.php:32-63`.
- **Evidencia:** roles solo se valida como array, sin regla por elemento ni allowlist dependiente del actor; se pasa directamente a assignRole/syncRoles. Los checks de Dirección/Subdirección solo comparan nombres exactos y unicidad, no autoridad para concederlos. La policy protege el estado actual de la cuenta objetivo, no el rol solicitado.
- **Esperado:** Secretaría/Gestor no pueden otorgar capacidades superiores usando nombres, alias o IDs de roles fuera de su autoridad.
- **Impacto potencial:** concesión indebida de privilegios si una representación alternativa es aceptada o no existe una cuenta superior que active el chequeo; no se declara explotación confirmada.
- **Validación posterior:** matriz actor–rol solicitado, incluyendo enteros de ID, nombres, alias y múltiples roles, con/sin cuentas superiores existentes; verificar persistencia y rechazo.

### H-24 — Permisos granulares y scopes de reportes no se aplican de forma uniforme

- **Módulo / severidad / estado:** reportes; prioridad alta; sospecha de acceso cruzado.
- **Referencias:** `app/Http/Controllers/ReporteController.php:35-96,100-116`; `routes/web.php:245-267`; `database/seeders/PermisoSeeder.php:38-60`.
- **Evidencia:** autorizarReportes permite acceso general por roles/permisos amplios; no contrasta sistemáticamente el permiso granular de cada endpoint. Para coordinador/guía sin perfil/aula no impone siempre un filtro de rechazo. Compara nombres reportes.* sin el prefijo academico.* real.
- **Esperado:** permiso correspondiente y alcance obligatorio por aula/modalidad/asignación, incluso si falta perfil.
- **Impacto potencial:** filtros manipulables o reportes más amplios que la matriz institucional. Los métodos tienen consultas diversas y requieren rastreo individual.
- **Validación posterior:** matriz por endpoint y rol, docente sin aula/perfil, coordinador sin modalidad, filtros contradictorios e IDs ajenos; comprobar datos y no solo HTTP.

Observaciones de calidad adicionales: N+1 visible en PrematriculaController (consulta notas por matrícula), ActividadEvaluativaController::recalcularNotasParcial (suma/indicador/upsert por alumno), ExamenReparacionController (notas por matrícula) y validaciones de cierre (nota por asignación/matrícula). Son patrones estáticos; costo real y planes quedan pendientes. Hay lógica duplicada en reportes inline/servicio y alias de roles en middleware/trait/controladores. Controller::formatearError (`app/Http/Controllers/Controller.php:12-25`) registra excepción y, si APP_DEBUG está activo, devuelve detalles técnicos; no se verificó su exposición en producción. Tailwind 4 plugins aparentemente no usados y Alpine duplicado entre dependencies/devDependencies son candidatos de limpieza, no fallos confirmados ni dependencias vulnerables declaradas.

## 12. Información que no pudo verificarse

- Conexión efectiva de Laravel y subprocesos, cache de configuración y variables heredadas; no se inició la aplicación para resolverlos.
- Versión PostgreSQL remota/local operativa, tablas/filas actuales, esquema real y migraciones aplicadas; los 44 objetos históricos no se verificaron.
- RLS habilitado por tabla, policies/funciones instaladas, owners, roles PostgreSQL, BYPASSRLS, permisos API, esquemas auth/storage, triggers, extensiones e índices manuales.
- Modo efectivo del pooler, persistencia, límites y comportamiento bajo concurrencia/reconexión.
- Resultados actuales de pruebas, cobertura de líneas/ramas, funcionamiento de flujos, PDFs, correo, build o navegador. No se reutilizó `.phpunit.result.cache` como resultado actual.
- Recuperabilidad, contenido, antigüedad y copias externas de backups; el SQL no rastreado no se ejecutó ni se consideró confiable.
- Seguridad de despliegue (TLS, headers, permisos de archivos, logs, APP_DEBUG efectivo, cron y supervisión) y versiones vulnerables publicadas; no hubo consultas de red.
- Regla pedagógica definitiva para cierre, promoción, notas faltantes, reparación y modalidades; las contradicciones requieren decisión institucional antes de corregir.

## 13. Recomendaciones para preparar el laboratorio

Estas son propuestas para una fase autorizada, no operaciones realizadas ni comandos listos para ejecutar sobre la configuración actual.

1. Definir PostgreSQL local independiente, base y usuario exclusivos de laboratorio, datos sintéticos y privilegios sin acceso a otras bases. Mantener Supabase fuera de alcance mediante controles de red y ausencia de credenciales reales en los procesos.
2. Inventariar herramientas disponibles por ruta absoluta y elegir PHP de Laragon verificado; confirmar PostgreSQL y utilidades sin arrancar automáticamente la aplicación. No asumir que el PHP del PATH sirve por su versión.
3. Diseñar primero la guarda anterior a bootstrap destructivo/traits/subprocesos, allowlist de destino y marca inequívoca del laboratorio. Proteger también seeder, scripts, comandos de restauración y servidor E2E. No relajar la guarda global para admitir cualquier pgsql.
4. Separar configuración de servidor E2E y runner, con entorno hijo explícito y sin herencia de secretos; revisar `.env.dusk.local`, selección de Dusk y cache. Sustituir el login centinela por verificación de identidad local previa a efectos, manteniendo una comprobación funcional adicional si se necesita.
5. Demostrar rechazo de todos los destinos no permitidos con dobles/instrumentación y sin acceso remoto; solo después autorizar migración/truncamiento en base desechable. Registrar conexión con datos mínimos sin revelar secretos.
6. Reconstruir desde migraciones en vacío, inventariar schema, comparar modelos/constraints y decidir cómo representar RLS SQL manual. Separar pruebas de reglas de aplicación de pruebas RLS con rol sin bypass. No importar el dump desconocido como primer paso.
7. Sembrar fixtures sintéticos propios del laboratorio; revisar que E2eSeeder/DatabaseSeeder llaman UsuarioSeeder y que E2eScenarioSeeder preserva catálogos. Las cuentas y contraseñas de fixtures no deben alcanzar otro entorno.
8. Establecer política de limpieza por conexión y privilegios; validar diferencias de TRUNCATE/FKs/transactions/seq entre SQLite y pgsql. Conservar SQLite como suite rápida si se acuerda, añadiendo integración PostgreSQL explícita.
9. Resolver descubrimiento de pruebas y fixtures antes de usar su número como indicador. Preparar casos negativos de ownership, historia y concurrencia, y descargar/aislar recursos frontend para E2E reproducible si el laboratorio no tendrá Internet.
10. Ensayar backups con esquema/datos exclusivamente sintéticos, verificación posterior completa y restauración de fallo. Fijar destino de archivos distinto de los respaldos operativos; no activar schedule:work por defecto.

## 14. Propuesta de siguientes fases

| Fase propuesta | Resultado revisable / condición de salida |
|---|---|
| SGA-01 — Diseño y preparación segura del laboratorio | Plan de aislamiento, PostgreSQL local, credenciales sintéticas y guardas demostradas antes de cualquier destrucción; requiere autorización expresa |
| SGA-02 — Esquema e integridad | Reconstrucción verificable, diferencias modelo/migración/RLS, invariantes y constraints; datos sintéticos |
| SGA-03 — Autenticación y autorización | Matriz institucional aprobada y pruebas negativas por endpoint/recurso/rol/año |
| SGA-04 — Evaluación y ciclo escolar | Una regla de NF/reparación/promoción/cierre, inmutabilidad y concurrencia verificadas |
| SGA-05 — Flujos funcionales e integración | Matrícula, estructura, horarios, asistencia, apoyo, disciplina e historial en laboratorio |
| SGA-06 — E2E, reportes y recuperación | Navegador, PDF/ZIP, reportes históricos y restauraciones con evidencia real |
| SGA-07 — Remediación priorizada y regresión | Correcciones autorizadas, trazabilidad a hallazgos, comprobaciones apropiadas y deuda residual documentada |

Los identificadores posteriores a SGA-01 son una propuesta organizativa, no trabajo autorizado. Esta intervención termina con el informe; no se instala PostgreSQL ni se continúa automáticamente.

## 15. Confirmación de cumplimiento de restricciones

**Única modificación realizada:** creación de `docs/auditoria/SGA_00_RECONOCIMIENTO.md`. Se preservaron modificaciones y archivos preexistentes. No se cambió código, configuración, .env, migraciones, seeders, factories ni dependencias. No se ejecutaron pruebas, Artisan, migraciones, seeders, restauraciones, truncamientos o eliminación de datos. No se conectó a Supabase ni a otra base, no se inició servidor/worker/scheduler, no se instalaron paquetes y no se realizaron commits, resets o cambios de rama. La verificación CLI se limitó a versiones/extensiones y a scripts propios de lectura de texto/metadatos, sin autoload del proyecto.

**Excepción de presentación:** no puede declararse cumplimiento íntegro de la prohibición de mostrar cadenas de conexión/contraseñas: una búsqueda inicial devolvió un DSN de diagnóstico sin contraseña, y lecturas de fuentes mostraron la contraseña sintética del fixture E2E. No se reproducen en este informe; no se mostraron valores de contraseñas de producción ni claves/tokens de los archivos .env. Después se filtraron esas inspecciones para devolver únicamente nombres de variables, clasificaciones y referencias de línea. No se utilizaron esas credenciales ni se realizó conexión alguna.

La comprobación final de estado y formato se limitó al archivo entregado y a Git en modo lectura: 15 secciones, 24 hallazgos y tres anexos; sin espacios finales. El estado final conserva las seis eliminaciones documentales y los archivos no rastreados previos, y agrega únicamente el informe. `git diff --check` no señaló problemas en los cambios rastreados; el formato del archivo nuevo se revisó por separado. **SGA-01 queda pendiente de autorización del usuario.**

## Anexos de inventario

Los anexos siguientes se extraen estáticamente de nombres, firmas, relaciones y manifiestos. Enumerar un componente no implica haber validado todos sus caminos ni su funcionamiento.


### Anexo A. Componentes por archivo

#### Controladores y acciones p?blicas

| Archivo | Firmas / relaciones |
|---|---|
| `app/Http/Controllers/Academico/AnioEscolarController.php` | __construct, index, create, store, show, edit, update, cambiarEstado, destroy, activo, validacionesCierre |
| `app/Http/Controllers/ActividadEvaluativaController.php` | index, store, update, destroy |
| `app/Http/Controllers/AlumnoController.php` | index, create, store, show, edit, update, destroy, misAlumnos |
| `app/Http/Controllers/ApoyoFamiliarController.php` | index, store |
| `app/Http/Controllers/ApoyoPadresController.php` | index, store, destroy |
| `app/Http/Controllers/AsignaturaController.php` | index, store, update, destroy |
| `app/Http/Controllers/AsistenciaAsignaturaController.php` | create, store, destroy |
| `app/Http/Controllers/AsistenciaAulaController.php` | create, store |
| `app/Http/Controllers/AsistenciaPersonalController.php` | index, marcarLlegada |
| `app/Http/Controllers/AulaAsignaturaController.php` | store, update, asignarMasivo |
| `app/Http/Controllers/AulaController.php` | __construct, destroyAsignatura, index, show, create, store, edit, update, destroy, indexAsignaciones, showAsignaciones, indexHorarios |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | create, store, destroy |
| `app/Http/Controllers/Auth/ConfirmablePasswordController.php` | show, store |
| `app/Http/Controllers/Auth/EmailVerificationNotificationController.php` | store |
| `app/Http/Controllers/Auth/EmailVerificationPromptController.php` | __invoke |
| `app/Http/Controllers/Auth/NewPasswordController.php` | create, store |
| `app/Http/Controllers/Auth/PasswordController.php` | update |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | create, store |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | create, store |
| `app/Http/Controllers/Auth/VerifyEmailController.php` | __invoke |
| `app/Http/Controllers/AvanceContenidoController.php` | index, store, destroy |
| `app/Http/Controllers/BloqueHorarioController.php` | index, store, destroy, clonar, generarMasivo, destroyJornada |
| `app/Http/Controllers/BoletinController.php` | __construct, index, aprobarBoletin, show, constancia |
| `app/Http/Controllers/BoletinPdfController.php` | __construct, boletin, constancia, certificado, masivo |
| `app/Http/Controllers/Controller.php` | Clase base / sin relaci?n detectada |
| `app/Http/Controllers/CorteEvaluativoController.php` | index, update |
| `app/Http/Controllers/DashboardController.php` | index, storeAviso, updateAviso, destroyAviso |
| `app/Http/Controllers/DocenteGuiaController.php` | misAlumnos, rendimiento, miHorario, detallesMiAula |
| `app/Http/Controllers/ExamenReparacionController.php` | __construct, index, store, destroy |
| `app/Http/Controllers/GestorBoletinController.php` | bandeja |
| `app/Http/Controllers/GrupoMateriaController.php` | index, store, update, destroy, asignarMaterias |
| `app/Http/Controllers/HorarioController.php` | index, store, destroy |
| `app/Http/Controllers/IncidenciaDisciplinariaController.php` | index, store, update |
| `app/Http/Controllers/MallaCurricularController.php` | index, store, destroy, actualizarHorasGrado, update, clonarMalla |
| `app/Http/Controllers/MatriculaController.php` | index, create, store, retirar, reactivar, destroy |
| `app/Http/Controllers/NotaController.php` | __construct, index, create, evaluar, store, cerrarParcial, solicitarDesbloqueo |
| `app/Http/Controllers/PrematriculaController.php` | index, promover, remitir |
| `app/Http/Controllers/ProfileController.php` | edit, update, destroy |
| `app/Http/Controllers/ReporteController.php` | __construct, asignaturasAprobadas, escalas, index, controlNotas, notasGlobales, notasPendientes, asistenciaGlobal, estadisticasAsistencia, asistenciaPorSeccion, asistenciaSeccionRango, estadisticasPorEstudiante, reporteMinedDetallado, notasPorAsignatura, rendimientoCorte, historialPorEstudiante, mined, avanceProgramatico, estudiantes, padres, misClases, miAula |
| `app/Http/Controllers/RespaldoController.php` | __construct, index, store, descargar, destroy, restaurar |
| `app/Http/Controllers/SolicitudEdicionNotaController.php` | index, aprobar, rechazar |
| `app/Http/Controllers/UsuarioController.php` | index, create, edit, store, update, destroy, resetPassword |
| `app/Http/Controllers/VisorHorarioController.php` | index, docentes, horarioDocente, aulas, horarioAula |

#### Modelos y relaciones declaradas

| Archivo | Firmas / relaciones |
|---|---|
| `app/Models/ActividadEvaluativa.php` | belongsTo AulaAsignaturaDocente, belongsTo CorteEvaluativo, hasMany NotaActividad |
| `app/Models/Alumno.php` | belongsTo Usuario, hasMany Matricula |
| `app/Models/AnioEscolar.php` | hasMany CorteEvaluativo, hasMany Aula, hasMany Matricula, hasMany AulaAsignaturaDocente, belongsTo Usuario |
| `app/Models/ApoyoPadres.php` | belongsTo Aula |
| `app/Models/Asignatura.php` | belongsTo GrupoMateria, hasMany MallaCurricular, hasMany AulaAsignaturaDocente |
| `app/Models/AsistenciaAsignatura.php` | belongsTo Matricula, belongsTo Asignatura, belongsTo BloqueHorario |
| `app/Models/AsistenciaAula.php` | belongsTo Matricula |
| `app/Models/AsistenciaPersonal.php` | belongsTo Usuario |
| `app/Models/Aula.php` | belongsTo Docente, belongsTo Grado, belongsTo Modalidad, belongsTo AnioEscolar, hasMany Matricula, hasMany AulaAsignaturaDocente, hasMany ApoyoPadres |
| `app/Models/AulaAsignaturaDocente.php` | belongsTo Aula, belongsTo Asignatura, belongsTo Docente, belongsTo AnioEscolar, hasMany Horario, hasMany CorteCerrado, hasMany ActividadEvaluativa, hasMany AvanceContenido, hasMany Nota |
| `app/Models/AvanceContenido.php` | belongsTo AulaAsignaturaDocente |
| `app/Models/Aviso.php` | belongsTo Usuario, belongsTo Modalidad |
| `app/Models/BloqueHorario.php` | belongsTo Modalidad, hasMany Horario |
| `app/Models/Boletin.php` | belongsTo Matricula, belongsTo CorteEvaluativo |
| `app/Models/CorteCerrado.php` | belongsTo AulaAsignaturaDocente, belongsTo CorteEvaluativo, belongsTo Usuario |
| `app/Models/CorteEvaluativo.php` | belongsTo AnioEscolar, hasMany Nota, hasMany Boletin |
| `app/Models/Docente.php` | belongsTo Usuario, belongsTo Modalidad, belongsTo Modalidad, hasMany Aula, hasMany AulaAsignaturaDocente |
| `app/Models/EvaluacionFamiliar.php` | belongsTo Matricula, belongsTo CorteEvaluativo |
| `app/Models/ExamenReparacion.php` | belongsTo Matricula, belongsTo Asignatura |
| `app/Models/Grado.php` | belongsTo Modalidad, hasMany MallaCurricular, hasMany Aula |
| `app/Models/GrupoMateria.php` | hasMany Asignatura |
| `app/Models/Horario.php` | belongsTo AulaAsignaturaDocente, belongsTo BloqueHorario |
| `app/Models/IncidenciaDisciplinaria.php` | belongsTo Matricula, belongsTo Docente, belongsTo Usuario |
| `app/Models/IndicadorLogro.php` | belongsTo Modalidad, belongsTo Grado, belongsTo Grado |
| `app/Models/MallaCurricular.php` | belongsTo Grado, belongsTo Asignatura |
| `app/Models/Matricula.php` | belongsTo Alumno, belongsTo Aula, belongsTo AnioEscolar, hasMany Boletin, hasMany EvaluacionFamiliar, hasMany Nota, hasMany AsistenciaAula, hasMany AsistenciaAsignatura, hasMany IncidenciaDisciplinaria, hasMany ExamenReparacion |
| `app/Models/Modalidad.php` | hasMany Grado, hasMany Aula, hasMany BloqueHorario |
| `app/Models/Nota.php` | belongsTo Matricula, belongsTo AulaAsignaturaDocente, belongsTo IndicadorLogro, belongsTo CorteEvaluativo, belongsTo Usuario |
| `app/Models/NotaActividad.php` | belongsTo Matricula, belongsTo ActividadEvaluativa, belongsTo IndicadorLogro, belongsTo Usuario |
| `app/Models/SolicitudEdicionNota.php` | belongsTo Docente, belongsTo Nota, belongsTo Usuario |
| `app/Models/Usuario.php` | hasOne Docente, hasOne Alumno, hasMany AsistenciaPersonal, hasMany Aviso |

#### app/Services

- `app/Services/AnioEscolarService.php`
- `app/Services/AsistenciaService.php`
- `app/Services/AulaService.php`
- `app/Services/CitaPsicologiaService.php`
- `app/Services/NotaService.php`
- `app/Services/ReparacionService.php`
- `app/Services/ReporteService.php`
- `app/Services/RespaldoService.php`

#### app/Policies

- `app/Policies/AlumnoPolicy.php`
- `app/Policies/AnioEscolarPolicy.php`
- `app/Policies/ApoyoPadresPolicy.php`
- `app/Policies/AsistenciaAulaPolicy.php`
- `app/Policies/AulaAsignaturaDocentePolicy.php`
- `app/Policies/AulaPolicy.php`
- `app/Policies/AvanceContenidoPolicy.php`
- `app/Policies/BoletinPolicy.php`
- `app/Policies/Concerns/HasResourceOwnership.php`
- `app/Policies/ExamenReparacionPolicy.php`
- `app/Policies/HorarioPolicy.php`
- `app/Policies/MallaCurricularPolicy.php`
- `app/Policies/MatriculaPolicy.php`
- `app/Policies/NotaPolicy.php`
- `app/Policies/UsuarioPolicy.php`

#### app/Http/Middleware

- `app/Http/Middleware/EnsureAnioEscolarModificable.php`
- `app/Http/Middleware/EnsureRoleScope.php`
- `app/Http/Middleware/EnsureUserHasRole.php`
- `app/Http/Middleware/RateLimitAuth.php`
- `app/Http/Middleware/SetSupabaseRLSContext.php`

#### app/Http/Requests

- `app/Http/Requests/AnioEscolar/CambiarEstadoAnioEscolarRequest.php`
- `app/Http/Requests/AnioEscolar/StoreAnioEscolarRequest.php`
- `app/Http/Requests/AnioEscolar/UpdateAnioEscolarRequest.php`
- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Requests/GuardarAsistenciaAulaRequest.php`
- `app/Http/Requests/ProfileUpdateRequest.php`
- `app/Http/Requests/StoreAlumnoRequest.php`
- `app/Http/Requests/StoreAulaRequest.php`
- `app/Http/Requests/StoreCitaPsicologiaRequest.php`
- `app/Http/Requests/StoreMatriculaRequest.php`
- `app/Http/Requests/StoreNotaRequest.php`
- `app/Http/Requests/UpdateAlumnoRequest.php`
- `app/Http/Requests/UpdateCorteEvaluativoRequest.php`
- `app/Http/Requests/UpdateMatriculaRequest.php`

#### app/Console/Commands

- `app/Console/Commands/RespaldoCrear.php`
- `app/Console/Commands/RespaldoRestaurar.php`

#### app/View/Components

- `app/View/Components/AppLayout.php`
- `app/View/Components/GuestLayout.php`

#### database/seeders

- `database/seeders/AnioEscolarSeeder.php`
- `database/seeders/AsignaturaSeeder.php`
- `database/seeders/BloqueHorarioSeeder.php`
- `database/seeders/CorteEvaluativoSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `database/seeders/E2eScenarioSeeder.php`
- `database/seeders/E2eSeeder.php`
- `database/seeders/GradoSeeder.php`
- `database/seeders/GrupoMateriaSeeder.php`
- `database/seeders/HorarioSeeder.php`
- `database/seeders/IndicadorLogroSeeder.php`
- `database/seeders/MallaCurricularSeeder.php`
- `database/seeders/ModalidadSeeder.php`
- `database/seeders/PermisoSeeder.php`
- `database/seeders/UsuarioSeeder.php`

#### database/factories

- `database/factories/ActividadEvaluativaFactory.php`
- `database/factories/AlumnoFactory.php`
- `database/factories/AnioEscolarFactory.php`
- `database/factories/AsignaturaFactory.php`
- `database/factories/AulaAsignaturaDocenteFactory.php`
- `database/factories/AulaFactory.php`
- `database/factories/BloqueHorarioFactory.php`
- `database/factories/CorteEvaluativoFactory.php`
- `database/factories/DocenteFactory.php`
- `database/factories/GradoFactory.php`
- `database/factories/IndicadorLogroFactory.php`
- `database/factories/MatriculaFactory.php`
- `database/factories/ModalidadFactory.php`
- `database/factories/UsuarioFactory.php`

#### Migraciones

60 PHP y un SQL manual; la columna muestra tablas literales mencionadas en Schema::create/table y no el estado final de la base.

| Archivo | Tablas / clase de artefacto |
|---|---|
| `database/migrations/0001_01_01_000001_create_cache_table.php` | cache, cache_locks |
| `database/migrations/2026_08_12_153115_create_modalidad_table.php` | modalidad |
| `database/migrations/2026_08_12_153236_create_anio_escolar_table.php` | anio_escolar |
| `database/migrations/2026_08_12_161950_create_grados_table.php` | grado |
| `database/migrations/2026_08_12_161951_create_corte_evaluativos_table.php` | corte_evaluativo |
| `database/migrations/2026_08_12_161953_create_asignaturas_table.php` | asignatura |
| `database/migrations/2026_08_12_161958_create_indicador_logros_table.php` | indicador_logro |
| `database/migrations/2026_08_12_171026_create_usuarios_table.php` | usuario |
| `database/migrations/2026_08_12_171027_create_docentes_table.php` | docente |
| `database/migrations/2026_08_12_171031_create_alumnos_table.php` | alumno |
| `database/migrations/2026_08_12_171833_create_aulas_table.php` | aula |
| `database/migrations/2026_08_12_171835_create_matriculas_table.php` | matricula |
| `database/migrations/2026_08_12_171836_create_aula_asignatura_docentes_table.php` | aula_asignatura_docente |
| `database/migrations/2026_08_12_171839_create_horarios_table.php` | horario |
| `database/migrations/2026_08_13_071628_create_notas_table.php` | nota |
| `database/migrations/2026_08_13_071630_create_asistencia_aulas_table.php` | asistencia_aula |
| `database/migrations/2026_08_13_071634_create_avance_contenidos_table.php` | avance_contenido |
| `database/migrations/2026_08_13_071636_create_apoyo_padres_table.php` | apoyo_padres |
| `database/migrations/2026_08_13_071637_create_examen_reparacions_table.php` | examen_reparacion |
| `database/migrations/2026_08_13_071649_create_boletins_table.php` | boletin |
| `database/migrations/2026_08_13_142418_create_permission_tables.php` | Spatie con nombres de tabla configurables |
| `database/migrations/2026_08_13_142513_create_personal_access_tokens_table.php` | personal_access_tokens |
| `database/migrations/2026_08_13_143750_create_malla_curriculars_table.php` | malla_curricular |
| `database/migrations/2026_08_17_135350_add_expediente_fields_to_alumno_table.php` | alumno |
| `database/migrations/2026_08_20_051112_create_bloque_horarios_table.php` | bloque_horario |
| `database/migrations/2026_08_20_051311_alter_horario_table_add_bloque.php` | horario |
| `database/migrations/2026_08_24_161139_add_soft_deletes_to_core_tables.php` | usuario, alumno, docente, matricula |
| `database/migrations/2026_08_26_152434_create_asistencia_asignaturas_table.php` | asistencia_asignatura |
| `database/migrations/2026_08_26_163532_add_horas_maximas_to_grado_table.php` | grado |
| `database/migrations/2026_08_26_180000_add_auth_columns_to_usuario_table.php` | usuario |
| `database/migrations/2026_08_27_014215_create_aviso_table.php` | aviso |
| `database/migrations/2026_08_27_020000_create_laravel_session_and_password_tables.php` | password_reset_tokens, sessions |
| `database/migrations/2026_08_28_153337_add_pesos_to_corte_evaluativo_table.php` | corte_evaluativo |
| `database/migrations/2026_08_28_155727_create_actividad_evaluativa_table.php` | actividad_evaluativa |
| `database/migrations/2026_08_28_235022_add_jornada_columns_to_bloque_horario_table.php` | bloque_horario |
| `database/migrations/2026_08_29_003310_create_asistencia_personals_table.php` | asistencia_personal |
| `database/migrations/2026_08_30_000001_add_area_to_asignatura_table.php` | asignatura |
| `database/migrations/2026_08_30_000002_add_activo_to_aula_asignatura_docente_table.php` | aula_asignatura_docente |
| `database/migrations/2026_09_01_145954_create_nota_actividad_table.php` | nota_actividad |
| `database/migrations/2026_09_01_150008_create_solicitud_edicion_nota_table.php` | solicitud_edicion_nota |
| `database/migrations/2026_09_01_152010_add_tipo_to_actividad_evaluativa_table.php` | actividad_evaluativa |
| `database/migrations/2026_09_02_135517_create_incidencia_disciplinaria_table.php` | incidencia_disciplinaria |
| `database/migrations/2026_09_02_135519_create_sustitucion_docente_table.php` | sustitucion_docente |
| `database/migrations/2026_09_03_000001_add_unique_to_nota_table.php` | nota |
| `database/migrations/2026_09_03_000003_repair_bloques_es_recreo.php` | Spatie con nombres de tabla configurables |
| `database/migrations/2026_09_03_000004_add_unique_to_asistencia_aula.php` | asistencia_aula |
| `database/migrations/2026_09_03_000005_unify_asistencia_docente.php` | asistencia_personal |
| `database/migrations/2026_09_03_000006_create_corte_cerrado_table.php` | corte_cerrado |
| `database/migrations/2026_09_03_000007_add_indexes_to_nota_table.php` | nota |
| `database/migrations/2026_09_03_000009_add_updated_by_to_nota_actividad_table.php` | nota_actividad |
| `database/migrations/2026_09_04_175045_create_evaluacion_familiars_table.php` | evaluacion_familiar |
| `database/migrations/2026_09_08_002946_create_envio_boletines_table.php` | envio_boletines |
| `database/migrations/2026_09_10_000001_create_grupo_materia_table.php` | grupo_materia, asignatura |
| `database/migrations/2026_09_10_145556_add_modalidad_id_to_aviso_table.php` | aviso |
| `database/migrations/2026_09_10_162549_add_modalidad_id_to_docente_table.php` | docente |
| `database/migrations/2026_09_11_152506_drop_rol_id_from_usuario_table.php` | usuario |
| `database/migrations/2026_09_11_155445_add_updated_by_to_nota_table.php` | nota |
| `database/migrations/2026_10_14_120000_update_indicador_logro_af_a_ae.php` | Spatie con nombres de tabla configurables |
| `database/migrations/2026_11_04_000001_update_anio_escolar_add_estados_y_cierre.php` | anio_escolar |
| `database/migrations/2026_11_05_161154_add_avatar_to_usuarios_table.php` | usuario |
| `database/migrations/2026_11_09_000001_enable_rls_all_tables.sql` | SQL RLS de aplicaci?n manual |

#### Vistas por directorio

| Directorio bajo resources/views | Archivos |
|---|---|
| `academico/alumnos` | 4 |
| `academico/alumnos/partials` | 1 |
| `academico/anios-escolares` | 4 |
| `academico/apoyo-padres` | 1 |
| `academico/apoyo_familiar` | 1 |
| `academico/asignaciones` | 2 |
| `academico/asignaturas` | 1 |
| `academico/asistencia/asignatura` | 1 |
| `academico/asistencia/aula` | 1 |
| `academico/asistencia/personal` | 2 |
| `academico/aulas` | 4 |
| `academico/aulas/horarios` | 1 |
| `academico/avance` | 1 |
| `academico/bloques` | 1 |
| `academico/boletin` | 4 |
| `academico/cortes` | 1 |
| `academico/disciplina` | 1 |
| `academico/docente-guia` | 3 |
| `academico/gestor-horarios` | 1 |
| `academico/grupo-materia` | 1 |
| `academico/malla` | 1 |
| `academico/matriculas` | 2 |
| `academico/notas` | 5 |
| `academico/prematricula` | 1 |
| `academico/reparacion` | 1 |
| `academico/reportes` | 22 |
| `academico/reportes/partials` | 3 |
| `academico/respaldos` | 1 |
| `academico/usuarios` | 3 |
| `academico/visor` | 5 |
| `auth` | 7 |
| `components` | 14 |
| `components/dashboard` | 13 |
| `components/ui` | 4 |
| `(ra?z)` | 2 |
| `errors` | 2 |
| `layouts` | 3 |
| `pdf` | 3 |
| `profile` | 1 |
| `profile/partials` | 3 |

### Anexo B. Dependencias directas completas

Fuente: composer.json/composer.lock; no se ejecut? Composer. Las transitivas se identifican en el lock; no se auditaron individualmente todas sus implementaciones.

| Grupo | Paquete | Declaraci?n | Lock |
|---|---|---|---|
| require | `php` | `^8.3` | Requisito de plataforma |
| require | `barryvdh/laravel-dompdf` | `^3.1` | v3.1.2 |
| require | `laravel/framework` | `^13.8` | v13.25.0 |
| require | `laravel/sanctum` | `^4.3` | v4.3.3 |
| require | `laravel/tinker` | `^3.0` | v3.0.2 |
| require | `maatwebsite/excel` | `^4.0` | 4.0.3 |
| require | `spatie/laravel-permission` | `^8.3` | 8.3.0 |
| require-dev | `fakerphp/faker` | `^1.23` | v1.24.1 |
| require-dev | `laravel/breeze` | `^2.4` | v2.4.2 |
| require-dev | `laravel/dusk` | `^8.7` | v8.7.2 |
| require-dev | `laravel/pail` | `^1.2.5` | v1.2.7 |
| require-dev | `laravel/pao` | `^1.0.6` | v1.1.4 |
| require-dev | `laravel/pint` | `^1.27` | v1.30.5 |
| require-dev | `mockery/mockery` | `^1.6` | 1.6.12 |
| require-dev | `nunomaduro/collision` | `^8.6` | v8.9.5 |
| require-dev | `phpunit/phpunit` | `^12.5.12` | 12.5.33 |

Fuente: package.json/package-lock.json (incluye duplicidad declarada de Alpine).

| Grupo | Paquete | Declaraci?n | Lock principal |
|---|---|---|---|
| dependencies | `alpinejs` | `^3.16.1` | 3.16.1 |
| devDependencies | `@tailwindcss/forms` | `^0.5.2` | 0.5.11 |
| devDependencies | `@tailwindcss/postcss` | `^4.3.3` | 4.3.3 |
| devDependencies | `@tailwindcss/vite` | `^4.0.0` | 4.3.3 |
| devDependencies | `alpinejs` | `^3.4.2` | 3.16.1 |
| devDependencies | `autoprefixer` | `^10.4.2` | 10.5.4 |
| devDependencies | `concurrently` | `^9.0.1` | 9.2.4 |
| devDependencies | `laravel-vite-plugin` | `^3.1` | 3.2.0 |
| devDependencies | `postcss` | `^8.4.31` | 8.5.26 |
| devDependencies | `tailwindcss` | `^3.1.0` | 3.4.19 |
| devDependencies | `vite` | `^8.0.0` | 8.2.1 |

### Anexo C. Archivos de pruebas y m?todos aparentes

Prefijo test identifica candidatos por nombre; @test solo cuenta intenciones de metadatos de docblock. No es una salida del runner.

| Archivo | M?todos p?blicos con prefijo test | Docblocks @test |
|---|---|---|
| `tests/Browser/CicloAcademicoCompletoTest.php` | 3 | 0 |
| `tests/Browser/ExampleTest.php` | 4 | 0 |
| `tests/Browser/FlujoDesbloqueoTest.php` | 2 | 0 |
| `tests/Browser/FlujoDocenteTest.php` | 2 | 0 |
| `tests/Browser/FlujoReparacionTest.php` | 1 | 0 |
| `tests/Feature/AlumnoMatriculaTest.php` | 20 | 0 |
| `tests/Feature/AulaModuleTest.php` | 14 | 0 |
| `tests/Feature/AulaShowDiagnosticoTest.php` | 5 | 0 |
| `tests/Feature/Auth/AuthenticationTest.php` | 4 | 0 |
| `tests/Feature/Auth/EmailVerificationTest.php` | 3 | 0 |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | 3 | 0 |
| `tests/Feature/Auth/PasswordResetTest.php` | 4 | 0 |
| `tests/Feature/Auth/PasswordUpdateTest.php` | 2 | 0 |
| `tests/Feature/Auth/RegistrationTest.php` | 2 | 0 |
| `tests/Feature/Authorization/AuthorizationLoggingTest.php` | 0 | 3 |
| `tests/Feature/Authorization/BoletinPolicyTest.php` | 0 | 7 |
| `tests/Feature/Authorization/HorarioPolicyTest.php` | 0 | 7 |
| `tests/Feature/Authorization/MatriculaPolicyTest.php` | 0 | 10 |
| `tests/Feature/Authorization/NotaPolicyTest.php` | 0 | 12 |
| `tests/Feature/AutorizacionPorRolTest.php` | 8 | 0 |
| `tests/Feature/CertificadoNotasTest.php` | 3 | 0 |
| `tests/Feature/ExampleTest.php` | 1 | 0 |
| `tests/Feature/Fase7Test.php` | 6 | 0 |
| `tests/Feature/IdempotenciaTest.php` | 2 | 0 |
| `tests/Feature/MallaBloquesHorarioTest.php` | 18 | 0 |
| `tests/Feature/Middleware/RateLimitAuthTest.php` | 0 | 4 |
| `tests/Feature/Middleware/SetSupabaseRLSContextTest.php` | 0 | 5 |
| `tests/Feature/NotasModuleTest.php` | 10 | 0 |
| `tests/Feature/PermisoMatrizTest.php` | 1 | 0 |
| `tests/Feature/ProfileTest.php` | 5 | 0 |
| `tests/Feature/RendimientoMined2026Test.php` | 3 | 0 |
| `tests/Feature/ReporteFiltrosTest.php` | 5 | 0 |
| `tests/Feature/ReporteTest.php` | 3 | 0 |
| `tests/Feature/RespaldoServiceTest.php` | 6 | 0 |
| `tests/Feature/UsuarioModuleTest.php` | 21 | 0 |
| `tests/Unit/ExampleTest.php` | 1 | 0 |
| `tests/Unit/NotaServiceTest.php` | 15 | 0 |

Clases base: `tests/TestCase.php`, `tests/DuskTestCase.php`, `tests/Browser/E2eTestCase.php`; p?ginas Dusk: `tests/Browser/Pages/Page.php`, `HomePage.php`. Artefactos Browser usan directorios screenshots, console y source con .gitignore.
