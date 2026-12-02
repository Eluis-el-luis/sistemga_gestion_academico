# SGA-01B — Aprovisionamiento inicial de PostgreSQL local

Fecha: 2026-12-01. Revisión del repositorio: `74243c31e7c91f7d87f35a5369941b49fe732b4e`, rama `version_final`, con cambios previos del usuario preservados.

**Estado actual, SGA-01B-R: APROVISIONADO, VERIFICADO Y DETENIDO.** El resultado vigente está en el apartado 15. Los apartados 1–14 conservan el registro histórico de la intervención inicial, bloqueada antes de crear el directorio externo; sus estados pendientes describen aquel momento, no el resultado de la reanudación.

Referencias completas: `Contexto.md`, `docs/auditoria/SGA_00_RECONOCIMIENTO.md` y `docs/auditoria/SGA_01A_DISENO_LABORATORIO.md`. Se utilizaron las lecturas completas de las intervenciones precedentes y se revalidaron sus huellas de contenido; Contexto y SGA-00 coinciden con las huellas conservadas de esas lecturas. SGA-01A es el documento íntegro elaborado y revisado en el turno anterior. No se reinterpretaron sus resultados como pruebas de aprovisionamiento actual.

Se conservan **H-01–H-24** y **A-01–A-44**. No se cierra ni renumera ninguno. El alcance aprobado ahora prioriza Windows nativo y un solo `sga_test`; la VM sigue siendo alternativa obligatoria si SGA-01C/SGA-01D no demuestran aislamiento suficiente.

## 1. Resumen ejecutivo

Se completó la verificación local previa de herramientas, puerto, espacio, ausencia del directorio propuesto y estado observable de procesos/servicios. Los binarios `postgres`, `initdb`, `pg_ctl` y `psql` existen en Laragon e informan **17.12**. No se detectaron listeners TCP en 55432, procesos postgres/pg_ctl o servicios cuyo nombre/display name identifique PostgreSQL en las consultas locales realizadas. E: tenía aproximadamente **53.77 GiB disponibles**.

El aprovisionamiento se detuvo por una limitación concreta del entorno de ejecución: `E:/sga-lab/` está fuera de las raíces escribibles del sandbox. La raíz de proyecto autorizada para escritura es `E:/laragon/www/sitema_gestion_academico`; las otras excepciones son directorios temporales. Crear el directorio externo exige autorización adicional del entorno. El apartado 3 del encargo ordena detener y documentar ese paso cuando se requiera autorización adicional o privilegios elevados.

**No se solicitó una ampliación de permisos ni se intentó eludirla** mediante otra herramienta, un directorio temporal o un clúster dentro del repositorio. No se ha demostrado que PostgreSQL necesite privilegios administrativos de Windows: el bloqueo identificado es el límite de escritura del sandbox, no una necesidad intrínseca de UAC ni un error de initdb.

No se ejecutó inicialización, arranque, SQL de aprovisionamiento o conexión a PostgreSQL. Por tanto no existen resultados de autenticación, roles, ACL, marca, OID o versión del servidor que puedan acreditarse en esta fase. Tampoco hubo un servidor nuevo que detener.

La inspección estática pendiente de SGA-01A sí se completó: el respaldo de la raíz es un dump SQL con estructura/datos e indicios de hashes, no está rastreado ni ignorado; el script de verificación remota sí está rastreado y contiene parámetros literales de acceso. Sus valores no se imprimieron, no se utilizaron ni se validaron contra un servidor.

## 2. Inventario previo

| Comprobación | Resultado observado | Alcance de la evidencia |
|---|---|---|
| Directorio seleccionado | `E:/sga-lab/` no existe | Consulta de existencia; no se creó ni se escribió un archivo de prueba |
| Herramientas | postgres.exe, initdb.exe, pg_ctl.exe y psql.exe presentes | Ruta absoluta y consulta `--version` de cada uno |
| Versiones CLI | Los cuatro informan PostgreSQL 17.12 | No equivale a consultar un servidor real |
| Puerto 55432 | Cero listeners en la tabla TCP local consultada | Sin sondeo, conexión ni reserva del puerto; debe comprobarse de nuevo antes de un arranque futuro |
| Procesos | Cero procesos con nombre postgres o pg_ctl | Enumeración local; no se inspeccionaron líneas de comando con posibles secretos |
| Servicios | Cero coincidencias postgres/pgsql en nombres y nombres descriptivos | Enumeración mediante Get-Service; no se inició/detuvo ni registró ninguno |
| Disco E: | 596.17 GiB totales, 53.77 GiB disponibles | DriveInfo local, valores puntuales |
| PHP Laragon | 8.3.30 ZTS, VS16 x64 | `-n --version`, sin cargar aplicación |
| PHP ejecutable | `E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe` | No se usó el PHP del PATH |
| php.ini cargado | `E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.ini` | `--ini`; sin INI adicionales informados |

La ausencia de listeners no demuestra que el puerto esté reservado o disponible indefinidamente; falta comprobar, en la reanudación, posibles rangos excluidos y la ocupación inmediatamente anterior al arranque. No se utilizó `psql` para comprobar ausencia de un servidor. No se conectó a instancias existentes para probar denegaciones.

La distribución está en `E:/laragon/bin/postgresql/postgresql-17.12-1-windows-x64/`. Las rutas de sus directorios superiores inspeccionados son directorios ordinarios, sin LinkType/reparse de enlace informado. No se consultó el contenido de datos de otros proyectos.

### Procedencia razonable, sin certificación de seguridad

Se identificó una distribución local coherente con la carpeta Laragon, ejecutables PE **AMD64**, versiones CLI coincidentes y archivo de licencia que menciona PostgreSQL. Los cuatro ejecutables contienen una tabla de certificado embebido. **No se validó la firma Authenticode, su cadena, la procedencia del instalador ni una huella oficial del proveedor.** La presencia de un certificado no significa firma válida.

Las huellas SHA-256 observadas permiten detectar cambios posteriores, pero no demostrar autenticidad ni ausencia de vulnerabilidades:

| Ejecutable bajo el directorio bin | SHA-256 observado |
|---|---|
| postgres.exe | `70334B2428DAC81D111B4E3A6CFED01568B216E4EF3C5CC879D423A0FE69C0DF` |
| initdb.exe | `515EEBA9D255C60B4A0EB2954D9B79F39F097694846E5DF5A9BF308C578F1D8F` |
| pg_ctl.exe | `833AB137ED6DF021E49DFBEF062783BE5C1E898119F43E01440373A88A6AB998` |
| psql.exe | `DEFE034E42D095AFEAD17D91619E202A851B2E66F2C2FCA1EB29123059868197` |

No se consultó Internet para certificar que 17.12 sea la última revisión ni se inventó una versión remota de Supabase. Antes de usar estos binarios en el aprovisionamiento deberá resolverse la aceptación de procedencia: firma verificable o cotejo contra una distribución de fuente confiable, sin interpretar estas huellas autoobtenidas como verificación del proveedor.

## 3. Directorios creados

**Ningún directorio del laboratorio fue creado.** El directorio de auditoría del repositorio ya existía; la escritura realizada es únicamente el informe.

Distribución propuesta, todavía inexistente:

| Ruta prevista | Finalidad | Estado |
|---|---|---|
| `E:/sga-lab/data/` | PGDATA nuevo, exclusivo, con catálogos PostgreSQL | No creado |
| `E:/sga-lab/logs/` | Logs del servidor nuevo | No creado |
| `E:/sga-lab/control/` | Configuración, manifiesto de identidad y archivos operativos sin contraseñas | No creado |
| `E:/sga-lab/secrets/` | Material de autenticación local con ACL restringida | No creado; no se generaron contraseñas |
| `E:/sga-lab/evidence/` | Resultados sanitizados de comprobaciones locales | No creado; la evidencia de inventario se recoge en este informe |

No se deben sustituir estas rutas por PGDATA de Laragon, de otro proyecto o por un directorio preexistente con contenido. La reanudación debe comprobar otra vez la ausencia del destino completo y crear los directorios de forma exclusiva; si aparecen entre comprobación y creación, abortar sin sobrescribir.

La autorización necesaria consiste en habilitar la escritura en la raíz externa seleccionada dentro del entorno de ejecución. No se necesita autorizar una modificación global de firewall, PATH, registro o servicios para resolver este bloqueo de escritura. Si ese acceso no puede concederse, se requiere una nueva decisión explícita de ubicación; no se ha tomado automáticamente.

## 4. Herramientas utilizadas

| Herramienta | Uso real |
|---|---|
| PowerShell | Consultas de archivos, SHA-256, Get-Process, Get-Service y lectura de metadatos |
| .NET IPGlobalProperties | Lectura de la tabla local de listeners TCP, sin conexiones |
| .NET DriveInfo | Espacio disponible del disco |
| Binarios PostgreSQL por ruta absoluta | Exclusivamente `--version` para postgres, initdb, pg_ctl y psql |
| PHP 8.3.30 por ruta absoluta | Exclusivamente versión e INI cargado |
| `C:/Program Files/nodejs/node.exe` | Scripts propios de lectura de metadatos, clasificación y huellas; sin autoload del proyecto ni ejecución de SQL |
| `E:/Git/cmd/git.exe` y Git de la sesión | Estado, archivos rastreados y reglas de ignorado; operaciones de solo lectura |
| apply_patch | Creación del informe dentro de la raíz escribible |

No se ejecutaron herramientas de diagnóstico del proyecto ni se cargó vendor/autoload. Las consultas de versión de postgres/pg_ctl/initdb no inicializan ni arrancan un servidor. No se solicitó elevación para esta intervención.

## 5. Configuración PostgreSQL aplicada

**No se aplicó ninguna configuración.** No existen PGDATA, postgresql.conf, pg_hba.conf ni pg_ident.conf creados por SGA-01B. No se ejecutó initdb para inicializar un clúster.

Parámetros propuestos para la reanudación, sin atribuirles estado efectivo:

| Aspecto | Valor o regla propuestos |
|---|---|
| Directorio | PGDATA exclusivamente `E:/sga-lab/data/` |
| Inicialización | UTF-8 explícito, locale C explícito, checksums de datos; no heredar locale/PGDATA de otra instalación |
| Escucha | `listen_addresses = '127.0.0.1'` |
| Puerto | `55432` |
| Contraseñas | `password_encryption = 'scram-sha-256'`; secretos nuevos, no derivados de fixtures o Supabase |
| HBA | Autenticación SCRAM, reglas por pareja exacta base/rol y 127.0.0.1/32; rechazo general posterior para IPv4 e IPv6 |
| Reglas prohibidas | trust, reglas permisivas amplias, fallback a otro host/puerto o autenticación heredada no revisada |
| Recursos iniciales | shared_buffers 128 MB, work_mem 4 MB, maintenance_work_mem 64 MB, max_connections 20; ajustar solo con evidencia posterior |
| Durabilidad | Mantener fsync/full_page_writes/synchronous_commit activados; no acelerar pruebas desactivándolos |
| Tiempo/contexto | TimeZone UTC y datestyle ISO/YMD explícitos; no modifica el timezone de la aplicación, que no se inicia |
| Logs | Solo directorio del laboratorio; evitar registro de statements/parámetros durante creación/rotación de secretos; filtrar errores antes de mostrarlos |
| Arranque | Manual mediante pg_ctl; no registrar un servicio de inicio automático |

La primera HBA debe ser ya restrictiva antes del primer arranque. La etapa administrativa puede admitir únicamente el login administrativo hacia postgres y sga_test; los logins de migración/actor solo hacia sga_test. Las reglas exactas se crearán cuando existan esos roles, sin usar trust como puente temporal.

Escuchar en loopback protege el alcance de entrada del nuevo PostgreSQL. **No impide salidas desde PHP ni garantiza aislamiento integral del laboratorio.** La barrera de salida, descendientes de procesos y protección frente a configuración externa siguen pendientes de SGA-01C/SGA-01D; la VM no se descarta.

## 6. Roles y privilegios efectivos

**No se creó ningún rol ni se verificaron privilegios efectivos en un servidor.** Los nombres siguientes son identificadores propuestos para separar responsabilidades, no usuarios existentes ni credenciales.

| Rol propuesto | Responsabilidad y restricciones previstas | Estado real |
|---|---|---|
| sga_lab_admin | Administración exclusiva del clúster nuevo. Secreto fuera de código/procesos de aplicación; uso administrativo limitado al aprovisionamiento/verificación | No creado |
| sga_test_db_owner | NOLOGIN; propietario de sga_test y de metadatos protegidos; sin membresía para actor/migrador | No creado |
| sga_test_schema_owner | NOLOGIN; propietario del esquema public y objetos futuros de aplicación, no de lab_guard ni de la base | No creado |
| sga_test_migrator | LOGIN; CONNECT solo a sga_test; SET ROLE únicamente a schema_owner, sin ADMIN OPTION ni capacidad de asumir db_owner/admin | No creado |
| sga_test_fixture | LOGIN; preparación de datos/limpieza cuando se autorice, sin DDL/ownership ni escritura en lab_guard. No se prepara ni se limpia negocio en SGA-01B | No creado |
| sga_test_app | LOGIN; actor de aplicación/pruebas. CONNECT sga_test, USAGE public y permisos necesarios sobre objetos futuros; no DDL/TRUNCATE/ownership ni rol administrativo | No creado |

Los roles no administrativos deben tener NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOREPLICATION y NOBYPASSRLS. El actor no debe pertenecer directa ni indirectamente a propietarios, migrador o roles de acceso a archivos/ejecución de programas del servidor. La existencia de pg_read_server_files/pg_write_server_files/pg_execute_server_program como roles integrados no autoriza membresía en ellos.

En el clúster nuevo se prevé revocar CONNECT y TEMPORARY de PUBLIC donde corresponda, incluidas las bases administrativas; conceder CONNECT solo a las parejas necesarias y limitar HBA igualmente. No bastaría omitir un GRANT al actor, porque PUBLIC concede acceso por defecto. No se realizó esa revocación sobre ningún clúster existente.

Revocar CREATE de PUBLIC en public; separar la propiedad de public de la de lab_guard. Los default privileges de tablas/secuencias deben establecerse para el rol efectivo que creará objetos, sin crear todavía tablas académicas. El actor no recibe UPDATE de secuencias para restaurar ni capacidades de recuperación: ese módulo no forma parte de esta fase.

