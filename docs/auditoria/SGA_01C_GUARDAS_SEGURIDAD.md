# SGA-01C — Guardas y configuración segura de pruebas

Fecha local: 2026-12-01, America/Mexico_City. Base: `74243c31e7c91f7d87f35a5369941b49fe732b4e`, rama `version_final`, con cambios previos conservados.

Referencias leídas completamente: `Contexto.md`, `SGA_00_RECONOCIMIENTO.md`, `SGA_01A_DISENO_LABORATORIO.md` y `SGA_01B_APROVISIONAMIENTO_POSTGRESQL.md`, incluido su apartado 15. Las fuentes instaladas del framework se inspeccionaron sin arrancarlo. Se conservan **H-01–H-24 y A-01–A-44**, sin renumerarlos ni cerrar hallazgos.

## 1. Resumen ejecutivo

Se implementaron contratos reutilizables G01, G02 y G03, un ejecutor puro con dobles y un lanzador que crea un entorno explícito. Se sustituyó la protección tardía de las clases base por **rechazos anteriores a parent::setUp, createApplication, ChromeDriver y los subprocesos históricos E2E**. Los XML ya no contienen destinos DB ni rutas absolutas de una máquina.

**Estado de aceptación: solo pruebas puras habilitadas. Todas las campañas Laravel, incluso SQLite, permanecen deshabilitadas.** El adaptador PDO y los hooks Laravel están preparados, pero no existe todavía una conexión PDO habilitada por esta infraestructura. No se presenta ese bloqueo como una integración funcional completada.

Resultado final ejecutado: **130 casos puros, 130 satisfactorios, 0 fallidos**, sin cargar Composer/Laravel, abrir PostgreSQL/SQLite ni ejecutar operaciones destructivas reales. Además, ocho solicitudes de lanzamiento no autorizadas se rechazaron antes de crear PHP. Se comprobó un lanzamiento puro con variables ficticias hostiles en el padre; no se heredaron al hijo.

El límite concreto para habilitar Laravel es triple: falta separar la identidad Windows del runtime y la custodia por etapa; falta demostrar contención de salida y descendientes; falta integrar/verificar el conector efectivo y el observador G02 con Laravel real. **No basta retirar Campaign::requireEnabled.** La VM sin NIC sigue siendo alternativa obligatoria si Windows nativo no demuestra controles equivalentes.

PostgreSQL permaneció detenido. No se abrió ninguna conexión a bases. No se puede volver a consultar ahora que public sigue vacío: se conserva la evidencia de SGA-01B-R y no se ejecutó nada que cree tablas. H-01, H-02, H-03 y H-22 permanecen abiertos hasta SGA-01D; el resto conserva su estado anterior.

## 2. Diseño finalmente implementado

| Componente | Responsabilidad / estado real |
|---|---|
| `tests/Support/Lab/Profile.php` | Perfiles exactos pg-functional/sga_test y sqlite-memory/:memory:, roles por etapa, PHP/INI fijados y enrolamiento público retenido de SGA-01B-R |
| `Preflight.php` | G01: configuración tipada y lista cerrada de opciones, entorno, archivos, cache, argumentos e hijos |
| `Identity.php` | G02: fuente externa de enrolamiento contrastada con identidad independiente en código; comparación estricta de observaciones y privilegios |
| `PdoIdentity.php` | Consulta únicamente de lectura preparada para PDO PostgreSQL; no ejecutada |
| `Operation.php` | G03: capacidades por perfil/etapa y rechazo de comandos no autorizados |
| `GuardedSession.php` | Orden común de autorización, preflight, conexión inyectada, lectura de identidad y efecto sobre el mismo objeto; probado con dobles |
| `Campaign.php` | Puerta no configurable que aborta todas las campañas de aplicación hasta aceptación de SGA-01D |
| `GuardedFactory.php` | Interceptor preparado de fábrica Laravel; rechaza antes de delegar. No devuelve hoy un conector sin G02 |
| `LaravelBridge.php` | Hooks preparados antes de entorno/configuración/providers y puerta de comandos; no instalados ni ejecutados sobre Laravel real |
| `PureBootstrap.php` | Verifica el proceso puro efectivo antes de los casos, sin autoload del proyecto |
| `scripts/lab/run.mjs` | Únicamente acepta `pure`; genera el entorno del hijo desde cero y fija ejecutable/INI/argumentos |

No se añadieron paquetes, contenedores de automatización, cambios en vendor ni servicios. Los perfiles E2E, recuperación y RLS no existen como perfiles habilitados. No hay fallback entre PostgreSQL y SQLite. `sqlite-memory` es un contrato independiente; su campaña Laravel también está cerrada.

