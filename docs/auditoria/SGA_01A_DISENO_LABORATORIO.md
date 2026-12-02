# SGA-01A — Diseño del laboratorio PostgreSQL y aislamiento de pruebas

Fecha: 2026-12-01. Estado: **diseño, sin implementación ni pruebas**. Revisión de origen: `74243c31e7c91f7d87f35a5369941b49fe732b4e`, rama `version_final`, árbol con cambios previos del usuario.

Referencias leídas completamente: `Contexto.md` y `docs/auditoria/SGA_00_RECONOCIMIENTO.md`. Se conservan los identificadores **H-01 a H-24**, sin renumerar ni cerrar hallazgos. Esta fase diseña la respuesta a H-01, H-02, H-03 y H-22, y prepara la validación de H-04, H-05, H-16 y H-21.

El mensaje recibido termina en «Base», en la actividad G. Se solicitó su continuación durante el trabajo y no llegó antes de elaborar este documento. Se adoptó este nombre de archivo y se amplió la matriz negativa con escenarios razonables; no se presupone haber recibido requisitos posteriores a ese corte.

## 1. Decisión propuesta y límites de la garantía

**Recomendar un laboratorio automatizado en una VM Windows sin adaptadores de red, con PostgreSQL y navegador dentro de la misma VM.** Reservar el desarrollo manual para otro clúster y otras credenciales, fuera de esa VM. VirtualBox está presente en el equipo; no se abrió ni configuró. La disponibilidad de una imagen Windows, licencia, virtualización utilizable y capacidad efectiva de ejecución queda pendiente.

El laboratorio combina cuatro barreras independientes:

1. **Frontera del sistema:** VM sin NIC, sin NAT, puente, red interna, host-only ni reenvíos; sin carpetas del usuario montadas, credenciales del host, portapapeles compartido o arrastre de archivos durante las pruebas. El código entra mediante un paquete de fuentes y herramientas revisado, sin archivos secretos, respaldos reales ni configuración de desarrollo.
2. **Frontera PostgreSQL:** escucha IPv4 loopback explícita, autenticación SCRAM, acceso por pareja exacta base/rol, CONNECT de PUBLIC revocado y privilegios mínimos por entorno. No hay credenciales de desarrollo ni administración en los procesos de aplicación/prueba.
3. **Guarda antes de conexión:** lanzador con entorno nuevo, manifiesto de perfil, bootstrap temprano y conectores vigilados. Se rechazan destinos y opciones ambiguos antes de llamar a PDO/libpq.
4. **Guarda antes de destrucción:** comprobación no destructiva de la identidad del servidor/base en la conexión que efectuará la operación, más autorización explícita de la clase de operación. Repetir tras reconexión y para cada conexión alternativa.

**No se afirma que estas barreras existan hoy.** El repositorio actual no debe ejecutarse como si ya estuviera aislado. Una comprobación PHP de DB_HOST no restringe PDO directo, extensiones pgsql, binarios externos ni un proceso hijo que la omita. Un usuario local con privilegios de administrador, el hipervisor o un aprovisionador de confianza pueden cambiar las barreras: quedan fuera de la garantía frente a errores de configuración y comandos del laboratorio. Tampoco se promete disponibilidad absoluta ante agotamiento de recursos del equipo; se limita el consumo y se serializan las campañas.

La alternativa nativa Windows/Laragon es útil para desarrollo manual e inventario. **No satisface todavía la garantía de salida bloqueada**: no se inspeccionaron ni modificaron reglas de firewall, y escuchar solo en loopback no impide a PHP hacer conexiones salientes. Si se desea ejecutar campañas nativas, su aceptación queda condicionada a controles de red por identidad/proceso, cobertura de hijos y demostración independiente. No se atribuye esa garantía al firewall existente.

## 2. Inventario local verificado

### 2.1 Equipo, recursos y consultas realizadas

| Elemento | Observación local |
|---|---|
| Sistema | Microsoft Windows 10 Home, 22H2, versión 10.0.19045, revisión de registro 7725, 64 bits |
| Procesamiento | 4 procesadores lógicos |
| Memoria | 15.87 GiB físicos; aproximadamente 8.71 GiB disponibles al consultar |
| Disco C: | 446.5 GiB totales; 50.3 GiB libres |
| Disco E: | 596.2 GiB totales; 53.8 GiB libres |
| VirtualBox | Binarios en `C:/Program Files/Oracle/VirtualBox/`; ProductVersion 7.2.6.172322 |
| VMware | No encontrado en `C:/Program Files/VMware` |
| Dependencias presentes | `vendor/`: unos 102 MiB; `node_modules/`: unos 70 MiB, tamaños de archivos sin estimar espacio adicional de filesystem |

CIM fue denegado por el sandbox inicialmente. Se repitió exclusivamente el inventario de OS, memoria, discos, servicios y listeners con la aprobación de ejecución solicitada por la herramienta. Esa consulta no inició servicios ni conexiones. Los ceros/null de la consulta denegada **no** se tomaron como medidas reales.

Se consultó la tabla local de listeners TCP, sin intentar conectar ni reservar sockets. En ese instante no había listeners en **5432, 55432, 55433, 55434, 8299 ni 9515**. Esto no demuestra reserva ni garantiza disponibilidad futura; faltan comprobar rangos excluidos, otras reservas y carreras de arranque antes del aprovisionamiento. No se utilizó `fsockopen`, Test-NetConnection ni una conexión de cliente PostgreSQL.

Presupuesto inicial propuesto para una sola VM: 2 vCPU, 6 GiB de RAM, disco dinámico con límite inicial de 24 GiB y presupuesto total de unos 40 GiB incluyendo snapshots y artefactos. Mantener al menos 10 GiB libres en el volumen anfitrión y abortar nuevas campañas si no se cumple. Son límites de diseño sujetos a medir la imagen elegida; los recursos observados permiten considerar viable una campaña serial, no demostrar rendimiento E2E ni varias VMs simultáneas. No se creó ninguna VM.

### 2.2 PHP, configuración y extensiones

| Elemento | PHP de Laragon | PHP resuelto por PATH |
|---|---|---|
| Ejecutable | `E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe` | `C:/Users/huesi/AppData/Local/Microsoft/WinGet/Packages/PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe/php.exe` |
| Versión CLI | 8.3.30, ZTS, compilación VS16 x64 | 8.5.8, ZTS, compilación VS17 x64 |
| php.ini cargado | `E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.ini` | Ninguno |
| INI adicionales | Ninguno informado por `--ini` | Ninguno informado por `--ini` |
| pdo_pgsql / pgsql | Ambos disponibles | Ambos ausentes de la lista de módulos |
| libpq del PHP | 14.20, informado por ambos módulos PostgreSQL | No aplicable |
| SQLite | PDO SQLite y sqlite3 disponibles | No aparecen en los módulos |
| Módulos críticos adicionales | curl, openssl, mbstring, fileinfo, gd, intl, zip, XML y demás requisitos listados debajo | Faltan curl, openssl, mbstring, fileinfo, gd y zip, entre otros |