La separación de secretos por proceso no equivale a aislamiento NTFS si una futura aplicación se ejecuta con la misma cuenta de Windows capaz de leer los secretos administrativos. Debe verificarse una identidad de ejecución/ACL apropiada antes de SGA-01C; no se declara satisfecha esa protección por la mera separación de carpetas.

No se crearon sga_dev, sga_e2e, sga_rls_test ni sga_restore_test. Tampoco sga_test: su creación está bloqueada por el paso de directorio no autorizado.

## 7. Identidad del clúster y base

| Dato solicitado | Estado comprobable actual |
|---|---|
| system_identifier del clúster | No generado/consultado; no hay clúster nuevo |
| Base exacta | sga_test es el destino propuesto; no creada |
| OID de base | No obtenido |
| Identificador de instalación | No generado |
| Identificador de base | No generado |
| Puerto del servidor | 55432 propuesto; ningún servidor nuevo lo ocupó |
| Roles autorizados efectivos | No creados ni autenticados |
| Propietarios y ACL efectivos | No existen metadatos nuevos que consultar |

No se rellenaron estos campos con UUID de ejemplo ni se confundieron huellas de binarios con identidad de clúster.

La marca prevista es una tabla `lab_guard.identity`, fuera de public, propiedad de un rol NOLOGIN no asumible por migrador/actor, sin dependencias de objetos académicos. Tendrá identidad de instalación/base, perfil sga_test, OID y generación enrolados, contrastables con un manifiesto sanitizado fuera de DB. Los actores podrán leer únicamente lo necesario y no modificar, truncar, alterar o eliminar la marca.

Si se necesita un helper de lectura de system_identifier, deberá ser de mínimo privilegio, sin parámetros/SQL dinámico, con nombres calificados y search_path seguro. No conceder pg_monitor ni permisos globales al actor como atajo. Esta fase no instaló ninguna función y no modificó el SQL RLS del proyecto.

## 8. Resultados reales de verificaciones

| Verificación | Resultado | Motivo/límite |
|---|---|---|
| Existencia/versiones CLI | Completada: cuatro herramientas 17.12 | Ejecución exclusivamente de --version |
| Puerto/procesos/servicios iniciales | Completada en su alcance: cero coincidencias | Lectura local sin conexiones; no reserva futura |
| Espacio y ruta nueva | Completada: 53.77 GiB libres; ruta ausente | No se escribió fuera del repositorio |
| Inicialización UTF-8/SCRAM | No ejecutada | Paso previo bloqueado por permisos del sandbox |
| PID, ejecutable y PGDATA del servidor nuevo | No verificable | No se inició proceso nuevo |
| Versión real del servidor | No obtenida | No se abrió sesión PostgreSQL |
| listen_addresses/puerto/HBA efectivos | No verificados | No hay servidor/configuración aplicada |
| Creación de sga_test y roles | No ejecutada | Sin directorio/clúster |
| Identidad de base y clúster | No obtenida | No se generó marca ni se consultó un servidor |
| Autenticación de cada login | No ejecutada | No existen credenciales nuevas |
| Privilegios y membresías | No consultados | Ninguna sesión administrativa o de actor |
| CONNECT del actor a sga_test | No ejecutado | No hay base ni actor |
| Denegación a postgres/template1 | No ejecutada | No se contactó otro servidor ni un clúster existente para simularla |
| Protección de lab_guard | No probada | El esquema no fue creado |
| Ausencia de tablas académicas | No consultada | No se crearon objetos, pero no se presenta una consulta inexistente como resultado del servidor |
| Detención final | No necesaria | No se inició clúster alguno durante la intervención |

Los casos A-01–A-44 siguen siendo un plan de aceptación, no pruebas ejecutadas. No se demuestra H-01/H-02/H-03/H-22 con este inventario ni se modifica su estado.

Para una reanudación, la primera conexión será exclusivamente al servidor nuevo después de verificar dirección literal, puerto, ejecutable/PID propio y directorio canónico nuevo. Las denegaciones cruzadas se comprobarán solo contra bases administrativas del mismo clúster recién creado. La comprobación de lab_guard puede basarse en ACL y solicitudes denegadas en transacciones de verificación; no requiere crear ni destruir tablas académicas.

## 9. Estado de protección de archivos y secretos

### 9.1 Reglas de Git observadas

| Archivo/ruta | Presente | Rastreado por Git | Ignorado por reglas actuales |
|---|---|---|---|
| backup_academico.sql | Sí | No | **No** |
| .env | Sí | No | Sí |
| .env.testing | No | No | **No** |
| .env.dusk | Sí | No | Sí |
| .env.dusk.local | Sí | No | Sí |
| scripts/verificar-supabase.php | Sí | **Sí** | No |

Fuentes: `.gitignore:3-7`, reglas de `storage/app/.gitignore` y `storage/app/private/.gitignore`, `git ls-files` y `git check-ignore --no-index`. Una ruta ficticia de secretos bajo storage/app/private coincide con su regla de ignorado; esa comprobación no creó un archivo ni autorizó colocar allí el clúster.

Las reglas actuales protegen los nombres concretos de los .env existentes, pero no un futuro `.env.testing` ni dumps SQL arbitrarios colocados en la raíz. Un .gitignore no impide lectura local, indexado por herramientas, copia accidental ni `git add -f`, y no retira secretos ya rastreados. No se cambió ninguna regla en esta fase.

### 9.2 Clasificación de backup_academico.sql

Clasificación estática sin reproducir contenido:

- Tamaño: **205,645 bytes**; texto con roundtrip UTF-8 válido en la comprobación.
- Cabecera reconocible de dump PostgreSQL; no es un archivo custom con cabecera PGDMP.
- Contiene DDL y bloques COPY de datos. No se detectaron sentencias INSERT en el patrón inspeccionado; esto no significa que no tenga datos.
- Referencia tablas de dominio/autenticación y contiene patrones compatibles con hashes de contraseña. Debe tratarse como material sensible potencialmente personal y de autenticación, no como un dump vacío de estructura.
- La búsqueda de CREATE/ALTER ROLE/USER o cláusulas PASSWORD literales no dio coincidencias. No se deduce de ello ausencia de todo secreto o dato sensible.

No se importó, validó ejecutándolo ni se imprimieron filas, hashes o valores del dump. No se verificaron origen, actualidad, integridad lógica, autorización de tratamiento o relación con una base real. No está rastreado actualmente, pero es candidato a incorporación accidental porque no está ignorado.

### 9.3 Literales en archivos rastreados

Se inspeccionaron archivos de texto rastreados presentes en el árbol actual mediante patrones, devolviendo únicamente nombre, línea y clasificación. El inventario Git enumera 850 rutas; los archivos eliminados en el árbol, binarios y el historial completo no se trataron como si hubieran sido revisados exhaustivamente. La detección por patrones no acredita ausencia de otros secretos.