## 3. Archivos creados y modificados

Se modificaron únicamente estos seis archivos preexistentes autorizados:

- `.gitignore`.
- `phpunit.xml` y `phpunit.dusk.xml`.
- `tests/TestCase.php`, `tests/DuskTestCase.php` y `tests/Browser/E2eTestCase.php`.

Se crearon `scripts/lab/run.mjs`, `tests/bootstrap.php`, `tests/bootstrap-dusk.php`, `tests/lab-guards.php`, este informe y doce PHP bajo `tests/Support/Lab/`: autoload, Campaign, Denied, GuardedFactory, GuardedSession, Identity, LaravelBridge, Operation, PdoIdentity, Preflight, Profile y PureBootstrap. Se añadió `tests/Support/Lab/environment/.env.lab`, un centinela de dos comentarios sin variables ni secretos; no es el .env de desarrollo.

El lanzador creó directorios de corrida bajo `/.lab-runs/<uuid>/`, excluidos de Git, con temporales/perfil vacíos y JSON sanitizados. No contienen credenciales de bases. No se modificó ningún archivo del laboratorio externo E:/sga-lab. Un primer lanzador propio .ps1 fue creado y retirado durante esta intervención al constatar su bloqueo por la política de ejecución; no forma parte de la entrega.

La comparación SHA-256 de **851 archivos preexistentes** encontró exactamente los seis cambios anteriores y ninguna ausencia; los otros 845 conservaban su contenido, incluidos los documentos obligatorios, .env, respaldo, dependencias y código de negocio. Las seis eliminaciones documentales y los archivos no rastreados previos del usuario se preservaron sin staging ni commits.

## 4. Orden real de ejecución de las guardas

### Camino habilitado: pruebas puras

1. Node recibe exactamente un argumento `pure`; cualquier otro se rechaza con código 78 antes de crear PHP o directorios de corrida.
2. Verifica huellas PHP/INI y rutas, crea una corrida nueva y construye una lista explícita de variables. No usa `process.env` como base del entorno hijo.
3. Crea PHP mediante `spawnSync`, sin shell, por ruta absoluta, con `-c` explícito, INI adicionales en directorio vacío, timeout de 30 segundos y salida limitada a 1 MiB.
4. El script puro carga solamente el autoloader propio de Lab. PureBootstrap comprueba PHP/INI efectivos, sus huellas, versión/arquitectura/extensiones, argumentos, entorno efectivo, cache y ausencia de Composer/Laravel cargados.
5. Ejecuta los contratos con dobles, comprueba contadores y guarda evidencia sanitizada. No instancia PDO ni SQLite.

### Caminos de aplicación cerrados

`phpunit.xml → tests/bootstrap.php → aborto 78`, antes de descubrir pruebas y ejecutar clases. El propio ejecutable PHPUnit puede haber cargado ya Composer para arrancar: **el bootstrap del XML no es una intercepción previa al autoloader del runner**. El lanzador aprobado no ejecuta ese runner durante SGA-01C.

Si se omite el XML, `Tests\TestCase::setUp` aborta antes de parent::setUp, y createApplication aborta antes de requerir bootstrap/app. Dusk tiene rechazo adicional al inicio de prepare, y E2eTestCase lo tiene antes de parent::setUpBeforeClass, parent::setUp y prepararBaseDatos. Se mantienen cuerpos históricos debajo de esas puertas; no son rutas habilitadas.

El orden comprobado en Laravel 13.25.0 sigue siendo: createApplication → Kernel bootstrap → RegisterProviders/BootProviders → setUpTraits → RefreshDatabase/DatabaseTruncation. Referencias: `vendor/laravel/framework/src/Illuminate/Foundation/Testing/TestCase.php:43`, `Concerns/InteractsWithTestCaseLifecycle.php:96,222`, `RefreshDatabase.php:17,114`, `DatabaseTruncation.php:27`, `Foundation/Console/Kernel.php:119`.

Para SGA-01D, LaravelBridge registra antes de LoadEnvironmentVariables la selección del centinela, antes de LoadConfiguration el rechazo de cache, y después de LoadConfiguration la configuración exclusiva y su validación, antes de RegisterProviders. La extensión db.factory y la puerta de CommandStarting se registran desde infraestructura propia. **Es un adaptador preparado, no una secuencia Laravel ejecutada en esta fase.**

## 5. Contrato de G01, G02 y G03

### G01 — antes de conectar

`Preflight::connection` exige las claves y tipos exactos del perfil y rechaza opciones desconocidas. PostgreSQL admite solo driver pgsql, host literal 127.0.0.1, puerto entero 55432, base sga_test, login exacto de la etapa, charset utf8, search_path public, SSL disable y las opciones PDO declaradas: persistencia false y prepares emulados true, conservando la semántica observada del proyecto. El perfil no admite hosts múltiples, sockets, URL no vacía, service, read/write/direct, connect_via_database/port ni SQL de inicialización. El nombre lógico único es lab.