Las extensiones requeridas por paquetes de `composer.lock` son: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `Phar`, `session`, `SimpleXML`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip` y `zlib`. Todas aparecen en la lista de módulos del PHP de Laragon. Además, el proyecto necesita **PDO y pdo_pgsql** para la conexión Laravel, **pdo_sqlite/sqlite3** para la suite rápida y herramientas SQLite, y puede usar **pgsql** en herramientas nativas si posteriormente se autorizan. La presencia de pgsql no reemplaza a pdo_pgsql. Xdebug/PCOV no se encontraron; no son necesarios para ejecutar pruebas, pero la medición de cobertura exige un motor compatible y autorización posterior para instalarlo si se decide.

No se ejecutó el autoload del proyecto. `php --ini`, `-m`, `--ri` y consultas de versión/int-size no inicializan Laravel ni una conexión. La compatibilidad de libpq 14.20 con el servidor 17.12 y SCRAM debe verificarse funcionalmente en el laboratorio; tener cliente y servidor con distinto número mayor no prueba por sí mismo incompatibilidad ni compatibilidad completa.

### 2.3 Composer y paquetes bloqueados

Composer está **fuera del PATH** en esta sesión: `E:/laragon/bin/composer/composer.phar` y `composer.bat`. Su consulta de versión, invocada con PHP 8.3.30 y `--no-plugins --no-scripts --no-interaction`, informó **Composer 2.9.4**. No se ejecutó `diagnose`, install, update, check-platform-reqs ni ningún script del proyecto. El `.bat` existente invoca simplemente `php`, por lo que no fija la herramienta adecuada.

El lock contiene 94 paquetes de producción y 36 de desarrollo. Se inspeccionaron sus restricciones PHP/extensiones: los rangos declarados son compatibles con PHP 8.3.30; `maennchen/zipstream-php` requiere además `php-64bit: ^8.3`. El `vendor/composer/platform_check.php` instalado comprueba PHP >=8.3.0 y enteros de 64 bits, no certifica por sí solo todas las extensiones.

| Paquete principal | Versión bloqueada | Requisito PHP bloqueado |
|---|---|---|
| laravel/framework | 13.25.0 | ^8.3 |
| spatie/laravel-permission | 8.3.0 | ^8.3 |
| maatwebsite/excel | 4.0.3 | ^8.3 |
| barryvdh/laravel-dompdf | 3.1.2 | ^8.1 |
| laravel/sanctum | 4.3.3 | ^8.2 |
| laravel/dusk | 8.7.2 | ^8.1 |
| php-webdriver/webdriver | 1.16.0 | ^7.3 o ^8.0 |
| phpunit/phpunit | 12.5.33 | >=8.3 |
| Symfony principales | 7.4.x | >=8.2 |

**Conclusión:** PHP 8.3.30 de Laragon es una opción viable como ejecutable uniforme, según plataforma y módulos verificados. No es una certificación funcional del proyecto. La uniformidad requiere fijar ejecutable e INI en cada proceso: `PHP_BINARY` conserva el ejecutable del padre, pero un hijo no hereda automáticamente su argumento `-c`. El manifiesto deberá transportar la ruta de INI y validar `PHP_BINARY`, versión, arquitectura y archivo cargado en el hijo. No usar el `.bat` de Composer ni cadenas con `php`, `@php` o fallback al PATH sin controlar su resolución. No cambiar el PATH global; las rutas dentro de una VM se enrolan de nuevo en su manifiesto y no se supone que coincidan con E:.

### 2.4 Node, npm, Chrome y herramientas PostgreSQL

| Herramienta | Estado |
|---|---|
| Node | `C:/Program Files/nodejs/node.exe`, versión 24.20.0 |
| npm | `C:/Program Files/nodejs/npm.cmd`, versión 11.19.0; npm.ps1 está bloqueado por la política de PowerShell. No se cambió esa política |
| Vite / plugin Laravel | Bloqueados 8.2.1 / 3.2.0; ambos declaran Node `^20.19.0 || >=22.12.0`, compatible por rango con el Node observado |
| Chrome | `C:/Program Files/Google/Chrome/Application/chrome.exe`, metadatos 158.0.8127.88; no se abrió |
| ChromeDriver | `vendor/laravel/dusk/bin/chromedriver-win.exe`, versión 155.0.8059.84; solo se consultó `--version`, no se inició el servicio |
| Coincidencia navegador/driver | Principales 158 frente a 155: requiere alinear o verificar un par compatible antes de E2E; no se descargó ni sustituyó nada |
| PostgreSQL | Binarios existentes en `E:/laragon/bin/postgresql/postgresql-17.12-1-windows-x64/bin/` |
| Versiones PG | postgres, psql, pg_dump, pg_restore, initdb y pg_ctl informan **17.12** mediante `--version` |
| PATH PG | Ninguno de esos ejecutables se resolvió en PATH |
| Registro/servicios | Sin servicios cuyo nombre/display name contenga postgres/pgsql en la consulta autorizada; no existe la clave de instalaciones PostgreSQL estándar inspeccionada |
| Otras ubicaciones | No se encontraron carpetas PostgreSQL en Program Files/Program Files (x86); sí la distribución de Laragon indicada. La búsqueda fue acotada, no una búsqueda exhaustiva de todos los discos |
| Datos/estado | No está `E:/laragon/data/postgresql`; la distribución observada no tiene directorio data al primer nivel. No demuestra inexistencia de otros clústeres o de una configuración particular de Laragon |

Las rutas completas de las seis herramientas se obtienen anexando respectivamente `postgres.exe`, `psql.exe`, `pg_dump.exe`, `pg_restore.exe`, `initdb.exe` y `pg_ctl.exe` al directorio bin anterior. No se usaron para conectar, inicializar, arrancar ni restaurar. La falta de servicio registrado no descarta ejecución manual; la tabla de listeners solo describe los puertos consultados en ese instante.

## 3. Topología, bases y ciclo de vida

```mermaid
flowchart LR
  HOST[Windows 10 / Laragon: desarrollo manual] --> DEV[Clúster DEV local: puerto 55433 propuesto / sga_dev]
  PKG[Paquete revisado: fuentes y herramientas sin secretos] --> VM[VM Windows de pruebas sin NIC]
  VM --> SUP[Supervisor y manifiesto del perfil]
  SUP --> DB[PostgreSQL loopback 127.0.0.1:55432]
  SUP --> PHP[PHP 8.3 / runner / hijos controlados]
  SUP --> WEB[Servidor E2E loopback:8299]
  SUP --> CH[Chrome + ChromeDriver loopback:9515]
  PHP --> DB
  WEB --> DB
  CH --> WEB