| Referencia | Evidencia estática sanitizada | Interpretación |
|---|---|---|
| `scripts/verificar-supabase.php:6,9` | Destino literal de conexión y argumentos literales de acceso en llamada PDO | Credenciales incrustadas en archivo rastreado; vigencia y privilegios remotos desconocidos. No se ejecutó |
| `database/seeders/UsuarioSeeder.php:18,29,40` | Literales entregados a Hash::make | Cuentas sembradas con claves conocidas por la fuente; no se ejecutó seeder ni se comprobó si alguna cuenta está activa |
| `database/factories/UsuarioFactory.php:33` | Literal entregado a hash | Fixture; no debe convertirse en credencial operativa |
| `database/seeders/E2eScenarioSeeder.php:26` | Literal asociado al campo de contraseña | Fixture de entorno de pruebas |
| `tests/Browser/E2eTestCase.php:33` | Constante de contraseña de fixture | Código rastreado de pruebas, no secreto aceptable para el nuevo clúster |
| Tests Auth/Profile/UsuarioModule/RateLimitAuth | Varios literales de entrada de pruebas | Fixtures/casos negativos; no prueba de contraseñas reales expuestas |

Las referencias textuales a service_role en documentación/skills no se clasificaron como claves reales. La coincidencia de `lang/es/auth.php:5` es un mensaje de traducción, no una credencial; se descarta como falso positivo. No se imprimió el contenido de ninguna coincidencia, ni siquiera para fixtures.

### 9.4 Contención y rotación recomendadas, no realizadas

1. Tratar los parámetros literales del script remoto como potencialmente expuestos. El propietario debe determinar de forma privada si fueron válidos y rotar/revocar las credenciales que correspondan mediante una intervención autorizada; no probarlas para resolver la duda. No se contactó Supabase ni se rotó nada.
2. Mantener el script independiente fuera de los puntos de entrada de laboratorio. Retirar posteriormente sus literales de código con autorización y guardas propias; eliminar el texto actual no invalidaría copias o historial.
3. Comprobar institucionalmente si las claves por defecto de UsuarioSeeder se han utilizado en entornos operativos y rotarlas cuando corresponda; no suponer que la etiqueta «seeder» implica uso exclusivo de pruebas.
4. Custodiar el dump fuera del árbol de trabajo y de paquetes de pruebas, con acceso limitado y política de conservación. **No se movió, borró ni cifró el archivo en esta intervención.** Cualquier traslado debe preservar datos y contar con alcance autorizado.
5. Preparar reglas de ignorado específicas para secretos locales, entornos de prueba y backups operativos, evitando excluir globalmente SQL que sí es código versionado del proyecto. No se modificó .gitignore ni el historial.
6. En el clúster futuro, generar secretos únicos por rol y no guardarlos en informes, argumentos visibles, scripts versionados o logs. Un archivo de contraseña, si se utiliza, será externo, con ACL mínima y una ruta explícita; el valor no se transmite como argumento de comando.

No se investigó historial completo ni remotos Git para determinar alcance de exposición. No hubo eliminación de archivos del usuario, reescritura de historial o actualización de credenciales ajenas.

## 10. Instrucciones de arranque y detención manual, sin secretos

**No hay un clúster nuevo listo para arrancar. No ejecutar los ejemplos siguientes en el estado actual.** Son instrucciones condicionadas a completar primero el aprovisionamiento autorizado y enrolamiento de identidad en la raíz externa.

Antes de un arranque futuro: verificar manifiesto de identidad, directorio canónico sin enlaces externos, config/HBA restrictivas, secreto administrativo separado, ausencia de un PID/listener ajeno y puerto disponible. No cambiar silenciosamente a otro puerto ni reutilizar un proceso preexistente.

Una vez cumplidas esas condiciones, el control manual previsto usa rutas absolutas y ningún secreto en argumentos:

```powershell
$sgaPgCtl = 'E:/laragon/bin/postgresql/postgresql-17.12-1-windows-x64/bin/pg_ctl.exe'
& $sgaPgCtl -D 'E:/sga-lab/data' -l 'E:/sga-lab/logs/server.log' -o '-c config_file=E:/sga-lab/control/postgresql.conf' -w start
```

Después del arranque se debe cotejar PID, ejecutable, PGDATA, dirección y puerto antes de abrir la primera conexión de aprovisionamiento. La ruta de configuración debe formar parte del manifiesto local; no basta que exista un archivo con ese nombre.

Para detener únicamente ese clúster, después de comprobar que su PID/directorio siguen siendo los iniciados y enrolados por la sesión:

```powershell
$sgaPgCtl = 'E:/laragon/bin/postgresql/postgresql-17.12-1-windows-x64/bin/pg_ctl.exe'
& $sgaPgCtl -D 'E:/sga-lab/data' -m fast -w stop
```

No usar Stop-Process por nombre global, taskkill de todos los postgres, `register`, `unregister` ni control de servicios preexistentes. Si PID, directorio o identidad no coinciden, detener el procedimiento y documentarlo en lugar de apagar una instancia desconocida. Ninguno de los comandos start/stop de este apartado fue ejecutado.

## 11. Archivos y configuraciones modificados

**Creado:** `docs/auditoria/SGA_01B_APROVISIONAMIENTO_POSTGRESQL.md`, UTF-8.

**Sin cambios:** código funcional, configuraciones del proyecto, .env, dependencias, vendor, migraciones, seeders, factories, pruebas existentes, SGA-00 y SGA-01A, .gitignore, respaldo y scripts de diagnóstico. No se creó configuración PostgreSQL, archivo de secretos, script operativo adicional ni directorio externo.

El árbol conserva las seis eliminaciones documentales previas de la raíz, los seis documentos no rastreados bajo docs/, los informes anteriores, backup_academico.sql y exit. No se convirtieron esas eliminaciones/copias en renombrados ni se corrigieron automáticamente.

La comparación final de huellas SHA-256 de **857 archivos preexistentes** rastreados/presentes y archivos relevantes adicionales, incluidos documentos de referencia y archivos de entorno, no detectó alteraciones ni ausencias. Las huellas de archivos secretos no se publican. Git confirma que el único archivo agregado por esta intervención es este informe; conserva los cambios anteriores. El informe tiene 14 secciones principales, codificación UTF-8 comprobada y ningún espacio final.

## 12. Riesgos pendientes y bloqueo

| Asunto | Estado / siguiente condición |
|---|---|
| Escritura de E:/sga-lab | **Bloqueo actual.** Fuera de la raíz escribible del sandbox; habilitar esa raíz o decidir otra ubicación en una nueva autorización antes de crear datos |
| Privilegios administrativos Windows | No se han solicitado ni demostrado necesarios para PostgreSQL; no confundirlos con autorización del sandbox |
| Procedencia/actualización de binarios | Huellas locales y versiones obtenidas; firma/proveedor/actualización de seguridad pendientes de aceptación |
| Aprovisionamiento real | Directorios, ACL NTFS, initdb, config, roles, sga_test y marca no creados |
| Pruebas de autenticación/ACL/identidad | No ejecutadas; no pueden darse por aprobadas a partir del diseño |
| Protección de secretos frente a procesos futuros | Requiere identidad/ACL de proceso y entorno limpio; no se ha demostrado |
| Salidas de red desde PHP e hijos | No restringidas ni comprobadas por esta intervención; SGA-01C/SGA-01D deben demostrar aislamiento o recurrir a VM |
| H-01/H-02/H-03/H-22 | Permanecen abiertos; no hay guardas implementadas ni evidencia de resolución |
| H-04/H-05/H-16/H-21 | No se validaron funcionalmente; siguen con el estado de SGA-00/SGA-01A |
| A-01–A-44 | No ejecutados, sin renumerar; el inventario no sustituye su matriz de aceptación |
| Dump y literales rastreados | Riesgo de exposición accidental/credenciales históricas; contención y rotación pendientes de intervención autorizada |