`Preflight::database` rechaza conexiones secundarias y default alternativo. `readyToConnect` además exige una credencial de etapa presente y no vacía para PostgreSQL, sin imprimirla. `Profile::connection` no proporciona contraseñas. La credencial no proviene de DB_PASSWORD heredada. SQLite exige exactamente :memory:, sin archivo ni opciones auxiliares de PostgreSQL.

La lista cerrada de entorno verifica incluso variables cloud/proxy no pertenecientes a DB/PG/APP. Se contrastan independientemente las vistas pobladas getenv/_ENV/_SERVER; no se interpreta un _ENV vacío como entorno limpio. `DB_URL`, APP_CONFIG_CACHE, PHPRC, PHP_INI_SCAN_DIR, PATH o argumentos contradictorios se rechazan o se eliminan al construir el hijo desde cero. El XML dejó de sobrescribir variables antes de que se pudiera detectar su procedencia.

El PHP enrolado es `E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe`, INI del mismo directorio, versión 8.3.30 x64. Sus huellas están en Profile y en el lanzador, comparadas también por el hijo. No se usa PHP del PATH. El centinela se contrasta por ruta/contenido, y las alternativas o cache existentes abortan antes de requerirlos.

### G02 — identidad en la sesión efectiva

Identity::manifest lee exclusivamente `E:/sga-lab/control/identity.json`; falta, lectura denegada, formato inválido o divergencia con el enrolamiento independiente fijado en Profile provocan rechazo. No se llamó ese lector dentro de los casos puros ni se amplió su ACL. Su futura lectura bajo runtime requiere una entrega de metadatos públicos confiable, sin abrir el resto de control/secrets.

Se conserva system_identifier como **string**, para evitar pérdida de precisión. Se comparan sistema, base/OID, instalación/base UUID, dirección/puerto, perfil sga_test, generación 1 y cardinalidad de la marca. La observación también exige driver, versión mayor 17, session_user, current_user, search_path y flags de privilegios. Un flag faltante o null no equivale a false.

El contrato rechaza superusuario, CREATEDB/CREATEROLE, REPLICATION, BYPASSRLS, capacidad de asumir admin/db_owner, acceso a archivos/programas, pg_monitor, escritura/DDL sobre lab_guard, CREATE/TEMP en base y acceso directo a pg_control_system. Verifica pertenencia/propiedad de esquema según etapa. Solo migración admite la transición prevista de session_user migrator a current_user schema_owner; el actor no puede usarla.

PdoIdentity consulta el helper existente, la marca y catálogos en una sola consulta de lectura; session_user/current_user se evalúan **fuera** del helper SECURITY DEFINER. No cambia funciones, roles ni tablas. La compatibilidad SQL/libpq/permisos se comprobará con servidor en SGA-01D.

GuardedSession no guarda una autorización de identidad: observa cada objeto de sesión obtenido en cada operación, y entrega ese mismo objeto al efecto. Las pruebas simulan reconexión y cambio de rol; no son una demostración de los mecanismos internos de reconexión de Eloquent. El conector Laravel y el callback antes de cada consulta todavía deben integrar esa misma regla.

### G03 — permiso de operación

| Perfil / etapa | Operaciones de contrato | Prohibiciones relevantes |
|---|---|---|
| pg-functional/application | application | Migración, fixtures, limpieza, recuperación, RLS y E2E |
| pg-functional/migration | migration | No db:wipe ni migrate:fresh, que se clasifican como limpieza |
| pg-functional/fixtures | fixtures | Sin DDL ni TRUNCATE; coincide con lo aprovisionado |
| sqlite-memory/application | application, migration, fixtures, cleanup | Sin archivo persistente ni fallback PostgreSQL |
| E2E/RLS/recuperación | Ninguna | Perfil deshabilitado |

Es una matriz de contratos, no una habilitación de ejecución. Campaign aborta todas las campañas Laravel. Los errores se convierten en códigos constantes sin configuración, DSN ni excepciones encadenadas. No se concedieron privilegios SQL ni se entregó el rol administrativo al runtime.

## 6. Integración con PHPUnit y Laravel

Los XML usan bootstraps relativos y ya no duplican DB_* ni seleccionan una base o archivo del equipo. La fuente futura de configuración será Profile + enrolamiento externo confiable + credencial de etapa, no los archivos .env históricos. No se invocó PHPUnit para comprobarlo; el XML se validó con lector local sin DTD ni resolución externa.

