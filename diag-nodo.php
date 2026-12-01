<?php
/**
 * diag-nodo.php — Diagnóstico de sólo lectura del alta de nodos (ECDSA).
 *
 * PROPÓSITO
 *   Localizar la causa exacta del HTTP 500 en /api/enroll.php y del mensaje
 *   "El código no es válido o ha caducado" en dispositivos.php.
 *
 * GARANTÍA DE NO ESCRITURA
 *   La simulación del alta se ejecuta dentro de una transacción que SIEMPRE
 *   se revierte con rollBack(). No persiste ningún dato.
 *   El resto son SELECT / SHOW / información de entorno.
 *
 * USO
 *   Subir a la raíz de la aplicación (junto a index.php) y abrir:
 *      https://TU-DOMINIO/diag-nodo.php?k=bst2026diag
 *   Copiar la salida completa y luego BORRAR el archivo del servidor.
 */

if (PHP_SAPI !== 'cli' && ($_GET['k'] ?? '') !== 'bst2026diag') {
    http_response_code(404);
    exit;
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
}

define('BEESTATION_API_CONTEXT', true);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/firma.php';
require_once __DIR__ . '/includes/dispositivo.php';

function linea(string $t = ''): void { echo $t . "\n"; }
function titulo(string $t): void { linea(); linea(str_repeat('=', 70)); linea($t); linea(str_repeat('=', 70)); }

linea('BeeStation — Diagnóstico de alta de nodos');
linea('Generado: ' . date('Y-m-d H:i:s') . ' (America/Bogota)');
linea('Servidor : ' . ($_SERVER['SERVER_SOFTWARE'] ?? '?'));
linea('Script   : ' . ($_SERVER['SCRIPT_NAME'] ?? '?'));

/* ── 1. ENTORNO ─────────────────────────────────────────────────────── */
titulo('1. ENTORNO PHP');
linea('PHP            : ' . PHP_VERSION);
linea('SAPI           : ' . PHP_SAPI);
linea('APP_ENV        : ' . (getenv('APP_ENV') ?: '(sin definir)'));
linea('BEE_PRODUCCION : ' . (BEE_PRODUCCION ? '1 (producción)' : '0 (desarrollo)'));
linea('DB_NAME        : ' . DB_NAME);
linea('DB_HOST        : ' . DB_HOST . '  puerto ' . DB_PORT);
linea('DB_USER        : ' . (DB_USER === '' ? '(vacío)' : substr(DB_USER, 0, 3) . '***'));
linea('DB_PASS        : ' . (DB_PASS === '' ? '(VACÍA)' : '(definida)'));
linea('APP_URL        : ' . (defined('APP_URL') ? APP_URL : '(no definida en db.php)'));
foreach (['openssl', 'pdo_mysql', 'mbstring', 'json', 'hash'] as $ext) {
    linea(sprintf('ext %-10s : %s', $ext, extension_loaded($ext) ? 'OK' : 'FALTA'));
}