No se improvisó una autenticación permisiva para sortear el bloqueo. Tampoco se optó por alojar PGDATA en Git o en temporales, ni se alteró un clúster existente para aprovechar sus permisos.

## 13. Preparación requerida para SGA-01C

**SGA-01B debe completarse primero.** Secuencia pendiente, no ejecutada:

1. Habilitar la raíz externa y volver a verificar puerto, espacio, procesos/servicios, ausencia del destino y procedencia de herramientas.
2. Crear exclusivamente el árbol nuevo con ACL mínimas; generar secretos nuevos en custodia local, fuera de Git y argumentos visibles.
3. Inicializar UTF-8/SCRAM, aplicar configuración restrictiva antes de arrancar y documentar hashes de config sin secretos.
4. Iniciar sin registrar servicio; validar PID/ejecutable/directorio/loopback/puerto y solo entonces conectar al nuevo servidor.
5. Crear únicamente sga_test y los roles separados; aplicar ACL/HBA, metadatos de protección, identidad y permisos de lectura mínimos.
6. Verificar versión efectiva, identidad, autenticación por rol, membresías, denegación de otras bases del mismo clúster, protección de lab_guard y ausencia de tablas académicas. No ejecutar migraciones o seeders del proyecto.
7. Detener únicamente el clúster iniciado, recoger evidencias sanitizadas y actualizar el estado del aprovisionamiento con nueva autorización.

Solo después, SGA-01C podrá abordar guardas previas a conexiones/destrucción, precedencia de configuración y procesos hijos. SGA-01D deberá demostrar las barreras de salida y aislamiento integral, manteniendo la VM como alternativa obligatoria si el modo nativo no alcanza la garantía requerida. No iniciar Laravel o migraciones para «probar la conexión» antes de esas condiciones.

## 14. Cumplimiento de restricciones

Se respetaron las restricciones de esta intervención: **ninguna conexión a bases de datos o Supabase; ninguna contraseña, token, DSN completo o fila sensible impresa; ningún respaldo importado; ningún inicio de Laravel/Artisan/PHPUnit/Dusk/Composer scripts; ninguna migración, seeder o restauración ejecutada**. Los scripts de diagnóstico existentes se inspeccionaron mediante clasificadores estáticos, sin ejecutarlos.

No se cambió PATH, firewall, registro, políticas Windows ni servicios; no se alteraron clústeres o archivos del usuario, no se solicitaron privilegios elevados y no hubo commits. La única escritura del repositorio es el informe solicitado. No se escribieron secretos ni datos PostgreSQL dentro del repositorio.

El paso que exigía autorización adicional se detuvo y documentó, conforme al apartado 3. **No puede declararse cumplido el objetivo de servidor local vacío preparado:** el resultado es inventario y revisión estática completados, aprovisionamiento bloqueado antes de iniciar. La comprobación final volvió a encontrar la raíz externa ausente, cero listeners en 55432 y cero procesos postgres/pg_ctl. No hay un clúster nuevo encendido ni un proceso propio pendiente de detener.

No se continúa automáticamente con SGA-01C y no se declaran resueltos H-01, H-02, H-03 o H-22.

## 15. Reanudación autorizada SGA-01B-R — resultado efectivo

Fecha local: **2026-12-01**, America/Mexico_City. La verificación del servidor se completó el **2026-12-02 a las 00:08:56 UTC** y la detención a las **00:09:41 UTC**, ambas todavía el 1 de diciembre en México. La custodia final de archivos se comprobó a las 00:16:37 UTC.

La prueba empírica de escritura autorizada por el usuario resolvió el bloqueo inicial. No se repitió el reconocimiento técnico completo. Se conservaron el alcance mínimo nativo y todos los identificadores H-01–H-24 y A-01–A-44.

### 15.1. Resumen ejecutivo actualizado

Se preparó un clúster nuevo PostgreSQL **17.12** en **E:/sga-lab/data**, con UTF-8, locale C, checksums y SCRAM. Solo se creó la base de negocio **sga_test**, además de las bases estándar generadas por initdb. Se separaron administración, propiedad de base/metadatos, propiedad de esquema, migración, preparación de pruebas y actor de aplicación.

La configuración efectiva escuchó exclusivamente en **127.0.0.1:55432**. Antes de la primera conexión se cotejaron el archivo PID, directorio, ejecutable, puerto y PID del listener. Todas las conexiones de aprovisionamiento/verificación se dirigieron a ese mismo clúster nuevo por herramientas nativas; no se inició Laravel.

Se acreditaron cuatro autenticaciones locales, seis denegaciones de conexión a bases administrativas, dos denegaciones de actualización de la marca y la ausencia de privilegios excesivos del actor. Había **cero tablas en public** y una fila de identidad en lab_guard. No se ejecutaron migraciones, seeders, importaciones o restauraciones.

El clúster fue **detenido al terminar las comprobaciones**. El cierre se confirmó por ausencia de postmaster.pid, de listener en 55432 y de procesos PostgreSQL; no quedó registrado como servicio. La preparación nativa no demuestra aislamiento de salida de PHP ni resuelve las guardas de pruebas del proyecto.

### 15.2. Inventario previo de la reanudación

| Comprobación | Resultado real |
|---|---|
| E:/sga-lab | Existía y estaba vacío; no se reutilizó un PGDATA anterior |
| Puerto 55432 | Sin listener en la consulta previa al aprovisionamiento; se comprobó de nuevo antes del arranque |
| Procesos iniciales | No había procesos postgres/pg_ctl |
| Espacio E: | Aproximadamente 53.77 GiB disponibles |
| Herramientas | initdb/pg_ctl informaron 17.12; se verificaron las cuatro huellas de binarios del inventario anterior antes de las operaciones |
| Procedencia | Distribución local Laragon, ejecutables AMD64 y huellas coincidentes con el apartado 2; sin certificación nueva de firma/proveedor o estado de actualización |
| PHP | Se conservó la ruta e INI identificados en el apartado 2; no fue necesario usar PHP para aprovisionar ni se ejecutó la aplicación |

Los límites de procedencia del apartado 2 siguen vigentes: una huella obtenida localmente identifica el archivo, pero no equivale a una huella oficial ni a certificar su seguridad. No se cambió PATH ni se instalaron herramientas.

### 15.3. Directorios creados y contenidos