La fábrica instalada ofrece la intercepción de conector antes de PDO (`ConnectionFactory.php:270`); DatabaseManager procesa URL antes de llamar a la fábrica (`DatabaseManager.php:219`). Por ello una implementación abierta deberá validar también la configuración sin resolver y no confiar en que la fábrica conserve toda la procedencia original. `Connection::beforeExecuting` ofrece una comprobación antes de consultas (`Connection.php:799,1102`), sobre PDO directo para evitar recursión del observador. Esos puntos se rastrearon; **no se probó ni se habilitó el conector final**.

GuardedFactory comprueba nombre/configuración/credencial y termina en Campaign. No llama parent::make ni devuelve una conexión ordinaria: así no existe una delegación insegura mientras falta el conector efectivo. LaravelBridge está preparado como registro de hooks, pero TestCase no llama todavía bootstrap/app ni Kernel. No se cambió bootstrap/app.php, configuración general o entrada de producción.

`LaravelBridge::traits` rechaza RefreshDatabase, DatabaseMigrations y DatabaseTruncation para PostgreSQL. No se otorgó DDL al actor ni se adaptaron todas las suites existentes. La adaptación mínima prevista es preparar esquema una vez con proceso migrador, fixtures con proceso fixture y ejecutar casos con actor separado. Las pruebas de concurrencia necesitarán commits observables; no se deben envolver artificialmente en la misma transacción global.

La limpieza PostgreSQL sigue sin capacidad habilitada: el fixture actual no tiene TRUNCATE. Debe decidirse posteriormente entre DML acotado y una preparación desechable privilegiada, con tablas enumeradas y G02 antes de cada efecto. No se autoriza automáticamente migrate:fresh como sustituto. El contrato SQLite puede conservar el trait en su propio proceso/memoria una vez aceptado ese perfil, sin afectar PostgreSQL.

## 7. Separación de roles y procesos

Se respeta la separación SQL aprovisionada: app, fixture y migrator distintos; schema_owner y db_owner NOLOGIN; admin fuera del runtime. No se cambió un rol/grant. El lanzador actual solo inicia un proceso PHP puro; este tiene deshabilitadas funciones comunes de lanzamiento de hijos y no usa Symfony Process.

No se puede afirmar todavía que el token Windows de una futura aplicación esté separado del custodio. Las variables USERNAME/USERDOMAIN/perfil que fija el lanzador son metadatos del entorno sintético, **no crean una cuenta Windows ni cambian el token de seguridad**. No se usó la cuenta propietaria para ejecutar Laravel.

Operación nativa propuesta y **pendiente de autorización independiente**: crear una cuenta local estándar exclusiva, por ejemplo sga_lab_runtime, sin grupos administrativos; darle acceso de lectura/ejecución a una exportación revisada de fuentes/toolchain y escritura solo a su corrida; negar acceso efectivo a PGDATA, secretos y configuración administrativa. La identidad pública se entregaría en una copia protegida específica, manteniendo el enrolamiento independiente de código. No ejecutar ahora New-LocalUser, cambios de grupos, icacls sobre el laboratorio ni concesiones amplias a Users/Everyone.

## 8. Estrategia de custodia de credenciales

Se inspeccionó, con aprobación específica de solo lectura, el manifiesto público y el código de definición del helper en control. No se leyeron .dpapi, no se descifró material ni se modificaron ACL. Los cuatro secretos DPAPI CurrentUser de SGA-01B-R siguen bajo la cuenta custodio; mover/copiar un archivo .dpapi no lo hace descifrable por otra cuenta.

**No hay un adaptador DPAPI habilitado en el runtime.** Es un bloqueo deliberado: descifrar todos los archivos bajo el propietario y luego ejecutar PHP con su mismo token violaría el alcance aprobado. El código exige una credencial de etapa antes de conectar y aborta si no existe.

Propuesta mínima para una siguiente intervención autorizada: un custodio fuera del runtime descifra exclusivamente el secreto app o el de la etapa permitida y entrega solo ese valor en memoria por un canal local autenticado, con ACL al proceso/identidad de destino, sin argumentos, archivo versionado o entorno heredable. Migración y fixtures usan procesos distintos; nunca se entrega admin. El canal, su ciclo de vida y el rechazo de solicitudes de otro rol necesitan diseño/validación explícitos antes de implementarlos. Si no se obtiene una solución nativa simple y demostrable, usar VM aislada con custodia propia.

## 9. Configuraciones y subprocesos

El lanzador crea el bloque de entorno desde cero y fija rutas de perfil/temporales a una corrida nueva. No copia process.env. Se comprobó que Windows/libuv añade ciertas variables de cuenta/sistema si faltan; se pasaron explícitamente sus metadatos sintéticos y se exige coincidencia del conjunto efectivo completo en PHP. No se imprimieron valores del entorno real para diagnosticarlo.