/* ── Conexión ───────────────────────────────────────────────────────── */
titulo('2. CONEXIÓN A LA BASE DE DATOS');
try {
    $pdo = getPDO();
    linea('Conexión       : OK');
    linea('Servidor MySQL : ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION));
    linea('Driver         : ' . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    linea('Emula prepares : ' . ((int) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) ? 'sí' : 'no'));
    linea('NOW() SQL      : ' . $pdo->query('SELECT NOW()')->fetchColumn());
    linea('Hora PHP       : ' . date('Y-m-d H:i:s'));
    linea('MySQL @@sql_mode: ' . $pdo->query('SELECT @@sql_mode')->fetchColumn());
} catch (Throwable $e) {
    linea('ERROR DE CONEXIÓN: ' . get_class($e) . ': ' . $e->getMessage());
    exit;
}

/* ── 3. TABLAS REQUERIDAS ───────────────────────────────────────────── */
titulo('3. TABLAS REQUERIDAS POR EL ESQUEMA ACTUAL');
$requeridas = [
    'usuario', 'apiario', 'colmena', 'dispositivo', 'nonce_dispositivo',
    'nonce_peticion', 'intento_vinculacion', 'lote_ingesta', 'lectura',
];
$existentes = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$faltan = [];
foreach ($requeridas as $t) {
    $hay = in_array($t, $existentes, true);
    if (!$hay) { $faltan[] = $t; }
    linea(sprintf('  %-22s %s', $t, $hay ? 'OK' : '*** FALTA ***'));
}
linea();
linea('TOTAL tablas en la base: ' . count($existentes));
linea('Todas: ' . implode(', ', $existentes));

/* ── 4. COLUMNAS CLAVE ──────────────────────────────────────────────── */
titulo('4. COLUMNAS CLAVE');
foreach (['dispositivo', 'intento_vinculacion', 'nonce_dispositivo'] as $tabla) {
    if (!in_array($tabla, $existentes, true)) {
        linea("[$tabla] *** NO EXISTE ***");
        continue;
    }
    linea("[$tabla]");
    foreach ($pdo->query("SHOW COLUMNS FROM `$tabla`")->fetchAll() as $c) {
        linea(sprintf('  %-24s %-28s null=%-3s def=%s',
            $c['Field'], $c['Type'], $c['Null'], $c['Default'] ?? 'NULL'));
    }
    linea();
}

/* ── 5. NODOS REGISTRADOS ───────────────────────────────────────────── */
titulo('5. NODOS REGISTRADOS (tabla dispositivo)');
try {
    $filas = $pdo->query("
        SELECT id_dispositivo, identificador, mac, nombre, estado, id_colmena, id_usuario,
               codigo_expira, codigo_intentos, codigo_max_intentos, codigo_usado,
               creado_en, aprobado_en, ultimo_contacto,
               CHAR_LENGTH(huella_clave) AS long_huella,
               TIMESTAMPDIFF(SECOND, NOW(), codigo_expira) AS seg_restantes
        FROM dispositivo
        ORDER BY id_dispositivo
    ")->fetchAll();
    if (!$filas) {
        linea('(ninguno) — el nodo NUNCA ha completado un alta en este servidor.');
    }
    foreach ($filas as $f) {
        linea('---');
        foreach ($f as $k => $v) {
            linea(sprintf('  %-20s %s', $k, $v === null ? 'NULL' : (string) $v));
        }
    }
} catch (Throwable $e) {
    linea('ERROR: ' . get_class($e) . ': ' . $e->getMessage());
}

/* ── 6. INTENTOS DE VINCULACIÓN ─────────────────────────────────────── */
titulo('6. ÚLTIMOS 15 INTENTOS (intento_vinculacion)');
try {
    $filas = $pdo->query("
        SELECT id_intento, resultado, token_recibido, ip_origen, fecha_hora
        FROM intento_vinculacion
        ORDER BY id_intento DESC
        LIMIT 15
    ")->fetchAll();
    if (!$filas) { linea('(vacío)'); }
    foreach ($filas as $f) {
        linea(sprintf('#%-6s %-14s %-18s %-16s %s',
            $f['id_intento'], $f['resultado'], $f['token_recibido'],
            $f['ip_origen'] ?? '-', $f['fecha_hora']));
    }
    $total = (int) $pdo->query('SELECT COUNT(*) FROM intento_vinculacion')->fetchColumn();
    linea();
    linea('Total de filas: ' . $total);
} catch (Throwable $e) {
    linea('ERROR: ' . get_class($e) . ': ' . $e->getMessage());
}

/* ── 7. BÚSQUEDA DEL CÓDIGO DEL NODO REAL ───────────────────────────── */
titulo('7. BÚSQUEDA DEL CÓDIGO X2LG-4KFL');
try {
    $hash = hash('sha256', 'X2LG-4KFL');
    linea('sha256("X2LG-4KFL") = ' . $hash);
    $stmt = $pdo->prepare('SELECT id_dispositivo, estado, codigo_usado, codigo_intentos, codigo_expira FROM dispositivo WHERE codigo_hash = ?');
    $stmt->execute([$hash]);
    $fila = $stmt->fetch();
    linea('Resultado: ' . ($fila ? json_encode($fila, JSON_UNESCAPED_UNICODE) : 'NO ENCONTRADO'));
    if ($fila) {
        $seg = (int) $pdo->query('SELECT TIMESTAMPDIFF(SECOND, NOW(), ' . $pdo->quote((string) $fila['codigo_expira']) . ')')->fetchColumn();
        linea('Segundos hasta caducar: ' . $seg . ($seg < 0 ? '  (CADUCADO)' : ''));
    }

    // ¿Existe alguna fila para la MAC real del nodo?
    $stmt = $pdo->prepare('SELECT id_dispositivo, estado, nombre, codigo_expira FROM dispositivo WHERE mac = ?');
    $stmt->execute(['B8:D6:1A:42:4A:FC']);
    $porMac = $stmt->fetch();
    linea('Por MAC B8:D6:1A:42:4A:FC: ' . ($porMac ? json_encode($porMac, JSON_UNESCAPED_UNICODE) : 'NO ENCONTRADO'));
} catch (Throwable $e) {
    linea('ERROR: ' . get_class($e) . ': ' . $e->getMessage());
}

/* ── 8. SIMULACIÓN DEL ALTA (TRANSACCIÓN + ROLLBACK) ────────────────── */
titulo('8. SIMULACIÓN DEL ALTA (se revierte siempre)');
$pdo->beginTransaction();
$enTransaccion = true;
try {
    // Par de claves ECDSA P-256 de prueba incluido en el propio script:
    // así la simulación no depende de que el servidor tenga openssl.cnf.
    $pemPrivada = <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIGHAgEAMBMGByqGSM49AgEGCCqGSM49AwEHBG0wawIBAQQgSjM/Y7qb2Xrgl8AZ
TYHWmJi7MZpy8Z7nfGkyGvZDjMmhRANCAATkY4Ww3xdO1LxzNu0bbG5RVppFTHg1
OL81FrjMB1EeFDIE+L1+mB1/wotPPalQo6XjLIdvbgDQ17O27577Zuej
-----END PRIVATE KEY-----
PEM;
    $pem = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAE5GOFsN8XTtS8czbtG2xuUVaaRUx4
NTi/NRa4zAdRHhQyBPi9fpgdf8KLTz2pUKOl4yyHb24A0Neztu+e+2bnow==
-----END PUBLIC KEY-----
PEM;
    $clave = openssl_pkey_get_private($pemPrivada);
    if ($clave === false) {
        throw new RuntimeException('No se pudo cargar la clave de prueba: ' . openssl_error_string());
    }
    $pemPublica = (string) (openssl_pkey_get_details(openssl_pkey_get_public($pem))['key'] ?? '');
    linea('PEM de prueba    : ' . strlen($pem) . ' bytes (clave fija del script)');
    linea('PEM normalizado  : ' . strlen($pemPublica) . ' bytes');

    $id     = 'deadbeefdeadbeefdeadbeefdeadbeef';
    $mac    = 'DE:AD:BE:EF:00:01';
    $ts     = (string) time();
    $nonce  = bin2hex(random_bytes(16));
    $codigo = 'DIAG-0001';
    $huella = dispositivoHuella($pem);

    $cadena = dispositivoCadenaPop($id, $mac, $ts, $nonce, $huella);
    $firma  = '';
    if (!openssl_sign($cadena, $firma, $clave, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('openssl_sign falló.');
    }
    $firmaHex = bin2hex($firma);
    linea('Longitud de firma : ' . strlen($firmaHex) . ' hex');

    $r = dispositivoRegistrarAlta($id, $mac, $pem, $codigo, 'Diagnostico', $ts, $nonce, $firmaHex);
    linea('Resultado alta    : ' . json_encode($r, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));

    // Segunda llamada: fuerza la rama "ya existe" (misma clave → UPDATE).
    $ts2 = (string) time();
    $nonce2 = bin2hex(random_bytes(16));
    $cadena2 = dispositivoCadenaPop($id, $mac, $ts2, $nonce2, $huella);
    $firma2 = '';
    openssl_sign($cadena2, $firma2, $clave, OPENSSL_ALGO_SHA256);
    $r2 = dispositivoRegistrarAlta($id, $mac, $pem, $codigo, 'Diagnostico', $ts2, $nonce2, bin2hex($firma2));
    linea('Resultado 2ª alta : ' . json_encode($r2, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));

    // Rutas auxiliares que usa el panel.
    linea('Buscar por código : ' . json_encode(dispositivoBuscarPorCodigo($codigo), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    linea('Localizar intento : ' . json_encode(dispositivoLocalizarParaIntento($codigo), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    linea('Exceso intentos   : ' . (dispositivoExcesoDeIntentos($mac, '127.0.0.1') ? 'SÍ' : 'no'));

    linea();
    linea('>>> Si has llegado aquí sin excepción, el alta FUNCIONA en este servidor.');
} catch (Throwable $e) {
    linea();
    linea('*** EXCEPCIÓN DURANTE EL ALTA ***');
    linea('Clase   : ' . get_class($e));
    linea('Mensaje : ' . $e->getMessage());
    if ($e instanceof PDOException) {
        linea('SQLSTATE: ' . (string) $e->getCode());
        linea('errorInfo: ' . json_encode($e->errorInfo, JSON_UNESCAPED_UNICODE));
    }
    linea('Archivo : ' . $e->getFile() . ':' . $e->getLine());
} finally {
    if ($enTransaccion && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    linea();
    linea('Transacción revertida: no se ha guardado ningún dato.');
}

/* ── 9. ¿QUÉ RESPONDE EL PROPIO enroll.php POR DENTRO? ──────────────── */
titulo('9. QUÉ DEVUELVE ESTE SERVIDOR EN /api/enroll.php');
linea('Comprobación de método y lectura de cuerpo:');
linea('  REQUEST_METHOD de esta petición: ' . ($_SERVER['REQUEST_METHOD'] ?? '?'));
linea('  upload_max_filesize: ' . ini_get('upload_max_filesize'));
linea('  post_max_size      : ' . ini_get('post_max_size'));
linea('  max_execution_time : ' . ini_get('max_execution_time'));
linea();
linea('Registro de errores PHP: log_errors=' . ini_get('log_errors')
    . '  error_log=' . ini_get('error_log'));

titulo('FIN');
linea('BORRA este archivo del servidor cuando termines.');