| Directorio | Contenido creado por SGA-01B-R |
|---|---|
| E:/sga-lab/data | Clúster nuevo y catálogos; aproximadamente 64 MiB y 1,277 archivos tras el apagado, sin tablas académicas |
| E:/sga-lab/logs | server.log del único servidor iniciado |
| E:/sga-lab/control | Configuración activa, HBA, herramienta de aprovisionamiento, manifiestos de bootstrap/identidad y registro del arranque |
| E:/sga-lab/control/tmp | Temporales propios del proceso de aprovisionamiento |
| E:/sga-lab/control/client-profile | Perfil de cliente aislado de los archivos de configuración del usuario |
| E:/sga-lab/secrets | Cuatro archivos independientes .dpapi, uno por login; sin credenciales en texto claro persistentes al finalizar |
| E:/sga-lab/evidence | Evidencias JSON sanitizadas de inicialización, inspección de permisos, restricción, verificación, detención y custodia final |

Se crearon exclusivamente subdirectorios nuevos. No se sobrescribieron datos de Laragon ni de otros proyectos. Los archivos temporales de contraseña y pgpass generados para cada operación fueron eliminados por el propio proceso que los creó; no se eliminaron archivos del usuario.

### 15.4. Herramientas y aprobaciones utilizadas

Se usaron por ruta absoluta PostgreSQL 17.12 de Laragon, Node, PowerShell, icacls y netstat. El código de control es **E:/sga-lab/control/provision.mjs**, externo al repositorio y sin contraseñas literales. No carga archivos .env ni el autoload de Laravel.

El controlador crea entornos de proceso por allowlist, fija host/puerto/base y rutas de herramientas, coteja huellas/configuración y utiliza argumentos estructurados. Las contraseñas se generan en memoria; el SQL de creación de roles se entrega por entrada estándar a psql, nunca como argumento visible ni como script versionado. No se conserva salida SQL sin filtrar en informes.

Se solicitaron aprobaciones específicas para operaciones que requerían la cuenta propietaria fuera del sandbox: cifrado DPAPI, inicialización, arranque, aprovisionamiento local, verificaciones, restricción de la función de control, detención y custodia NTFS final. No se solicitó una autorización general de acceso a servidores externos ni una modificación global de Windows.

Estas aprobaciones no habilitan ejecutar Laravel o campañas de pruebas. El controlador es una herramienta limitada de aprovisionamiento, **no** la implementación de las guardas pendientes de SGA-01C.

### 15.5. Configuración PostgreSQL aplicada y comprobada

Configuración activa: **E:/sga-lab/control/postgresql.conf**. HBA activo: **E:/sga-lab/control/pg_hba.conf**. PGDATA: **E:/sga-lab/data**. El arranque fija explícitamente la ruta de configuración externa; no se debe sustituir por un arranque genérico que omita ese parámetro.

| Parámetro | Valor aplicado / evidencia |
|---|---|
| server_version | 17.12, consultado en el servidor |
| server_encoding | UTF8 |
| Locale | C, proveedor libc, argumentos explícitos de initdb con salida satisfactoria |
| data_checksums | on, consultado en el servidor |
| listen_addresses | 127.0.0.1 |
| port | 55432 |
| password_encryption | scram-sha-256; los cuatro logins tienen verificadores SCRAM, sin imprimirlos |
| unix_socket_directories | Vacío en configuración; clientes TCP explícitos |
| SSL | off, decisión explícita para este enlace loopback; no se acredita cifrado TLS |
| shared_buffers | 128 MiB; pg_settings informa 16,384 páginas de 8 KiB |
| work_mem | 4 MiB |
| maintenance_work_mem | 64 MiB |
| max_connections | 20 |
| fsync / full_page_writes / synchronous_commit | on / on / on |
| TimeZone | UTC |
| log_statement | none |
| log_min_error_statement | panic, para evitar registrar statements de creación de secretos ante errores ordinarios |
| Parámetros de logging | Longitudes de parámetros a cero, sin volcado de credenciales |

Reglas efectivas de HBA, con **cero errores** en pg_hba_file_rules:

| Base | Login | Dirección | Método |
|---|---|---|---|
| postgres | sga_lab_admin | 127.0.0.1/32 | scram-sha-256 |
| sga_test | sga_lab_admin, sga_test_migrator, sga_test_fixture, sga_test_app | 127.0.0.1/32 | scram-sha-256 |
| Resto IPv4 | Cualquiera | 0.0.0.0/0 | reject |
| Resto IPv6 | Cualquiera | ::/0 | reject |

Las reglas de rechazo no abren escucha en esas interfaces. No hay trust ni una regla permisiva de red remota. La conexión cifrada de secretos de Windows mediante DPAPI es distinta del transporte PostgreSQL: SCRAM y loopback no equivalen a TLS ni a una barrera de salida para PHP.

Huellas de configuración enroladas:

- postgresql.conf: `6a91c1e0ab38ca402fa5d2032cb796c422c0338b461418d96e08a5d9f2fb503d`.
- pg_hba.conf: `7da466e0308db7a238210411fd2c7f99fba0c08b5d7e4986bb7e05fab0c819a7`.

### 15.6. Roles y privilegios efectivos

| Rol creado | Login | Privilegios/propiedad verificados |
|---|---|---|
| sga_lab_admin | Sí | Superusuario de bootstrap exclusivamente del clúster nuevo; su secreto está separado del actor y no se configuró en Laravel |
| sga_test_db_owner | No | Propietario de sga_test, lab_guard, marca y helper de identidad; sin atributos globales privilegiados |
| sga_test_schema_owner | No | Propietario de public; sin propiedad de lab_guard o de la base; sin atributos globales privilegiados |
| sga_test_migrator | Sí | CONNECT sga_test; única membresía en schema_owner con SET=true, INHERIT=false y ADMIN=false |
| sga_test_fixture | Sí | CONNECT sga_test, USAGE public y lectura de identidad; default privileges de DML para tablas futuras; sin DDL, propiedad o permisos globales |
| sga_test_app | Sí | CONNECT sga_test, USAGE public y lectura de identidad; DML/USAGE-SELECT de secuencias futuras mediante default privileges; sin permisos administrativos |

Migrador, fixture y actor tienen **NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOREPLICATION y NOBYPASSRLS**. El actor no puede asumir schema_owner, db_owner ni admin, no es miembro de pg_monitor, pg_read_server_files, pg_write_server_files o pg_execute_server_program, no puede crear en public, no posee objetos y no tiene TEMPORARY en sga_test.

Se revocaron CONNECT y TEMPORARY de PUBLIC en **postgres, template0, template1 y sga_test**, todas pertenecientes al clúster recién creado. template0 mantiene allowconn=false. La ACL de sga_test concede CONNECT exclusivamente al migrador, fixture y actor, además de los derechos inherentes del propietario; el administrador accede por sus privilegios administrativos y su regla HBA explícita.

ACL relevantes, expresadas sin credenciales:

- public: schema_owner tiene USAGE/CREATE; app y fixture, USAGE. El migrador obtiene facultades del propietario solo mediante SET ROLE autorizado.
- lab_guard: propiedad de db_owner; app, migrador, schema_owner y fixture tienen USAGE y SELECT sobre la marca, sin permisos de escritura.
- Helper de identidad: EXECUTE solo para esos roles expresamente autorizados y su propietario; no para PUBLIC.
- Se revocó EXECUTE de PUBLIC sobre pg_catalog.pg_control_system() **dentro de sga_test**, conservando el permiso mínimo del propietario del helper. El actor no tiene ejecución directa de esa función.