No se selecciona .env, .env.testing, .env.dusk o .env.dusk.local, ni se copia/restaura .env. El único archivo de entorno del adaptador preparado es el centinela conocido. APP_ENV no es autoridad de identidad. Cache por ruta estándar o alternativa existente, configuración adicional y argumentos libres fallan sin arrancar Laravel para limpiar nada.

La allowlist de hijos solo reconoce el ejecutor puro, perfil pure, etapa contract y ningún argumento adicional. No habilita Artisan, Composer, scripts independientes o procesos elegidos por el caller. Es un control de las invocaciones del lanzador; no intercepta un `new PDO` arbitrario fuera de él, ni impide que otro programa del usuario arranque PHP por separado.

La salida de red nativa **no está bloqueada ni demostrada** por estas guardas, por loopback, allow_url_fopen o disable_functions. Para aceptar Windows nativo se necesita control del SO sobre la identidad y todos sus descendientes, más impedir que el runtime elija otros ejecutables con acceso de red. Las reglas por un solo php.exe o un Job Object no bastan. Un cambio de reglas WFP/firewall, permisos de ejecutables o cuentas requiere propuesta concreta y aprobación independiente; no se aplicó ni se garantiza su eficacia en Windows 10 Home.

Alternativa de aceptación si no se demuestra lo anterior: VM independiente sin adaptadores NIC, sin NAT/puente/host-only/reenvíos, shares del host ni credenciales reales, con todo el laboratorio dentro y fuentes revisadas. Requiere comprobar herramientas/imagen/licencia/recursos; no se creó una VM. El laboratorio nativo no queda automáticamente aprobado por tener PHP sin algunas funciones de socket.

## 10. Puntos de entrada todavía no protegidos integralmente

| Camino histórico | Control dentro del laboratorio / límite pendiente |
|---|---|
| php artisan test | Lanzador rechaza. XML/base rechazan cuando alcanzados, pero Artisan puede bootstrapping antes: no es seguro ejecutarlo en el repo actual |
| php artisan dusk | Lanzador rechaza y Browser/base tienen puertas. DuskCommand puede seleccionar/copiar entornos antes de PHPUnit: no se interceptó ese wrapper de producción |
| composer e2e | Lanzador rechaza; no se modificó Composer. El original puede limpiar cache/iniciar servidor antes del rechazo Browser |
| composer dev | Lanzador rechaza; el original conserva servidor/worker/scheduler/Vite. No ejecutarlo como parte de campaña |
| scripts/verificar-supabase.php | Rechazo de entrypoint por contrato/lanzador. Su PDO literal directo sigue fuera del alcance de Eloquent; original intacto y pendiente de contención/rotación privada |
| scripts/diagnostico-alumno.php | Rechazo del lanzador. Original puede cargar aplicación, sembrar y crear datos si se invoca fuera de él; no modificado ni ejecutado |

No se cambió producción para cerrar esos caminos. La campaña debe usar solo la exportación y entradas autorizadas, con barrera del SO o VM que contenga incluso el intento de omitir el launcher. `tests/bootstrap-dusk.php` no impide el intercambio anterior de .env por DuskCommand. Ninguna prueba actual acredita PDO directo protegido globalmente.

## 11. Pruebas puras ejecutadas y resultados reales

Comando del ejecutor autorizado, sin cambiar políticas Windows:

```powershell
& 'C:/Program Files/nodejs/node.exe' 'E:/laragon/www/sitema_gestion_academico/scripts/lab/run.mjs' pure
```

Resultado final: 130 pass, 0 fail; applicationLoaded=false, realDatabaseConnections=0 y realDestructiveOperations=0. Los transportes son closures/objetos stdClass y los efectos son contadores, no SQL. Los rechazos G01 verifican cero intentos del conector; los G02 permiten un intento **del doble** y cero efectos. GuardedSession comprueba identidad antes del efecto sobre el mismo objeto y repite tras una segunda conexión simulada. El JSON guarda detalle de casos y contadores espía.

Se ejecutaron ocho rechazos reales del **lanzador propio**, solicitando pg-functional, sqlite-memory, los dos comandos Artisan, los dos Composer y los dos scripts H-22 como argumentos. Todos devolvieron 78 antes de crear PHP. No se ejecutaron los comandos/scripts originales. El ensayo adicional de entorno hostil usa únicamente valores ficticios; la comprobación cerrada del hijo puro pasó.