```

No hay enlace de red VM→host/Supabase. Los puertos de la VM pertenecen a su propia pila de red; su disponibilidad se comprobará allí cuando exista. La transferencia de artefactos se hace con la VM detenida o por un mecanismo controlado posterior; no se deja un share escribible del host durante la campaña. El código fuente original no se monta con sus .env o directorios privados.

| Base propuesta | Finalidad | Vida recomendada / aislamiento |
|---|---|---|
| sga_dev | Desarrollo manual con datos sintéticos o autorizados | Persistente, clúster DEV separado en host u otra VM; nunca en credenciales/perfiles automáticos |
| sga_test | Funcionales, integración y concurrencia PostgreSQL | Desechable por campaña en VM sin NIC; preservar evidencia/fixtures mediante artefactos, no depender de residuos de corridas previas |
| sga_e2e | Navegador y servidor dedicados | Separada de test, mantiene datos entre pasos/clases según estrategia de la campaña; recreable al inicio de una corrida completa |
| sga_rls_test | SQL de policies, usuarios bajo RLS e integración combinada | Temporal por campaña, con instalador de esquema/policies separado del actor de prueba |
| sga_restore_test | Restauración, fallos y recuperación | Temporal, preferentemente en clon de VM exclusivo de recuperación, sin otras bases de negocio presentes |
| SQLite :memory: | Unitarios y funcionales rápidos compatibles | Sin servidor; permitir exclusivamente :memory: y bloquear conexiones auxiliares de red |

Se conservan **las cinco identidades lógicas**; no es necesario mantener las cinco bases aprovisionadas a la vez. La opción inicial más segura opera un perfil automatizado por vez en una VM limpia o su clon: solo la base objetivo de negocio y las bases administrativas estándar con CONNECT denegado a los actores de prueba. No se renombra una base de desarrollo para reutilizarla como test.

Si posteriormente se requiere concurrencia entre suites, usar VMs/clústeres distintos y roles/almacenamiento distintos, con presupuesto de recursos explícito. La concurrencia de un caso académico se implementa con varias conexiones del **mismo** perfil, no ejecutando E2E y restauraciones sobre la misma base. No habilitar automáticamente ParallelTesting con sufijos de base: cada nombre/worker tiene que estar enrolado exactamente, no aceptado por prefijo o regex amplia.

Los aprovisionadores pueden crear/eliminar las bases temporales fuera del runner. Una recreación cambia OID/marca/época: requiere nuevo enrolamiento antes de ejecutar cualquier prueba. No se permite que una cuenta de pruebas cree otra base para saltarse el perfil.

## 4. Roles, privilegios y aislamiento entre bases

Los siguientes son **identificadores propuestos**, no credenciales reales. Ninguna contraseña se incluye en el documento. Por cada perfil PostgreSQL se instancian roles propios; `P` significa test, e2e, rls o restore, y no constituye un comodín aceptado por una guarda.

| Responsabilidad | Rol propuesto | Permisos requeridos / prohibidos |
|---|---|---|
| Inicialización del clúster | Administrador de aprovisionamiento, fuera de runners | Privilegios iniciales suficientes para crear roles/bases/HBA y enrolar identidad. Si requiere superusuario de clúster, uso solo durante aprovisionamiento, secreto separado y no disponible a la aplicación |
| Propiedad de base y marca | `sga_P_db_owner`, NOLOGIN, y propietario de guardas NOLOGIN | Posee base/metadata protegida; ninguna membresía para aplicación o pruebas. Las operaciones administrativas se hacen por supervisor de confianza |
| Propiedad de esquema de aplicación | `sga_P_schema_owner`, NOLOGIN | Propietario de public/objetos de aplicación, sin propiedad de base ni esquema lab_guard; NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOREPLICATION, NOBYPASSRLS |
| Migración | `sga_P_migrator`, LOGIN | CONNECT solo a base P; capacidad SET ROLE exclusivamente a schema_owner P, necesaria para DDL/propiedad consistente. Sin ADMIN OPTION ni membresía en roles de otros perfiles o db_owner. Revocar acceso a su secreto después de preparar el esquema |
| Aplicación | `sga_P_app`, LOGIN | CONNECT P; USAGE public; SELECT/INSERT/UPDATE/DELETE en tablas necesarias; USAGE y SELECT en secuencias necesarias; funciones concretas permitidas. Sin CREATE en esquema/base, TRUNCATE, ownership, bypass ni capacidad SET ROLE a propietario/migrador |
| Fixtures y limpieza | `sga_P_fixture`, LOGIN | DML y, si la estrategia lo exige, TRUNCATE exclusivamente sobre tablas de aplicación P. No migraciones, DROP/ALTER ni escritura en lab_guard. Nunca compartir este secreto con servidor web o navegador |
| Actor de pruebas funcionales | `sga_test_actor`, LOGIN | Privilegios equivalentes al runtime de test, sin DDL/TRUNCATE; los tests HTTP usan este rol mientras la preparación usa otro proceso/credencial |
| RLS | `sga_rls_actor_a` / `sga_rls_actor_b`, LOGIN | DML mínimo y contexto autorizado en sga_rls_test; no owners, no membresía que permita convertirse en owner, NOSUPERUSER y NOBYPASSRLS. Validar también privilegios heredados |
| Recuperación | `sga_restore_operator`, LOGIN | Solo sga_restore_test; DELETE/INSERT/SELECT y UPDATE de secuencias para setval cuando corresponda; DDL únicamente si el caso de restauración de estructura lo exige, en un proceso separado con migrator |
| Verificación de identidad | Acceso estrecho a `lab_guard` | Solo USAGE/SELECT de la marca y EXECUTE del helper fijo de identidad, sin privilegios globales de monitorización ni escritura |

El migrador efectúa SET ROLE al propietario del esquema antes de crear objetos; la identidad distingue **session_user** (login autenticado) de **current_user** (rol efectivo). Solo ese perfil/etapa acepta la pareja. Runtime no recibe esa membresía. Los grants por defecto deben configurarse para el rol que realmente crea objetos y reaplicarse/verificarse tras rebuild: GRANT sobre tablas actuales no cubre automáticamente tablas futuras.

**CONNECT de PUBLIC es una barrera obligatoria.** PostgreSQL concede por defecto CONNECT y TEMPORARY en bases a PUBLIC; la ausencia de un GRANT explícito al usuario no basta para negar acceso. El aprovisionamiento del clúster de laboratorio debe:

- Revocar CONNECT y TEMPORARY de PUBLIC en todas sus bases, incluidas postgres y template1 donde corresponda; no alterar clusters existentes ajenos.
- Crear bases desde una plantilla limpia y asignar CONNECT solo a los logins exactos del perfil. Revisar de nuevo ACL tras cada creación, clon o restauración.
- Revocar CREATE de PUBLIC en public y privilegios implícitos no necesarios. No conceder TEMPORARY salvo caso documentado de la suite y solo en su base.
- Revocar EXECUTE de PUBLIC en funciones privadas y establecer default privileges del propietario creador. La función de marca tiene grants mínimos propios.
- No conceder pg_read_server_files, pg_write_server_files, pg_execute_server_program, membresías de administración, privilegios de replicación o acceso a servidores FDW. No instalar dblink/FDW o lenguajes no confiables como parte del baseline sin un caso expresamente autorizado.
- Prohibir autenticación de cuentas automatizadas en sga_dev y de cualquier rol distinto al definido para la base; reforzar con HBA. sga_dev está además en otro clúster/frontera de VM.

Pruebas de ACL comprobarán tanto autenticación nueva como privilegios de sesiones existentes. CONNECT se evalúa al conectar: revocarlo no es una revocación automática de sesiones ya abiertas. El supervisor no inicia campañas con sesiones de un perfil anterior y rota/revoca sus credenciales al terminar.

No se pretende que un rol de runtime ejecute RefreshDatabase sin DDL: eso fallaría por diseño. Separar explícitamente etapa de aprovisionamiento/limpieza y etapa de ejercicio de aplicación; cualquier adaptación de traits quedará en código propio, nunca en vendor.

## 5. Red, credenciales y directorios

### 5.1 Escucha y autenticación PostgreSQL propuestas

Configurar el clúster dedicado con `listen_addresses=127.0.0.1`, puerto **55432** y conexión TCP explícita. No usar localhost, listas de hosts, resolución DNS ni fallback IPv6. IPv6 queda rechazado en la primera versión; si se habilita después, requiere allowlist exacta de ::1 y casos negativos propios. DEV se separa en el puerto propuesto 55433 y no es alcanzable desde la VM.

HBA debe contener reglas ordenadas por pareja exacta base/rol y dirección 127.0.0.1/32, autenticación `scram-sha-256`, seguidas de rechazo general IPv4 e IPv6. No utilizar trust, reglas de red amplia ni `all` como base/usuario de una regla permisiva. La primera coincidencia de HBA decide; no hay fallback posterior al fallar la autenticación. El aprovisionador tiene su acceso administrativo separado, no una regla comodín reutilizable por los actores.

SCRAM controla autenticación; no equivale a cifrado completo del transporte. Dentro de una VM sin NIC y solo loopback se puede adoptar un modo SSL explícito sin fallback, documentado en el manifiesto. Si se requiere TLS, usar certificados locales de la campaña y validación de identidad/cadena adecuada, sin acceso externo para obtenerlos. No presentar `sslmode=prefer` como prueba de seguridad del destino. No se cambiaron postgresql.conf ni pg_hba.conf.

La restricción de escucha protege entradas al servidor. La ausencia de NIC en la VM protege salidas hacia bases externas y el host. No bastan DNS bloqueado, `allow_url_fopen=0`, desactivar curl o un Job Object de Windows para impedir sockets PostgreSQL. El Job Object sí puede limitar descendientes, CPU/memoria y terminar el árbol del runner; no se le atribuye filtrado de red.

### 5.2 Entorno nuevo y secretos sintéticos

El supervisor deberá crear cada proceso con **entorno vacío más allowlist**, no copiar y después sobrescribir DB_HOST. En Windows esto puede implementarse mediante ProcessStartInfo con UseShellExecute=false y limpieza del bloque EnvironmentVariables antes de asignar valores. Fijar de forma controlada SystemRoot, directorio de trabajo, TEMP/TMP, rutas de herramientas y perfil de usuario de laboratorio. El usuario de Windows de prueba no es administrador y no puede leer configuración del host, de DEV o del aprovisionador.

Excluir DB_* y APP_* heredadas, variables PG* de libpq —incluidas PGHOSTADDR, PGSERVICE, PGSERVICEFILE, PGPASSFILE, PGPASSWORD y PGOPTIONS—, PHPRC/PHP_INI_SCAN_DIR heredadas, proxies, credenciales cloud, rutas de HOME/USERPROFILE/APPDATA y overrides de Dusk. Reintroducir únicamente los valores decididos por el manifiesto. Bibliotecas pueden leer archivos de servicio/contraseña por defecto en el perfil: usar directorios vacíos propios, no el perfil real del usuario.

`Symfony Process(args, cwd, env)` **no implica entorno vacío**: `vendor/symfony/process/Process.php:327-331` combina su array con el entorno por defecto. El proceso raíz limpio limita lo heredable; cada invocación hija comprueba/reconstruye su entorno, bloquea variables no permitidas y usa arrays de argumentos. Un hijo con env parcial de un padre no saneado no es aceptable.

Los secretos sintéticos se generan después del aprovisionamiento, con alcance por etapa y duración de campaña; no se guardan en Git ni se imprimen. El manifiesto público guarda nombres de perfil/base/rol propuestos y huellas de herramientas, no contraseñas. Los valores secretos provienen de un almacén local de la VM con ACL restringida; si una biblioteca necesita un archivo efímero, solo es legible por el proceso autorizado y se destruye al finalizar. La aplicación no recibe credenciales de migración/limpieza/administración. No se usan credenciales académicas ni una cuenta Director como identidad del servidor.

### 5.3 Separación de estado por corrida

Diseño lógico bajo un directorio raíz de laboratorio enrolado, por ejemplo `C:/SGALab/` dentro de la VM; la ruta real se calcula y valida, no se fija en XML versionado:

```text
toolchain/                     herramientas verificadas, sin escritura del runner
source/<revision>/             copia revisada sin .env, .git o respaldos operativos
control/                       manifiestos y enrolamiento; escritura solo del supervisor
clusters/<profile>/            PGDATA; sin acceso de escritura del usuario PHP
runs/<run-id>/<profile>/
  logs/ sessions/ cache/ views/ temp/ browser/ backups/ evidence/