Solo existe **sga_test** como base de negocio. No se crearon sga_dev, sga_e2e, sga_rls_test ni sga_restore_test. No hay tablas sobre las que ejercer todavía DML de aplicación ni se concedió TRUNCATE al actor.

### 15.7. Identidad del laboratorio registrada

| Elemento | Valor real obtenido |
|---|---|
| system_identifier | `7714488269453211964` |
| Base exacta | `sga_test` |
| OID de base | `16394` |
| Identificador de instalación | `09d78055-438d-43ab-bd79-34c9d22668e6` |
| Identificador de base | `3173ca7e-c4e0-4414-89c7-70f44a7b0737` |
| Perfil / generación | sga_test / 1 |
| Dirección / puerto | 127.0.0.1 / 55432 |
| PID de la instancia iniciada y detenida | 3308 |
| Ejecutable comprobado | E:/laragon/bin/postgresql/postgresql-17.12-1-windows-x64/bin/postgres.exe |

Estos identificadores son metadatos de enrolamiento, no contraseñas ni una prueba criptográfica autónoma de confianza. Están recogidos en **control/identity.json**, junto con las huellas de configuración y logins autorizados. La marca vive en **lab_guard.identity**, fuera de public, con clave singleton, una fila y propietario db_owner. No tiene dependencias sobre tablas académicas.

**lab_guard.server_identity()** es un helper SQL sin argumentos ni SQL dinámico, SECURITY DEFINER bajo db_owner, con search_path fijo pg_catalog y referencias calificadas. Devuelve la identidad real del clúster/base y la marca. Su propietario tiene el permiso puntual requerido para consultar el identificador del sistema; no se concedieron privilegios globales de monitorización al actor.

El actor pudo leer esa identidad y coincidió con el manifiesto administrativo. La marca por sí sola no sustituye las comprobaciones de proceso/configuración, y todavía no se ensayó su supervivencia frente a migrate:fresh o DatabaseTruncation.

### 15.8. Resultados reales de verificaciones autorizadas

| Verificación | Resultado observado |
|---|---|
| Inicialización nueva UTF-8/SCRAM/checksums | initdb terminó con código 0 |
| Correspondencia antes de conectar | Archivo PID, PGDATA, ejecutable y listener local coincidieron con PID 3308 |
| Versión efectiva | PostgreSQL 17.12 x86_64 Windows, consultado por SQL |
| Identidad administrativa/actor | Coincide con los valores del apartado 15.7 |
| HBA | Cuatro reglas activas, cero errores |
| Autenticación | Éxito con admin en postgres; migrador, fixture y actor en sga_test; login/base/dirección/puerto comprobados |
| Denegaciones de otras bases | Seis intentos: cada login no administrativo hacia postgres y template1 recibió rechazo HBA |
| ACL de conexión | El actor no tiene CONNECT a postgres/template1 ni TEMPORARY en sga_test |
| Escritura de marca por actor | UPDATE dentro de una transacción de comprobación: denegado por privilegios de tabla |
| Escritura de marca por migrador | Misma operación: denegada; no se cambió la fila |
| Migrador bajo SET ROLE | Puede asumir exclusivamente schema_owner; sigue sin UPDATE en la marca, que pertenece a db_owner |
| Privilegios excesivos del actor | Todos los indicadores prohibidos comprobados resultaron false |
| Función de control directa | EXECUTE directo del actor denegado por ACL; lectura a través del helper protegida y satisfactoria |
| Esquema de negocio | Cero tablas en public; no existe una tabla migrations del proyecto |
| Metadatos | Una fila en lab_guard.identity |
| Detención | pg_ctl -m fast terminó con código 0 sobre la instancia enrolada |
| Estado final | Cero listeners en 55432, postmaster.pid ausente, cero procesos PostgreSQL y cero servicios PostgreSQL registrados |
| Temporales de autenticación | Cero archivos temporales de contraseña/pgpass restantes |

Las operaciones negativas sobre lab_guard fueron solicitudes de actualización denegadas; no fueron destrucción de tablas de negocio. Cada proceso psql terminó su sesión; no se dejaron transacciones abiertas. Las denegaciones de conexión se hicieron solamente al clúster nuevo, nunca a un servidor existente o externo.

Evidencias externas principales:

- **evidence/init.json**: inicialización y sus parámetros.
- **evidence/verification.json**: configuración real, identidad, autenticaciones, roles, memberships, ACL y resultados negativos.
- **evidence/control-function-restriction.json**: restricción puntual de EXECUTE público en sga_test.
- **evidence/privilege-inspection.json**: estado intermedio que motivó esa restricción; no representa los permisos finales.
- **evidence/stopped-1796169351.json**: detención de la instancia iniciada.
- **evidence/final-custody.json**: custodia NTFS y comprobación final de apagado/temporales.

La huella SHA-256 de verification.json es `c19134343dd57f0d675493fd2c1d4ad1f3edc7754bc6d7bb02e52098dc895c35`. No se exponen verificadores SCRAM, contraseñas, archivos DPAPI ni DSN completos.

Estos resultados no constituyen una ejecución completa de A-01–A-44. Por ejemplo, las comprobaciones locales de ACL/marca aportan evidencia parcial pertinente a A-32/A-33/A-34, pero no prueban destrucción/reconstrucción, descendientes de Laravel, cambios de entorno o barreras de salida.

### 15.9. Protección efectiva de archivos y secretos

Los secretos nuevos son aleatorios e independientes de Supabase, fixtures y credenciales históricas. Cada login tiene su propio archivo DPAPI CurrentUser, cifrado para la cuenta propietaria del laboratorio. No se almacenaron valores en Git, argumentos de comando, informes o scripts versionados. Los archivos temporales en texto claro se usaron únicamente en el directorio de secretos con ACL restringida y se eliminaron al terminar cada operación.

Durante el aprovisionamiento se concedió acceso temporal a la cuenta del sandbox y a la propietaria del laboratorio. **Al cerrar se retiró ese acceso temporal y se transfirió la propiedad de los archivos/directorios nuevos a la cuenta propietaria.** Los cinco directorios tienen herencia protegida; sus ACL finales conceden acceso únicamente al propietario del laboratorio y SYSTEM. Los archivos heredan esos permisos. No hay concesión final a la cuenta del sandbox, a Everyone o a Users.

La custodia NTFS se aplicó únicamente al árbol nuevo, después de comprobar rutas canónicas y ausencia de reparse points; no cambió permisos de otros proyectos, la raíz preexistente E:/sga-lab o políticas globales. Los datos PostgreSQL contienen sus catálogos/verificadores normales y también están bajo esa custodia; no se afirma que todo PGDATA esté cifrado con DPAPI.

Las credenciales administrativas quedaron fuera del repositorio y no se suministraron a Laravel. **Una futura aplicación no debe ejecutarse como la misma identidad Windows con acceso administrativo al laboratorio**: si comparte esa cuenta, la mera separación de directorios no la aísla. La elección de identidad de ejecución y barreras de acceso/salida sigue pendiente de SGA-01C/SGA-01D.

La inspección de backups, Git y literales del apartado 9 no se repitió ni se alteró: backup_academico.sql, verificar-supabase.php, .env y demás archivos preexistentes siguen intactos. No se usaron para aprovisionar ni se rotaron credenciales remotas.