Incidencias de desarrollo resueltas: .ps1 rechazado por ExecutionPolicy, reemplazado por Node sin cambiar políticas; primer ensayo de conjunto cerrado de entorno rechazó variables implícitas Windows, corregido fijando explícitamente el conjunto; un caso de centinela falló por separadores de ruta y se corrigió normalizando únicamente separadores. Hubo una corrida intermedia con 127 pass/1 fail antes de la corrección; se conserva su evidencia y no se usa como resultado final. Las corridas anteriores de 121/124/128 casos corresponden a versiones previas del ejecutor, no se suman como cobertura adicional.

Evidencia final local: `.lab-runs/39f0361f-fcd1-44ef-8ab2-402be7b54e01/guards.json`, `result.json` y `launcher-checks.json`. Contiene los 130 resultados, contadores espía y los ocho rechazos del lanzador; está excluida de Git y no contiene credenciales. La última repetición con entorno padre hostil también obtuvo 130/0.

Validaciones complementarias: lint PHP de **18 archivos**, sintaxis Node, XML local sin resolver recursos externos, git diff --check y git check-ignore. No se ejecutó PHPUnit, Dusk, Artisan, Composer scripts, Laravel ni una suite funcional existente. No se midió cobertura de líneas ni descubrimiento de pruebas históricas.

## 12. Matriz A-01–A-44 actualizada

**P = contrato puro ejecutado, parcial respecto a la aceptación integral; L = ensayo del lanzador propio; D = verificación real pendiente. Ninguna fila se declara aprobada integralmente.** La evidencia DB de SGA-01B-R se conserva como antecedente, no como una prueba ejecutada ahora.

| Caso | Evidencia actual | Verificación pendiente |
|---|---|---|
| A-01 | P host ficticio/array/lista, conector espía cero | D conector real antes del primer socket y contención SO |
| A-02 | P URL contradictoria rechazada | D resolución Laravel completa |
| A-03 | P cualquier URL no vacía, sin interpretación | D parser/opciones efectivas Laravel |
| A-04 | P puerto incorrecto/string/null/lista | D driver real |
| A-05 | P sga_dev rechazado | D frontera SO/ACL, sin contactar DEV |
| A-06 | P login no enrolado | D autenticación exacta; antecedente ACL 01B-R |
| A-07 | P nombre parecido y distinto caso | D conexión real vigilada |
| A-08 | P nombre vacío y campo faltante | D fallo real sin recreación automática |
| A-09 | P system_identifier distinto | D clúster sintético distinto, sin escritura |
| A-10 | P UUID/generación/perfil/cardinalidad/marca ausente | D helper/marca real bajo actor |
| A-11 | P OID distinto | D recreación o clon autorizado y nuevo enrolamiento |
| A-12 | P superuser/bypass/propiedad o flags faltantes | D catálogos/privilegios reales por etapa |
| A-13 | P current_user/session_user y rol efectivo incorrectos | D SET ROLE/reconexión reales |
| A-14 | P cache estándar/alternativa simulada con archivos existentes no ejecutados | D ruta efectiva de Application antes de LoadConfiguration |
| A-15 | P selección y centinela exactos; rechazo antes de leer .env | D configuración Laravel sin archivos del usuario |
| A-16 | P alternativas dusk.local/backup; Browser cerrado | D no intercambio/restauración en copia sintética E2E |
| A-17 | P APP_ENV heredado/argumentos; L entorno hostil saneado | D bootstrap real dentro de frontera |
| A-18 | P DB_*/PG*; L entorno cerrado comprobado en PHP | D libpq e hijos reales sin perfiles del custodio |
| A-19 | P entorno/contrato PHP incorrectos; L herramientas/INI fijos | D cuenta runtime, toolchain de exportación y cambios de INI |
| A-20 | P hijo/perfil/etapa/argumentos rechazados; L ocho negativas | D hijos permitidos y terminación/contención de árbol |
| A-21 | P runtime erróneo; L extensiones presentes comprobadas | D imagen sin módulo y rechazo previo sin fallback |
| A-22 | P read/write/direct/via y conexión secundaria | D manager/fábrica/conector reales |
| A-23 | P cambio dinámico y segunda identidad simulada | D purge/reconnect, variantes y setPdo bajo Laravel |
| A-24 | P efecto espía cero tras puerta/trait; bases con rechazo temprano | D instrumentación del ciclo real, sin destrucción inicial |
| A-25 | P operaciones/comandos/force rechazados por contrato | D comandos internos autorizados y sus subcomandos |
| A-26 | P argumentos/XML/schema-path no autorizados | D entrada de campaña real |
| A-27 | P/L scripts originales no admitidos | D SO/VM impide salida al omitir la guarda; PDO directo no interceptado |
| A-28 | P perfil restore deshabilitado | D campaña de recuperación independiente |
| A-29 | P operación restore rechazada | D servicio directo con guarda bajo perfil recovery |
| A-30 | Sin ensayo de artefactos | D procedencia/formato/SQL/rollback en clon de recuperación |
| A-31 | P search_path de config/identidad incorrecto | D sesión efectiva y enumeración de public |
| A-32 | P permisos de marca requeridos; antecedente 01B-R | D supervivencia frente a rebuild/limpieza reales |
| A-33 | Antecedente HBA/ACL 01B-R, no conexión en 01C | D ACL completa bajo nuevas identidades de proceso |
| A-34 | P flags de acceso a archivos/propiedad rechazados; antecedente 01B-R | D intentos SQL acotados bajo actor y membresías |
| A-35 | E2E bloqueado, sin HTTP | D identidad servidor/instancia y respuestas inesperadas |
| A-36 | P variable Dusk no autorizada | D HTTP/WebDriver y run-id en fase E2E |
| A-37 | No arranques; consulta local solo confirma ausencia de listener | D puerto ocupado por proceso sintético y rechazo supervisor |
| A-38 | P excepciones/null de conector/identidad/manifiesto, cero efectos | D fallos reales de lectura/permisos/conexión |
| A-39 | Barrera SO no implementada; campañas cerradas | D red/VM/ausencia de shares demostradas |
| A-40 | L corrida y entorno en rutas propias; no prueba de ACL | D write confinement y reparse/TOCTOU del runtime |
| A-41 | L huellas/versiones/INI; rechazo parcial por contratos | D enrolamiento de imagen/herramientas/recursos |
| A-42 | P operaciones ajenas y etapa incorrecta | D credenciales por proceso y época de campaña |
| A-43 | P :memory: positivo, archivo/pgsql auxiliar rechazados | D suite rápida autorizada sin persistencia |
| A-44 | Timeout/buffer del proceso puro; sin ensayos de campañas concurrentes | D serialización, disco/memoria, Job Object y recuperación tras aborto |