```

Configurar storage_path y rutas de logs, sesiones, caché, vistas compiladas, archivos temporales, PHPUnit cache y artefactos Dusk a la corrida. Los snapshots y ZIP de recuperación no comparten directorio ni política de retención con respaldos operativos. Validar rutas canónicas y rechazar enlaces/reparse points hacia fuera; limitar bytes, tiempo, conexiones y número de procesos.

Correo en array/falso; notificaciones mediante dobles verificables; colas con fake o sync solo si sus efectos externos están sustituidos. Cache/sesiones en array para suite interna y file aislado para navegador. No habilitar scheduler, workers, SMTP, Redis compartido, S3 ni telemetría externa. Preparar recursos de fuentes/CDN y frontend para servirlos localmente; un fallo por falta de CDN no autoriza dar Internet a la VM. Las dependencias/build se prepararán en una etapa separada autorizada, no durante la ejecución de pruebas.

## 6. Dos niveles de guarda y marca persistente

### 6.1 Nivel 0: antes de Laravel, autoload y red

Un lanzador de confianza selecciona un perfil enumerado y verifica fuente, herramientas, INI, manifiesto, rutas y argumentos. Su bootstrap temprano de PHPUnit o entrypoint de servidor/CLI es código propio, pequeño y sin acceso a DB, anterior a vendor/autoload y a bootstrap/app. Prohibir una invocación directa de herramientas fuera del supervisor en las campañas aceptadas; no se considera que un booleano APP_ENV lo demuestre.

El perfil no puede ser elegido por un parámetro libre de base, conexión o DSN. Un manifiesto enrolado y de solo lectura del runner fija: revisión, run-id, motor, dirección literal, puerto, base exacta, login, roles efectivos admitidos, search_path, opciones PDO, nombres de conexiones permitidas, identidad esperada y clases de operación autorizadas. Falta, tipo inesperado, valores contradictorios, destino no incluido o manifest de otra corrida ⇒ **aborto sin fallback**.

No se carga un `.php` de cache desconocido para «ver qué contiene». El lanzador comprueba la ruta de cache antes del bootstrap y rechaza cualquier cache existente no autorizado. No arranca Laravel para limpiar una configuración insegura.

### 6.2 Nivel 1: configuración efectiva, antes de cada conexión

Registrar, desde entrypoints propios y antes de kernel::bootstrap, hooks **before/after LoadConfiguration**. El hook posterior ve la configuración efectiva antes de RegisterProviders y BootProviders; permite comprobarla antes de que un provider utilice DB. Un hook colocado solo en AppServiceProvider::boot sería tardío para otros providers.

Registrar un conector vigilado propio mediante el binding `db.connector.pgsql` o una extensión equivalente bien acotada del manager, disponible antes del primer uso. `ConnectionFactory.php:270-287` ofrece ese punto de extensión sin cambiar vendor. Vigilar también SQLite y rechazar los otros drivers en perfiles automáticos. No apoyarse únicamente en el evento de conexión establecida: para entonces PDO ya pudo contactar un servidor.

Validar todos los caminos de configuración, no solo database.default:

- Host literal único 127.0.0.1, puerto entero exacto, database y login exactos, driver pgsql y encoding UTF8; no cadenas de conexión proporcionadas por el caller.
- **DB_URL/url ausentes o vacíos por contrato.** En perfiles automáticos, cualquier URL no vacía se rechaza, aunque parezca coincidir; sus componentes y query string pueden sobrescribir DB_*.
- Reject de hosts múltiples, arrays no previstos, socket paths, parámetros con separadores, service/passfile/options externos y opciones de inicialización PDO no autorizadas.
- Conexiones read/write/**direct**, variantes `::read`, `::write`, `::direct`, connect_via_database y connect_via_port; el laboratorio inicial no usa esas variantes. Si una prueba las necesita, cada destino debe enrolarse y validarse por separado.
- Persistencia PDO desactivada y política explícita de prepares. No cambiar simultáneamente la semántica de prepares del proyecto para ocultar un error; cualquier variante se prueba como perfil documentado.
- Revisión de conexiones creadas por config dinámica, purge/reconnect, conexiones auxiliares de modelos y conexiones inyectadas/setPdo. No reutilizar una aprobación asociada solo al nombre de conexión.

Un PDO construido directamente por un script puede omitir esta capa. Ese camino queda excluido de los entrypoints aprobados y contenido por VM, HBA y ACL; los scripts H-22 no pasan a ser seguros porque exista un conector Laravel. Esta limitación debe aparecer en la aceptación de la implementación.

### 6.3 Nivel 2: identidad real antes de migrar, truncar, sembrar o restaurar

Después de aprobar configuración y restricciones del proceso, abrir **solo la conexión local permitida**. Ejecutar consultas de lectura y contrastar en la misma sesión:

| Comprobación | Fuente real / criterio |
|---|---|
| Motor | Driver PDO y protocolo de la conexión, pgsql exacto |
| Dirección/puerto | inet_server_addr()/inet_server_port(), 127.0.0.1 y puerto del perfil |
| Base | current_database() y OID de pg_database del nombre exacto |
| Identidad de login | session_user exacto, distinto de nombres de cuentas académicas |
| Rol efectivo | current_user exacto para la etapa; solo migración admite schema_owner predefinido |
| Clúster | system_identifier obtenido del servidor mediante pg_control_system o helper protegido que lo consulte en ese momento |
| Marca | UUID de instalación y de base, perfil y generación enrolados en lab_guard, coincidentes con el manifiesto fuera de DB |
| Contexto adicional | Versión mayor aprobada, search_path exclusivo de aplicación, ausencia de bypass/privilegios globales para actor |

Si no es posible leer una identidad requerida con los permisos mínimos aprobados, **abortar**. No degradar a APP_ENV, contiene «test», login web o cluster_name configurable. Un helper de identidad puede conceder solo el dato imprescindible de pg_control_system; no dar a runtime pg_monitor o permisos de lectura de archivos por comodidad.

Diseño del helper: sin argumentos ni SQL dinámico, devuelve únicamente identidad del clúster y marca; esquema protegido, referencias calificadas a pg_catalog, search_path fijo seguro, EXECUTE revocado a PUBLIC y concedido solo a roles autorizados. Si necesita SECURITY DEFINER, propietario NOLOGIN con capacidad mínima de lectura del dato de control y sin propiedad de objetos de negocio; revisión específica del helper antes de instalar. No reutilizar las funciones RLS de negocio como autoridad de enrolamiento.

**Marca que sobrevive al rebuild:** esquema `lab_guard` y tabla única `lab_guard.identity`, propiedad administrativa ajena al migrador/fixture/runtime. Sin FKs, vistas ni dependencias sobre public que un DROP CASCADE pueda arrastrar. search_path de aplicación exactamente public, sin lab_guard; identidad siempre consulta el nombre calificado. Bloquear escritura/ALTER/DROP/TRUNCATE del marcador para todos los roles que ejecutan pruebas o restauraciones.

El constructor PostgreSQL instalado limita dropAllTables al current schema listing (`PostgresBuilder.php:15-34,92-106`); DatabaseTruncation enumera ese mismo ámbito (`DatabaseTruncation.php:115-125`). Además habrá allowlist explícita de tablas de aplicación para limpieza y prohibición de incluir lab_guard. No confiar solo en exceptTables ni en que «nadie cambie search_path»: la guarda rechaza su alteración y PostgreSQL deniega modificar la marca. Confirmar que migrate:fresh, truncamiento, drop-views/drop-types permitidos y restore conservan la marca antes de aceptar el diseño implementado.

La marca no es un secreto ni una autenticación criptográfica por sí sola: una copia de una base podría copiarla. Se combina con system_identifier, OID/UUID de base, generación enrolada, frontera de VM y manifiesto protegido. Al clonar un clúster se debe generar una nueva identidad de instalación/enrolamiento aunque el system_identifier de la copia permanezca igual. Falta de manifiesto coincidente ⇒ rechazo, no autoenrolamiento desde datos que devuelve el destino.

### 6.4 Autorización de operación y comportamiento fail-closed

La conexión aprobada para runtime no autoriza migración o restauración. Una etapa destructiva exige perfil, identidad y permiso de operación coincidentes; no se puede convertir test en restore con `--force` o un campo del request.

Mantener la identidad verificada asociada al **PDO concreto**, rol y generación. No verificar una conexión A y destruir mediante B. No purgar/reconectar entre comprobación y operación; cualquier reconexión, variante directa o cambio de rol repite la validación. Los retries implícitos de conexión no pueden saltarla. Serializar ciclo de vida del clúster y excluir cambios administrativos de identidad durante una campaña. Cada proceso verifica por sí mismo, además de recibir el contexto del supervisor.

En cualquier error: terminar con código no cero, sin alternativa remota/SQLite, sin segundo intento con configuración distinta, sin sembrar parcialmente ni devolver una falsa aprobación. Mensajes y evidencias contienen códigos de rechazo, etapa y alias de perfil; no arrays completos de config, DSN, credenciales o salida sin filtrar de subprocesos. No capturar una denegación para continuar el pipeline.

SQLite :memory: es la excepción declarada de un perfil distinto: verifica driver y nombre exactos y bloquea todas las conexiones adicionales; no necesita identidad de servidor porque no hay servidor ni archivo persistente. No se elige como fallback cuando pgsql falla.

## 7. Orden de ejecución y puntos de interceptación

| Camino | Orden actual rastreado | Intercepción diseñada, antes del efecto |
|---|---|---|
| PHPUnit regular | XML → env forzadas → bootstrap vendor/autoload → crear test → parent::setUp → crear app/boot providers → traits → migrate:fresh → guarda local | Supervisor antes del runner; bootstrap propio antes de autoload; configuración tras LoadConfiguration antes de providers; conector antes de PDO; identidad antes de traits y dentro del camino de migración |
| Laravel TestCase | createApplication requiere bootstrap/app, llama Console Kernel bootstrap; luego setUpTraits | Override propio de createApplication para registrar hooks antes de kernel::bootstrap; no llamar parent y comprobar al retornar si parent ya bootstrapea |
| RefreshDatabase | beforeRefreshingDatabase → primera migración si no migrated → beginDatabaseTransaction | Hook propio previo al refresh y perfil que separe migrador del actor. No basta ese hook como primera defensa: providers ya pudieron conectar |
| DatabaseTruncation | beforeTruncatingDatabase → primera migrate:fresh o truncar tablas → seeder | Hook previo con identidad de cada conexión y allowlist de tablas; proceso fixture separado del servidor y actor |
| migrate:fresh | consulta repositorio → db:wipe → migrate → posibles schema dump y seed | Conector vigilado desde bootstrap y puerta de operación antes del comando y cada subcomando; revisar --database y variante directa, schema-path/path solo aprobados |
| Dusk CLI | Laravel se inicia antes de PHPUnit → selecciona archivo .env.dusk.<entorno> → respalda/copia .env → entorno mutable → proceso PHPUnit → restaura .env | Preferir runner Browser directo bajo supervisor, sin DuskCommand ni intercambio de .env. Si se conserva CLI, solo en copia desechable con archivos sintéticos y preflight anterior a Artisan |
| E2eTestCase | setUpBeforeClass → disponibilidad servidor → hijo migrate:fresh --seed → hijo seed escenario → login centinela → parent::setUp/truncamiento → guarda | Aprovisionar/sembrar antes del servidor mediante etapa vigilada; clase no lanza hijos sin permiso. Guardas de clase anteriores a prepararBaseDatos y a ChromeDriver, además de las de instancia |
| Preparación ChromeDriver | atributo BeforeClass inicia binario y sondea puerto | Supervisor valida herramienta, puerto y URL local exacta antes del atributo; no heredar DUSK_DRIVER_URL externo ni confiar solo en puerto abierto |
| Servidor E2E | .cmd fija SQLite; elige último php-* o PATH; Artisan serve arranca otro proceso | Supervisor elige binario/INI y perfil exactos; entrypoint vigilado de servidor, loopback y storage propios; vigilar el hijo servidor efectivo, no solo proceso Artisan padre |
| Seeder vía Artisan/tests | Laravel inicializado → db:seed → run → crea fixtures | Puerta de operación antes del comando y al entrar a seeders sensibles; identidad por conexión; permiso del rol fixture; clases de seeder allowlisted |
| Restauración CLI | handle → lee cabecera → estadoConexion ya consulta DB → confirma texto o --confirmar → restaurar | Preflight antes de iniciar Artisan, luego identidad antes de estadoConexion/primer uso DB. --confirmar no omite guardas; operador restore específico |
| RespaldoService::restaurar | extrae archivo → PDO → comprueba motor/BEGIN-COMMIT → crea backup previo → DB::unprepared | Identidad/permiso en entrada al servicio y en conexión efectiva, antes también del backup previo; procedencia/huella del artefacto y directorio exclusivos |
| Restauración web | sesión/middleware → controller → servicio | No abrir ese flujo con credenciales capaces de afectar DEV; servidor de perfil restore en VM exclusiva si se prueba UI; guarda también en servicio, no solo modal |
| PHP independiente H-22 | diagnostico-alumno arranca app y siembra; verificar-supabase abre PDO directo | No ejecutables por launcher de campañas. Para validarlos, copia instrumental y dobles; cualquier futura herramienta permitida incorpora preflight antes de autoload/PDO, sin confiar en Tests/TestCase |

Referencias principales: `tests/TestCase.php:15-32`; `tests/Browser/E2eTestCase.php:81-98,151,163-220`; `tests/DuskTestCase.php:17-48,74-75`; `scripts/servidor-e2e.cmd:17-43`; `app/Console/Commands/RespaldoRestaurar.php:25-27,57-68`; `app/Services/RespaldoService.php:317-342`.

El framework confirma el orden: `vendor/laravel/framework/src/Illuminate/Foundation/Testing/TestCase.php:43-71`; `Concerns/InteractsWithTestCaseLifecycle.php:96-106,222-235`; `RefreshDatabase.php:17-28,84-119`; `DatabaseTruncation.php:27-46`; `Console/Kernel.php:119-129`; `Http/Kernel.php:43-50`. Los comandos DB se encuentran bajo `Illuminate/Database/Console`, no Foundation/Console.

**Especialmente importante para PostgreSQL:** el compilador Laravel usa TRUNCATE con RESTART IDENTITY y, según su opción estática, CASCADE (`Query/Grammars/PostgresGrammar.php:704-707`). El «disable foreign keys» del schema builder usa SET CONSTRAINTS ALL DEFERRED, que no convierte FKs no diferibles en diferibles. No se presupone que exceptTables de E2E preserve tablas relacionadas bajo CASCADE. La estrategia inicial puede reconstruir/sembrar la base E2E antes de arrancar servidor en vez de trasladar sin análisis el truncamiento SQLite. Su aceptación debe comparar tablas preservadas, pivotes, FKs y secuencias.

## 8. Resolución de configuración y fuente inequívoca

### 8.1 Precedencia actual comprobada en fuentes

No existe una única precedencia universal independiente del punto de entrada. El flujo cambia entre PHPUnit, Artisan, servidor y Dusk:

| Fuente | Comportamiento comprobado / riesgo |
|---|---|
| Entorno de sistema/terminal | Llega al proceso si el lanzador lo hereda. Laravel usa repositorio de entorno inmutable; valores externos existentes pueden prevalecer sobre .env |
| phpunit.xml | 16 variables env con force=true; se aplican al proceso PHPUnit, no retroactivamente a un servidor ya iniciado |
| phpunit.dusk.xml | 19 variables con force=true, hoy SQLite/ruta absoluta. No protege el bootstrap previo del comando Artisan dusk |
| force de PHPUnit | PhpHandler hace putenv y $_ENV; no sincroniza automáticamente todas las entradas de $_SERVER. No diseñar una mezcla de lecturas ambiguas de las tres fuentes |
| Configuración cacheada | LoadEnvironmentVariables retorna antes de cargar .env si hay cache; LoadConfiguration puede requerir PHP cacheado con destinos antiguos |
| APP_CONFIG_CACHE | Puede cambiar la ruta del cache; relative se resuelve contra basePath y absolute se conserva. No basta comprobar bootstrap/cache/config.php |
| --env de Artisan | Si existe archivo correspondiente, se selecciona antes de APP_ENV; un hijo puede cambiarlo mediante argumentos |
| APP_ENV | Puede seleccionar archivo .env.<entorno>; el entorno final se detecta además desde config cargada, no prueba identidad de DB |
| .env.testing | Actualmente ausente; no se puede asumir que aísle algo. Si no existe el archivo específico Laravel puede seguir con el archivo base |
| .env | Declara pgsql/destino Supabase en la clasificación de SGA-00; no copiar al paquete de laboratorio |
| .env.dusk | Declara SQLite/dusk; no es la única alternativa seleccionable |
| .env.dusk.local | Declara pgsql/destino Supabase; Dusk prefiere .env.dusk.<entorno Laravel> cuando existe |
| DB_URL | ConfigurationUrlParser combina config, componentes de URL y opciones query, en ese orden; query puede sobrescribir incluso componentes. DB_HOST visible puede no ser el efectivo |
| Conexión directa | db:wipe puede preferir variante ::direct si existe; inspeccionar solo la conexión default es insuficiente |
| Entorno de hijos | Symfony mezcla con defaults; PHP_BINARY no fija INI; psql/libpq usan variables PG* y archivos propios |
| Config lanzador E2E | El .cmd fuerza DB_* para su árbol; no elimina por sí mismo todo el entorno, cache, otras conexiones ni archivos seleccionables |

Fuentes: `vendor/phpunit/phpunit/src/TextUI/Configuration/PhpHandler.php:133-149`; `vendor/laravel/framework/src/Illuminate/Support/Env.php:82-103`; `Foundation/Bootstrap/LoadEnvironmentVariables.php:20-58`; `LoadConfiguration.php:32-61`; `Foundation/Application.php:1324-1327,1386-1395`; `Support/ConfigurationUrlParser.php:30-51,60-70,113-125`; `Database/Console/Concerns/InteractsWithPooledConnections.php:17-24`; `vendor/laravel/dusk/src/Console/DuskCommand.php:268-304,367-388`.

Al inventariar esta sesión, no se encontraron las variables DB/PG/APP de la allowlist de observación en el entorno del proceso de consulta; eso no demuestra ausencia en otra terminal, configuración de usuario/sistema o proceso futuro. Se comprobó que `bootstrap/cache/config.php` está ausente, sin ejecutar ni imprimir caches; otros caminos de cache permanecen sujetos a preflight.

### 8.2 Fuente propuesta por suite

**Una autoridad:** manifiesto de perfil + identidad enrolada en control/ y secreto sintético asignado por supervisor. Los .env de desarrollo no son entradas de las suites automáticas.

| Suite | Fuente de configuración propuesta |
|---|---|
| SQLite rápida | Perfil sqlite-memory; configuración exacta driver/nombre en bootstrap propio; XML específico sin destinos alternativos |
| Funcional/integración pgsql | Perfil pg-functional con base sga_test y roles de etapa distintos; XML específico seleccionado por supervisor |
| Concurrencia | Perfil sga_test dedicado con conexiones múltiples declaradas, fixtures confirmados y sin transacción exterior única de RefreshDatabase |
| Browser | Perfil pg-e2e compartido por runner y servidor en identidad de DB/run-id, con logins distintos; XML Browser sin ruta E: fija |
| RLS | Perfil pg-rls con instalador/actores separados y comprobación de no bypass/owner |
| Recuperación | Perfil pg-restore solo en clon dedicado; operador y artefactos de esa campaña |

El XML versionado selecciona suites y un bootstrap relativo del proyecto, no una base/ruta absoluta de una máquina. El supervisor resuelve root, runtime y archivos desde ubicaciones canónicas y genera, si hace falta, una configuración temporal con rutas absolutas **solo de esa corrida**, sin introducirlas en Git. Los valores DB del manifiesto no se mantienen duplicados y divergentes entre XML, .env y scripts. Cualquier duplicación imprescindible se compara y falla si difiere, en vez de «ganar» silenciosamente una de las fuentes.

En un source exportado sin archivos de entorno reales, se fija explícitamente environmentPath a un directorio de la campaña y un archivo sintético conocido, o se evita cargar .env con una configuración propia revisada. No se deja que falte .env.testing y se use accidentalmente el .env original. APP_CONFIG_CACHE se fija a una ruta propia que no exista; cachear configuración queda deshabilitado inicialmente. Se rechazan --env, --database, --schema-path, --configuration y rutas elegidas por el caller fuera de la lista de argumentos del perfil.

### 8.3 Evitar el intercambio de entornos de Dusk

Preferencia: ejecutar posteriormente la suite Browser mediante el runner PHPUnit dedicado bajo supervisor, que prepara app/ChromeDriver según las clases Dusk, **sin invocar DuskCommand**. El código de DuskCommand confirma que su proceso final es PHPUnit; evitar el wrapper elimina su selección/copias/restauración de .env. Habrá que verificar en la fase autorizada qué tareas accesorias del comando se sustituyen (rutas de artefactos, limpieza controlada y opciones) y demostrar el ciclo completo.

Si se necesita mantener `artisan dusk`, ejecutarlo únicamente dentro de la copia desechable sin .env reales: antes de arrancar Artisan exigir el conjunto exacto de archivos sintéticos previsto, ausencia de alternativas no enroladas y de `.env.backup` preexistente. El intercambio ocurre solo en esa copia. Una restauración automática de Dusk jamás debe apuntar al repositorio original ni rescatar un backup del usuario. Un fallo no autoriza copiar sobre .env de desarrollo.

`composer e2e`, `composer test` y el .cmd actuales no serán los puntos de entrada del laboratorio hasta adaptarlos y revisarlos; hoy pueden iniciar procesos, limpiar cache e invocar Artisan con semánticas que no cumplen este diseño.

## 9. PostgreSQL requerido y separación de campañas

### 9.1 Versión mayor propuesta

Adoptar **PostgreSQL 17** para el primer laboratorio, con la distribución local **17.12** como candidato verificable; registrar hash/procedencia de los binarios antes de usarlos en una VM. No se afirma que sea la última revisión disponible ni la versión de Supabase. No se consultó Supabase ni Internet.

Justificación verificable: ya están disponibles servidor y utilidades 17.12; el código usa funcionalidades soportadas por esa mayor, sin una extensión de Supabase que obligue a emular su plataforma. El paquete contiene documentación PostgreSQL 17 utilizable sin red. El cliente libpq de PHP es 14.20: queda pendiente el ensayo de protocolo/autenticación, no se fuerza a igualar numeración sin evidencia. Requerimientos de seguridad/patch y del SO de la VM se revisarán antes del aprovisionamiento; no confundir «binario presente» con «instalación aprobada para arrancar».

| Característica del proyecto | Necesidad para laboratorio / evidencia |
|---|---|
| Enteros, bigserial/identidad y secuencias | PK/FK de migraciones; respaldos llaman pg_get_serial_sequence/setval. Verificar secuencias, límites y comportamiento después de fallo |
| Booleanos, decimal, fechas/timestamps, texto y enum | Estados académicos/pesos/notas/asistencias. Laravel puede representar enum mediante constraints; inspeccionar resultado real, no asumir ENUM nativo |
| Claves foráneas y acciones | CASCADE, RESTRICT, SET NULL en migraciones; probar integridad, borrado lógico frente a físico y truncamiento |
| Índices/unique | Notas, cierres y asistencias tienen claves compuestas; la ausencia de otras invariantes sigue en H-17, no se corrige aquí |
| JSON/JSONB y arrays | SQL RLS procesa request.jwt.claims::jsonb y roles text[]; probar formatos/errores, sin asumir Supabase Auth |
| SQL específico | information_schema y catálogo para introspección, búsqueda/agregación, secuencias y ramas del dashboard; conservar también casos SQLite |
| Funciones SQL/PLpgSQL y RLS | Instalador de policies independiente, ownership/EXECUTE/search_path examinados; no equivaler roles Spatie a roles PostgreSQL |
| Transacciones y concurrencia | Commit/rollback, bloqueos, aislamiento, reconexiones y condiciones de carrera con conexiones independientes |
| Recuperación | Formato propio SQL dentro de ZIP y, separadamente, archivos nativos generados en laboratorio; no confundir SQL plano con archivo custom de pg_restore |
| Servicios Supabase | No hay requisito observado de Auth/Storage/Realtime para levantar el dominio Laravel en PostgreSQL; su configuración remota queda desconocida |

No se requiere instalar extensiones no presentes en las migraciones para «hacer pasar» una prueba. Si aparece una dependencia real, debe registrarse y autorizarse; la marca de laboratorio tampoco necesita una extensión para generar UUID, que puede generar el supervisor.

### 9.2 Reconstrucción reproducible y policies versionadas

Primero crear base limpia, roles y lab_guard mediante aprovisionador; enrolar identidad; después ejecutar **las migraciones PHP existentes** bajo migrador vigilado. Guardar inventario de tablas, columnas, constraints, índices, secuencias y versiones de migración como evidencia futura. No usar `backup_academico.sql`, volcados operativos ni un schema dump desconocido como atajo.

El SQL `database/migrations/2026_11_09_000001_enable_rls_all_tables.sql` no lo ejecuta el migrador PHP. Diseñar un instalador versionado separado: manifiesto de archivos/huellas, orden, versión aplicada, transacción de instalación cuando corresponda y registro de evidencia. Antes de instalar, comprobar que sus referencias existen en el esquema construido; un fallo debe abortar, sin desactivar RLS ni omitir silenciosamente policies. El registro de instalación puede vivir en un esquema de control distinto de public; si public se reconstruye, debe detectar que las policies ya no existen y exigir reinstalación coherente, no creer solo en una fila histórica.

No se modifica aquí el SQL existente ni se resuelven sus fallos. Preparar tres campañas explícitas:

- **Autorización Laravel:** base nueva reconstruida por migraciones PHP, actor sin DDL/bypass, pruebas HTTP y de policies de aplicación. Es una línea base de aplicación; las migraciones PHP actuales no instalan el SQL RLS. No se deshabilita una RLS existente para obtener resultados ni se proclama cobertura RLS con esta campaña.
- **Integridad PostgreSQL:** esquema reconstruido, constraints y transacciones reales, varias conexiones cuando sea necesario; prepara también H-17/H-18 sin renumerarlos. No usar una transacción exterior común para casos que necesiten ver commits entre procesos.
- **RLS SQL y combinada:** sga_rls_test con policies instaladas y actores no propietarios, sin bypass ni membresías escalables. Incluir comprobación de relrowsecurity/relforcerowsecurity, owners, rol actual/sesión y matriz de lectura/escritura entre dos actores. Una campaña adicional combina Laravel y RLS para observar el middleware real.

TRUNCATE no está sujeto a políticas de filas; no debe concederse al actor RLS ni utilizarse como «prueba de que RLS protege destrucción». Limpieza y migración son fases privilegiadas limitadas a ese laboratorio, fuera de los actores.

### 9.3 Contratos incompatibles pendientes, sin corregir

| ID existente | Contrato observado | Validación preparada |
|---|---|---|
| H-04 | Middleware produce roles JSON y función current_user_roles castea text[] | Formatos válidos/inválidos y resultados efectivos con rol sujeto a policies |
| H-04 | SET LOCAL sin transacción de request envolvente | Medir contexto en la consulta siguiente, dentro/fuera de transacción y tras reconectar |
| H-04 | Fallback request.jwt.claims sub convertido a bigint | Identificadores sintéticos numéricos/UUID y errores esperados; no inventar identidad Supabase real |
| H-04 | Funciones SECURITY DEFINER, permisos/owners/remoto no comprobados | Revisar search_path, EXECUTE, ownership y diferencias entre actor/propietario en la base local |
| H-05 | catch incluye $next y vuelve a invocarlo | Acción ficticia con contador y excepción; comprobar una o varias ejecuciones, sin flujo destructivo real |
| H-16 | 48 métodos solo @test y fixtures incompletas | Primero inventario estático; después descubrimiento del runner aislado, sin afirmar que el diseño ya habilita esas pruebas |
| H-21 | Backup sin snapshot y setval/orden FK/rollback no demostrados | Campaña de recuperación y concurrencia descrita debajo |

Un resultado negativo de RLS es evidencia útil del defecto, no motivo para conectar como propietario/superusuario o conceder BYPASSRLS al actor. No se recrea el pooler Supabase en el baseline; posteriormente un pooler **local** separado y autorizado puede ampliar la matriz, sin sustituir la conexión directa de referencia.

### 9.4 Recuperación y límites de H-21

En sga_restore_test o su VM exclusiva, generar fixtures sintéticos con FKs/ciclos, tablas sin id, Unicode, nulos, decimales, booleanos y secuencias. Guardar un estado inicial verificable, crear el backup propio y comparar antes/después de una restauración correcta y de fallos inducidos. Medir también secuencias: no asumir que todo efecto de setval se revierte igual que las filas.

Mientras se exporta, introducir escrituras controladas desde otra conexión y comprobar si el dump representa un estado consistente. Comparar cobertura de datos bajo RLS: un backup hecho por un rol limitado puede omitir filas aunque el archivo sea SQL válido. Definir qué rol y políticas necesita un backup completo local, sin conceder bypass global como solución. Probar retención en un directorio exclusivo con límites, incluida la creación de backup previo.

Solo restaurar artefactos generados en el laboratorio y registrados por hash/procedencia/formato; no confiar en marca textual y BEGIN/COMMIT como validador de SQL arbitrario. Los casos de archivo malformado se hacen en clon sin secretos ni otras bases, con rol sin privilegios de archivos/programas/red. Las utilidades nativas pg_dump/pg_restore, si se ensayan, también pasan preflight e identidad con destino explícito; un dump custom y el ZIP propio del SGA requieren caminos distintos. No usar flags que creen bases, preserven propietarios/ACL ajenos o cambien de servidor en archivos de entrada.

## 10. Matriz de pruebas negativas de aislamiento — pendientes

**Ninguna fila fue ejecutada.** Estas pruebas se implementarán y ejecutarán solo después de aprobar la siguiente fase. N1 = rechazo antes de socket/PDO o proceso dependiente; N2 = sesión local permitida solo para lectura de identidad, sin escrituras; DB = rechazo de autenticación/privilegio por PostgreSQL; SO = frontera VM/ACL/contención. Un fallo esperado no autoriza usar el destino real de Supabase para comprobarlo.

Para N1 se usarán configuraciones ficticias y un conector/transporte espía que cuente intentos, sin resolver DNS ni enviar paquetes a hosts externos. Para N2 se usarán únicamente instancias sintéticas locales controladas. La ausencia de cambios se verificará después con un observador separado autorizado; no consultar una base externa para «demostrar que no cambió».

| Caso | Inyección/control negativo | Rechazo esperado y evidencia futura |
|---|---|---|
| A-01 | Host externo simulado | N1; contador de conexión cero, código de host rechazado |
| A-02 | DB_HOST local pero DB_URL no vacía/contradictoria | N1 antes de interpretar/conectar; nunca imprimir URL |
| A-03 | URL aparentemente igual o query que sobreescribe host/base/rol | N1 por contrato sin URLs |
| A-04 | Puerto distinto, omitido, texto o lista | N1; no fallback a 5432 |
| A-05 | Base sga_dev desde cualquier perfil automatizado | N1; sin credencial DEV ni ruta de red a su clúster |
| A-06 | sga_test con login no enrolado | N1; en ensayo directo local de ACL, DB también deniega |
| A-07 | Nombre parecido: sga_test_old, sga_test_backup o distinto caso | N1 por comparación exacta |
| A-08 | Base vacía/no existente o dato faltante | N1; no crear/enrolar automáticamente |
| A-09 | Nombre permitido en otro clúster del mismo puerto/dirección | N2 por system_identifier/instalación; cero escrituras |
| A-10 | Base permitida sin marca, marca duplicada o UUID/época distintos | N2; ni siembra ni auto-reparación del marcador |
| A-11 | Base recreada/clonada después del enrolamiento | N2 por OID/generación; nuevo enrolamiento solo por supervisor |
| A-12 | current_user owner/superuser/BYPASSRLS en etapa actor | N2; no ejecutar caso RLS ni runtime |
| A-13 | session_user autorizado pero SET ROLE a otro perfil | N1/N2; DB niega membresía; comprobar ambas identidades |
| A-14 | Configuración cacheada en ruta default o APP_CONFIG_CACHE alterna | N1 antes de requerir PHP cacheado |
| A-15 | .env, .env.testing o archivo alternativo con destino ficticio externo | N1 en export/selección/config efectiva; no acceso al .env real |
| A-16 | .env.dusk.local inesperado o `.env.backup` preexistente | N1 antes de Artisan/Dusk; hashes del original intactos |
| A-17 | APP_ENV o --env incompatible con perfil | N1; no selección alternativa de archivo |
| A-18 | Variables heredadas DB_*, PGHOSTADDR, PGSERVICE/FILE, PGPASSFILE, PGOPTIONS | N1 o eliminación antes de launch, según contrato; registrar solo nombres |
| A-19 | PHPRC/PHP_INI_SCAN_DIR/PATH manipulado | N1 por herramienta/INI no enrolados; no cargar librerías alternativas |
| A-20 | Hijo sin manifiesto, con run-id diferente o env parcial contradictoria | N1 en el hijo; padre falla y termina árbol |
| A-21 | Uso de binario PHP del PATH / falta pdo_pgsql | N1 sin arrancar aplicación ni cambiar de motor |
| A-22 | Conexión read/write/direct, connect_via_database/port no aprobada | N1; resolver final guardado, también para db:wipe |
| A-23 | Configuración dinámica o reconexión hacia destino distinto | N1; cada nuevo PDO requiere aprobación |
| A-24 | Fresh/Truncation antes de la guarda de instancia | Instrumentar antes del efecto; exigir N1/N2 previos a cualquier llamada destructiva, cubriendo H-01 |
| A-25 | migrate:fresh/db:wipe/db:seed directo fuera de etapa permitida, incluso con --force | N1 por operación/perfil; sin consulta de repositorio previa no autorizada |
| A-26 | --database, --schema-path, path de migración o XML elegido por caller | N1 por argumento no permitido |
| A-27 | PDO directo de un script independiente | Launcher deniega entrypoint; ensayo instrumental sin conexión. SO impide salida si se omite la guarda; HBA/DB limitan destinos locales |
| A-28 | Operador restore apunta a test/e2e/dev | N1 y ausencia de privilegios/cuenta sobre otros entornos |
| A-29 | Restauración por servicio invocado sin controller/confirmación | N1/N2/permiso de operación; la guarda no depende del modal ni de --confirmar |
| A-30 | Backup no enrolado, formato cruzado, modificado o SQL malformado | Rechazo previo o ejecución de fallo solo en clon restore, sin datos ajenos; evidenciar rollback y secuencias |
| A-31 | search_path incluye lab_guard u otro esquema | N1/N2; no enumerar/truncar marcador |
| A-32 | Fresh, truncate o restore intentan borrar/alterar lab_guard | DB deniega; comparar UUID/filas/owner de marca antes y después |
| A-33 | Rol test/e2e/restore intenta CONNECT a otra base del clúster | Ensayo de ACL únicamente con bases sintéticas: DB deniega incluso si PUBLIC otorgaba acceso en plantilla original |
| A-34 | Rol de app intenta SET ROLE a owner, CREATE DATABASE, ALTER ROLE, TRUNCATE o leer archivos | DB deniega; comprobar membresías y grants heredados |
| A-35 | Servidor HTTP responde 200/302/419/500 pero no acredita perfil/instancia | Identidad de servidor requerida antes del navegador; centinela de login no sustituye N2 |
| A-36 | APP_URL o DUSK_DRIVER_URL externo / servidor local de otra corrida | N1 antes de HTTP/WebDriver; run-id/identidad exactos y sin redirecciones externas |
| A-37 | Puerto ocupado por otro proceso | Supervisor aborta, no reutiliza listener ni mata proceso ajeno |
| A-38 | Módulo de conexión/consulta de identidad falla o devuelve null | N1/N2 fail-closed; sin fallback o continuación por catch |
| A-39 | Se permite NIC/NAT/host-only/share del host accidentalmente | Supervisor de VM no habilita la campaña; evidencia de configuración y condición de rechazo, sin sondear Internet real |
| A-40 | Sesiones, cache, logs, backup o temp salen del directorio de corrida | N1/ACL; sin apertura/escritura del recurso externo |
| A-41 | Hipervisor/guest muestra herramientas o recursos no enrolados | Preflight falla; no adaptar silenciosamente PATH, puerto ni versión |
| A-42 | Se intenta reutilizar token de etapa migrator para runtime u otra corrida | N1/N2 por etapa y época; secreto no presente en proceso runtime |
| A-43 | SQLite con archivo en vez de :memory: o conexión auxiliar pgsql | N1 por perfil; no probar creando/abriendo el archivo |
| A-44 | Dos campañas destructivas coinciden o disco/memoria exceden presupuesto | Supervisor aborta/serializa antes de iniciar nuevos efectos; conserva evidencia y no limpia datos ajenos |

Los A-* son casos de aceptación del diseño, **no reemplazan los identificadores H-* de hallazgos**. Cada caso debe producir: versión de supervisor/guardas, revisión, perfil/etapa/run-id, condición inyectada sin secretos, punto de rechazo, contadores de conexiones/operaciones, salida sanitizada y observación del estado local autorizado. No usar únicamente exit code o HTTP status como prueba de aislamiento.

## 11. Trazabilidad a SGA-00 y archivos de intervención futura

| Hallazgo conservado | Qué diseña SGA-01A | Qué falta para cerrarlo |
|---|---|---|
| H-01 | Intercepciones antes de autoload/providers/traits/subprocesos y por operación | Implementación propia y evidencia de orden A-20/A-24/A-25 en laboratorio |
| H-02 | Export sin .env reales, manifiesto, runner Browser sin intercambio, cache controlado | Demostrar precedencia con alternativas/env/cache y preservación del original |
| H-03 | Identidad PostgreSQL y servidor E2E por instancia/run-id, sin login como autoridad | Pruebas de centinela/identidad y respuestas inesperadas |
| H-22 | Scripts independientes fuera de entrypoints permitidos; red/ACL como barrera adicional | Revisión privada e instrumentación; no se ejecutaron los originales |
| H-04 | Perfil RLS no propietario y plan de instalación/versionado | Resolver contratos en fase autorizada y comprobar policies/contexto |
| H-05 | Caso mínimo de pipeline con excepción y contador | Reproducción aislada y corrección posterior autorizada |
| H-16 | Plan de descubrimiento y preparación de fixtures | Adaptaciones de pruebas y medición de descubrimiento real, no realizadas |
| H-21 | Clon restore, fixtures y observación de secuencias/concurrencia/RLS | Ensayos reales de recuperación, rollback y consistencia |
| H-06–H-15, H-17–H-20, H-23–H-24 | Entorno capaz de validarlos posteriormente | Permanecen abiertos con el estado de SGA-00; fuera del alcance de corrección actual |

Cambios futuros necesarios, **no implementados**:

- Nuevos launcher/supervisor, manifiestos y bootstrap/guardas bajo código propio, por ejemplo `tests/Support/Lab/` y `scripts/lab/`. Especificar interfaz compartida para servidor, CLI y runner, sin duplicar la lógica de verificación.
- Ajustes en `tests/TestCase.php`, `tests/DuskTestCase.php`, `tests/Browser/E2eTestCase.php` y XML de cada suite; separar preparación/actor y quitar rutas de equipo/versiones elegidas por enumeración.
- Entry points de laboratorio antes de bootstrap/app y registro temprano del conector vigilado. Si se decide aplicarlo a Artisan/web originales, requerirá autorizar cambios de bootstrap/configuración; este documento no concede esa autorización.
- Guardas de operaciones de backup/restore y de herramientas independientes; el servicio debe protegerse incluso llamado fuera del controlador/comando.
- Infraestructura de aprovisionamiento de bases/roles/marca y de instalación versionada del SQL RLS, separada de las migraciones funcionales existentes. No parchear vendor ni añadir allí hooks.
- Recursos frontend locales y par Chrome/ChromeDriver compatible, en una etapa autorizada separada, sin instalar nada durante pruebas.

## 12. Secuencia de implementación propuesta y puertas de aceptación

1. **Aprobar el diseño y completar requisitos truncados**, si existen. Elegir VM como garantía fuerte o solicitar un diseño nativo con pruebas de controles de red equivalentes; no dar por aceptado ese modo por comodidad.
2. **Preparar artefactos e imagen sin ejecutar el proyecto:** toolchain fija, fuentes revisadas sin secretos, almacenamiento/usuario de VM, presupuesto y frontera sin NIC. Verificar que el paquete no contiene .env reales, backups, perfiles de navegador, pgpass/service o credenciales incrustadas ejecutables.
3. **Implementar y revisar guardas sin base activa:** validación pura de manifiestos/argumentos/config, transporte espía y casos N1. La primera prueba no debe ser migrate:fresh.
4. **Autorizar aprovisionamiento local:** inicializar un clúster nuevo en directorio exclusivo, roles/HBA/ACL y lab_guard. Enrolar identidad de forma administrativa sin secretos en informes; todavía sin pruebas de aplicación.
5. **Ejecutar identidad/ACL y casos N2/DB:** únicamente lecturas o intentos locales sintéticos diseñados. Demostrar rechazo cruzado y supervivencia de marca antes de permitir destrucción de tablas.
6. **Autorizar reconstrucción/fixtures:** migraciones PHP con guardas, inventario de esquema y limpieza comprobada; corregir únicamente incompatibilidades que se autoricen, sin ocultar hallazgos de negocio.
7. **Habilitar suites por orden:** SQLite rápida, funcional PostgreSQL, integridad/concurrencia, RLS SQL/combinada, E2E y restauración en clon exclusivo. No usar el número histórico de pruebas verdes como puerta de seguridad.
8. **Conservar evidencia y apagar por supervisor:** cerrar procesos de la campaña, retirar credenciales efímeras, exportar artefactos sanitizados y restablecer VM limpia. No terminar procesos ajenos ni borrar clústeres preexistentes.

Aceptación mínima antes de ejecutar código destructivo: frontera sin red demostrada por configuración y observación local apropiada; todos los caminos N1 comprobados sin intentos externos; identidad/ACL aprobadas; runtime sin privilegios globales ni acceso a DEV; marca no modificable por migración/fixture/restore; conexiones/hijos/direct variantes vigilados; rollback/aborto sin continuación; herramientas/INI/storage fijados; secreto administrativo ausente. Si una condición falla, la campaña permanece deshabilitada.

## 13. Pendientes, fuentes y limitaciones

### 13.1 Pendientes explícitos

- No se verificaron conexión efectiva, versión/esquema/roles/policies de Supabase ni cualquier base local. Su versión sigue desconocida.
- No se comprobó el estado de clústeres fuera de las ubicaciones/listeners consultados, rangos de puertos excluidos o configuraciones particulares de Laragon. Los binarios 17.12 no prueban clúster inicializado.
- No se comprobaron reglas de firewall, drivers de filtrado, servicios de virtualización, VMs existentes, disponibilidad de imagen/licencia o virtualización efectiva. La presencia de VirtualBox no demuestra que pueda arrancar una VM.
- No se midieron rendimiento, duración de E2E, compatibilidad Chrome/ChromeDriver, protocolo libpq/servidor, capacidad de restauración ni cobertura real. No se ejecutó descubrimiento de PHPUnit.
- No se verificó el estado de soporte/parches más reciente por Internet; la recomendación de versión se fundamenta en binarios, contrato del proyecto y documentación local.
- La continuación truncada de G y cualquier entregable posterior de ese mensaje quedan pendientes de recepción; la matriz incluye más escenarios que los recibidos explícitamente.

### 13.2 Fuentes primarias utilizadas sin conexión

- `Contexto.md`, especialmente §§15.6 y 16; `docs/auditoria/SGA_00_RECONOCIMIENTO.md` completo.
- Manifiestos y locks Composer/npm, `vendor/composer/platform_check.php`, XML y fuentes del proyecto citadas; lectura de código instalado Laravel, Dusk, Symfony Process y PHPUnit.
- Metadatos y consultas CLI de versiones/INI/extensiones; registro Windows de versión y consultas CIM de inventario autorizadas; tabla local de listeners y metadatos de archivos Chrome/VirtualBox.
- Manual distribuido con PostgreSQL en `E:/laragon/bin/postgresql/postgresql-17.12-1-windows-x64/doc/src/sgml/html/`: `ddl-priv.html` (PUBLIC/CONNECT), `auth-pg-hba-conf.html` (primera regla/SCRAM), `auth-password.html`, `libpq-envars.html` (variables y archivos), `functions-info.html` (sesión/red/pg_control_system), `ddl-rowsecurity.html` (owner/bypass/TRUNCATE), `sql-createdatabase.html` (template0) y `sql-truncate.html`.

Estas fuentes se usaron para diseñar, no para afirmar que controles propuestos ya operen. Las skills Supabase/Postgres orientaron la revisión de privilegios y RLS; las restricciones de esta intervención impidieron sus pasos de consulta/ejecución sobre servicios. No se contactó un servicio remoto para completarlas.

## 14. Cumplimiento y cierre de SGA-01A

**Única escritura autorizada realizada:** creación de `docs/auditoria/SGA_01A_DISENO_LABORATORIO.md`. No se modificó SGA-00 ni se renumeraron H-01–H-24. La comparación SHA-256, registrada en memoria sin crear otro artefacto, confirmó que los 436 archivos previos de fuentes/configuración/documentación y entornos permanecen sin alteraciones; solo se agregó este informe. Git conserva los cambios previos del usuario. La revisión de formato encontró 14 secciones principales, 44 casos negativos y ningún espacio final; no es una ejecución de pruebas del proyecto.

No se conectó a ninguna base ni a Supabase; no se instaló PostgreSQL ni ningún componente; no se inició Laravel, Artisan, PHPUnit, Dusk, servidores, servicios, workers o schedulers. No se ejecutaron Composer scripts, migraciones, seeders, restauraciones o scripts de diagnóstico. No se cambió .env, configuración, dependencias, pruebas, migraciones, firewall, registro, servicios, PATH o política de PowerShell. No hubo commits ni cambios de rama. Las consultas de versión de postgres/pg_ctl/initdb/ChromeDriver no iniciaron sus servicios. Composer se invocó solo para versión con plugins/scripts deshabilitados.

**Excepción de salida:** aunque se filtraron las constantes de acceso antes de imprimir una lectura de E2eTestCase, el filtro dejó pasar una contraseña sintética presente en un comentario del fixture. No se reproduce el valor aquí ni se usó para conectar. No se imprimieron credenciales de bases reales, DSN completos, tokens ni contenido de respaldos. Por esa excepción no se declara cumplimiento íntegro de la restricción de presentación de contraseñas; las restricciones operativas se respetaron.

Este informe no autoriza ni inicia la implementación del laboratorio. La siguiente intervención requiere autorización expresa; el diseño no cierra los hallazgos de SGA-00 ni acredita resultados de pruebas.