### 15.10. Arranque y detención manual efectivos, sin secretos

**Estado de entrega: apagado.** La cuenta propietaria puede usar el controlador externo, que fija configuración, valida huellas y comprueba el PID/listener. El acceso desde la cuenta restringida del sandbox ahora puede requerir aprobación específica por la custodia final; eso no es una regresión del permiso general de escritura de la raíz.

Arranque manual, solo cuando una intervención posterior lo autorice:

```powershell
& 'C:/Program Files/nodejs/node.exe' 'E:/sga-lab/control/provision.mjs' start
```

Detención de esa misma instancia:

```powershell
& 'C:/Program Files/nodejs/node.exe' 'E:/sga-lab/control/provision.mjs' stop
```

Ambas acciones usan la ruta absoluta de pg_ctl 17.12. El arranque rechaza un postmaster.pid existente o un listener previo en 55432; la detención coteja PID, ejecutable, directorio y registro de arranque, y no busca/mata procesos globalmente. No se debe ejecutar otra vez prepare, seal, init o provision sobre el clúster preparado.

El equivalente directo de pg_ctl mostrado en el apartado 10 histórico requiere conservar **-o '-c config_file=E:/sga-lab/control/postgresql.conf'**. Omitir ese argumento utilizaría otra configuración de PGDATA y dejaría de corresponder al manifiesto. Se recomienda el controlador para evitar ese error. No se instaló un servicio, scheduler, worker o tarea de inicio automático.

### 15.11. Archivos y configuraciones modificados en SGA-01B-R

**Dentro del repositorio:** se actualizó únicamente este informe para registrar la reanudación y conservar el bloqueo inicial como historia. No se modificaron Contexto.md, SGA-00 o SGA-01A; tampoco código funcional, .env, dependencias, vendor, migraciones, seeders, factories, pruebas, .gitignore, respaldos o scripts del proyecto.

**Fuera del repositorio:** se creó el árbol de laboratorio del apartado 15.3: PGDATA con sus catálogos, logs, cuatro secretos cifrados, configuración/HBA, controlador de aprovisionamiento, manifiestos y evidencias. El código del controlador no contiene los valores de contraseña generados. Las modificaciones de ACL afectaron únicamente a esos objetos nuevos.

Archivos de control principales: bootstrap.json, identity.json, postgresql.conf, pg_hba.conf, provision.mjs y started-1796169351.json. Los secretos están en cuatro archivos .dpapi separados para admin, migrador, fixture y actor; no hay un archivo de credenciales del proyecto ni cambios de conexión de la aplicación.

Se tomó una línea base de **851 archivos preexistentes** relevantes del repositorio/entorno antes de la reanudación. La comparación final SHA-256 comprobó que la única variación fue este informe: los otros 850 archivos conservan su contenido y no falta ninguno. Los cambios previos del usuario se conservan sin staging ni commits.

### 15.12. Incidentes controlados y riesgos pendientes

1. **DPAPI en la cuenta del sandbox:** falló con CryptographicException. No se persistieron contraseñas en claro como alternativa; se solicitó cifrado específico bajo la cuenta propietaria y funcionó.
2. **ACL mediante Set-Acl:** una actualización solicitó SeSecurityPrivilege y fue rechazada. No se concedió ese privilegio: se aplicó únicamente DACL con icacls a los directorios nuevos. La custodia final retiró permisos temporales del sandbox.
3. **Permiso público de función:** la primera verificación encontró EXECUTE directo de PUBLIC sobre pg_control_system(). Se retiró solamente dentro de sga_test y se repitió la verificación, que pasó. No se cambiaron otros clústeres ni se concedió pg_monitor al actor.
4. **Lectura concurrente del log:** un intento de lectura sin compartir escritura encontró el archivo ocupado. La comprobación se repitió con FileShare.ReadWrite; los valores emitidos tras la lectura fallida no se usaron como evidencia de readiness.

Pendientes: firma/procedencia de distribución y revisión de actualizaciones; identidad de ejecución de futuros procesos; salida de red; guardas previas a bootstrap/traits/subprocesos; configuración efectiva de Laravel y sus alternativas; aislamiento bajo concurrencia y reconexión; supervivencia de la marca frente a reconstrucción; RLS académico, recuperación y E2E.

Las ACL SQL no protegen de un administrador del sistema operativo o del superusuario administrativo del clúster. DPAPI depende de la cuenta/perfil de custodia; mover los archivos cifrados a otra cuenta/equipo no equivale a conservar acceso utilizable. La administración de esa custodia debe tratarse en una fase autorizada, sin publicar los secretos.

**H-01, H-02, H-03 y H-22 siguen abiertos.** El clúster preparado no vuelve seguros los scripts históricos ni autoriza cambiar las pruebas a pgsql. Tampoco se declaran resueltos H-04, H-05, H-16, H-21 o el resto de hallazgos.

### 15.13. Preparación requerida para SGA-01C

El prerrequisito de SGA-01B ya existe: servidor independiente preparado, vacío de dominio, identificado, con roles limitados y apagado. SGA-01C debe diseñar/implementar guardas y lanzadores propios antes de admitir Laravel, Artisan o pruebas; especialmente debe integrar el nuevo destino y la custodia sin copiar el secreto administrativo al actor.

Las siguientes verificaciones se planificarán conservando A-01–A-44, con rechazos anteriores a conexión y a operaciones destructivas. No reutilizar el controlador de aprovisionamiento como si fuera un guard universal de PDO directo o de procesos arbitrarios. No habilitar acceso de la cuenta runtime a PGDATA/secrets/control para evitar una solicitud de aprobación.

SGA-01D deberá demostrar las restricciones de salida y el aislamiento integral del modo nativo. Si no lo consigue, la VM independiente sigue siendo alternativa obligatoria. No se continúa automáticamente con ninguna de esas fases.

### 15.14. Cumplimiento de restricciones en la reanudación

Se realizaron solo las operaciones necesarias y autorizadas sobre **el clúster nuevo**: inicialización, configuración, arranque manual, SQL de roles/base/metadatos, verificaciones locales, custodia de archivos nuevos y detención. No hubo conexiones a Supabase, destinos externos o servidores/clústeres preexistentes; las conexiones de denegación fueron exclusivamente a las bases estándar del servidor nuevo.

No se ejecutaron Laravel, Artisan, PHPUnit, Dusk, Composer scripts, migraciones, seeders o restauraciones del proyecto; no se importó ningún respaldo. No se modificaron .env, PATH global, firewall, registro, políticas Windows, servicios o datos de otros proyectos. No se hicieron commits ni se eliminaron archivos del usuario.

No se imprimieron contraseñas, verificadores SCRAM, tokens, DSN completos o contenido sensible de respaldos, incluidos fixtures. Solo se mostraron nombres de roles, ACL, identificadores de laboratorio y resultados sanitizados autorizados. Los únicos archivos temporales eliminados fueron los secretos transitorios creados por esta intervención.

**SGA-01B-R termina con el clúster nuevo detenido.** El aprovisionamiento mínimo está completado; la seguridad de ejecución de pruebas y las barreras de salida permanecen pendientes, sin atribuir garantías al mero loopback.