Los 130 casos son comprobaciones de implementación distribuidas en esas filas; no significan 44 casos de aceptación completados ni cobertura del dominio académico.

## 13. Cambios de .gitignore

Se añadieron exactamente `/backup_academico.sql`, `/.env.testing` y `/.lab-runs/`. `git check-ignore --no-index -v` confirmó coincidencias en líneas 9, 8 y 10 respectivamente. No se crearon .env.testing ni nuevos respaldos; no se movió/importó el dump.

No se ignoran globalmente *.sql; el SQL legítimo RLS/migraciones sigue visible. .gitignore no revoca acceso local ni elimina secretos rastreados. `scripts/verificar-supabase.php` sigue rastreado con los riesgos documentados; rotación/contención remota e historial no fueron modificados.

## 14. Riesgos residuales y bloqueos concretos

| Bloqueo / referencia | Consecuencia y estado |
|---|---|
| Custodia DPAPI bajo propietario con acceso a todos los secretos | No se permite Laravel con ese token. Falta identidad runtime/entrega de credencial por etapa; no se amplió ACL |
| Sin frontera de salida demostrada | PHP directo, pgsql nativo, binarios y descendientes podrían omitir guardas de aplicación. Requiere controles SO comprobados o VM sin NIC |
| Conector Laravel sin habilitar | GuardedFactory aborta; falta cableado PDO y beforeExecuting, validación pre-URL y revalidación de rol/reconexión. No retirar puertas solo para ejecutar suites |
| Fuente/manifest todavía no desplegados read-only para actor | Las huellas locales no son una frontera contra quien puede reescribir el código. Falta exportación/custodia de confianza |
| H-01/H-02/H-03/H-22 | Mitigación parcial por entradas cerradas y contratos; hallazgos abiertos hasta demostrar aislamiento en SGA-01D |
| H-04/H-05/H-16/H-21 | RLS, doble ejecución, descubrimiento de tests y recuperación fuera de ejecución actual; no corregidos |
| E2E, RLS y recuperación | Perfiles no habilitados; no bases nuevas ni permisos de limpieza concedidos |
| Procedencia oficial PostgreSQL | Huellas locales no certifican proveedor/firma/actualizaciones. Verificación oficial pendiente; no se hizo una consulta de red para resolverla |

Un rechazo total de campañas es el estado seguro actual, no evidencia de que las suites funcionales ya estén adaptadas. Los catches del transporte abortan sin ejecutar el efecto; excepciones del propio efecto se propagan sin reintento. No se introdujo lógica de clasificación de SQL arbitrario para prometer una protección que correspondería a permisos PostgreSQL y al SO.

## 15. Plan exacto para SGA-01D

**Requiere una nueva autorización. No se inicia con esta entrega.**

1. Resolver la frontera: revisar una propuesta concreta de cuenta estándar/ACL/ejecutables y bloqueo de salida que cubra descendientes en Windows, o aprovisionar VM sin NIC y sin secretos del host. Autorizar por separado las operaciones de cuenta, ACL o red que sean necesarias; no aprobar genéricamente todo el equipo.
2. Exportar fuentes/toolchain revisadas sin .env reales, respaldo, .git, literales ejecutables H-22 ni perfiles del usuario. Fuente/manifiesto/guardas de solo lectura para runtime y escritura solo en su corrida. Verificar firma/procedencia oficial de binarios y presupuesto de recursos.
3. Implementar y probar la entrega de una sola credencial de etapa al token correcto. Comprobar que el actor no puede leer ni pedir secretos admin/migrator/fixture, PGDATA o configuración administrativa. Si no se demuestra, conservar la puerta cerrada.
4. Integrar el conector real antes de la primera llamada PDO y el observador G02 sobre el PDO efectivo antes de consultas. Validar configuración antes y después del parser URL, conexiones dinámicas/read/write/direct, purge/reconnect y cambios de rol; prohibir o instrumentar setPdo/extend que omitan el conector. Instalar LaravelBridge antes de Kernel::bootstrap en una entrada propia, sin usar Artisan original.
5. Ejecutar primero A-* con transporte instrumental y contadores; luego, solo con autorización de arranque local, validar proceso/PID/directorio/config y abrir conexión al único destino enrolado. Leer identidad/privilegios por actor y repetir tras reconexión. No usar migración como primera prueba.
6. Demostrar negativas de destino, entorno/cache, cuenta, hijos y barrera SO sin contactar Supabase. En VM demostrar ausencia de NIC/shares; en modo nativo exigir evidencia equivalente, sin atribuirla a flags PHP.
7. Solo tras esas puertas, autorizar explícitamente la preparación de esquema con migrator y fixtures con su proceso; actor sin DDL/TRUNCATE. Una primera reconstrucción en sga_test vacío usaría migraciones PHP, no dump ni restauración. Decidir y verificar limpieza/marca separadamente antes de habilitar traits alternativos.
8. Validar el perfil SQLite rápido y la campaña funcional PostgreSQL por separado. Mantener RLS/E2E/recuperación pendientes de sus fases, conservar evidencia sanitizada y detener exclusivamente procesos propios. No cerrar H-* por un resultado de contrato puro.

Hasta completar los pasos aplicables, no ejecutar `artisan test`, `artisan dusk`, Composer dev/e2e ni diagnósticos originales. Una autorización para SGA-01D deberá delimitar si permite arranque/conexiones/migraciones; este plan no las concede.

## 16. Cumplimiento de restricciones

No se inició PostgreSQL ni se abrió conexión a Supabase o cualquier base, incluida SQLite. No se ejecutaron Laravel, Artisan, Dusk, PHPUnit, Composer scripts, suites funcionales, migraciones, seeders, restauraciones o respaldos. Las únicas ejecuciones PHP fueron lint, consulta de nombres de variables de un entorno sintético y el ejecutor puro propio.

No se modificaron .env de desarrollo, modelos/controladores/servicios, configuración general, bootstrap/app, dependencias, vendor, migraciones, seeders, factories, PATH global, firewall, servicios, registro o políticas Windows. No se crearon cuentas ni se ampliaron ACL del laboratorio. La lectura aprobada bajo el custodio se limitó al manifiesto público/definición del helper; no incluyó secretos ni conexiones.

**Excepción de presentación:** una lectura completa de `Contexto.md:948` mostró el literal de una contraseña sintética documentada históricamente para E2E. No se reproduce aquí ni se utilizó. Fue un incumplimiento de la prohibición de mostrar contraseñas incluso de fixtures; por ello no se declara cumplimiento íntegro de esa restricción. No se imprimieron credenciales reales de bases, tokens, DSN completos ni contenido de respaldos/archivos secretos. Las demás inspecciones sensibles se filtraron antes de su salida. Los valores aleatorios de los contratos nuevos solo viven en memoria de la prueba pura y no se imprimieron ni son credenciales utilizables.

Se preservó el respaldo y todos los cambios del usuario. No hubo commits, cambios de rama ni operaciones destructivas Git. Las restricciones operativas se respetaron.

La consulta final local confirmó cero procesos PostgreSQL y cero listeners en 55432, sin establecer conexión. **SGA-01C termina con contratos y rechazo temprano implementados, integración real bloqueada por las condiciones expresas anteriores y sin aprobar el aislamiento integral ni continuar automáticamente con SGA-01D.**
