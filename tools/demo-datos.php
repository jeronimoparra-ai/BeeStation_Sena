<?php
/**
 * BeeStation — Generador de datos de demostración (CLI).
 *
 * Uso:
 *   php tools/demo-datos.php
 *   php tools/demo-datos.php --reset
 *   php tools/demo-datos.php --horas=72 --paso=10 --fin=45 --colmenas=2
 *
 * Genera SOLO para la cuenta demo:
 *   - Apiario y colmenas de demostración.
 *   - Sensores del nodo básico (los 6 tipos que el firmware mide hoy).
 *   - Series de lecturas sintéticas: es_sintetica = 1, origen = 'desconocido'.
 *
 * NUNCA toca al administrador, a otros usuarios reales ni a los nodos físicos.
 * No se ejecuta por HTTP (guardas de CLI al inicio).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Solo CLI');
}

define('BEESTATION_API_CONTEXT', false);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$correoDemo = 'demo@beestation.local';
$claveDemo = 'DemoBee2026!';
$nombreDemo = 'Apicultor Demo';

function beeOpcion(string $clave, $defecto, array $argv): mixed
{
    $nombre = '--' . $clave;
    foreach ($argv as $arg) {
        if (str_starts_with($arg, $nombre . '=')) {
            return explode('=', substr($arg, strlen($nombre) + 1), 2)[0];
        }
        if ($arg === $nombre) {
            return true;
        }
    }
    return $defecto;
}

$rest = array_slice($GLOBALS['argv'] ?? [], 1);
$reset      = (bool) beeOpcion('reset', false, $rest);
$horas      = max(1, (int) beeOpcion('horas', 72, $rest));
$pasoMin    = max(1, (int) beeOpcion('paso', 10, $rest));
$finMinutos = max(0, (int) beeOpcion('fin', 45, $rest));
$colmenasN  = max(1, (int) beeOpcion('colmenas', 2, $rest));

function beeValorMuestrada(string $tipo, float $t): float
{
    $h = (int) floor($t / 3600) % 24;
    $min = (int) floor(($t % 3600) / 60);
    $hh = $h + ($min / 60);
    switch ($tipo) {
        case 'temperatura_interna':
            return round(35.0 + (0.7 * sin(2 * M_PI * ($hh - 9) / 24)) + (mt_rand(-20, 20) / 100), 2);
        case 'humedad_relativa':
            return round(max(45.0, min(75.0, 60.0 - (6.0 * sin(2 * M_PI * ($hh - 9) / 24)) + (mt_rand(-10, 10) / 10))), 1);
        case 'presion':
            return round(1013.0 + (3.0 * sin(2 * M_PI * ($hh / 24 + 0.35))) + (mt_rand(-5, 5) / 10), 1);
        case 'sonido':
            return round(max(410.0, min(540.0, 470.0 + (30.0 * sin(2 * M_PI * ($hh / 24 + 0.9))) + mt_rand(-8, 8))), 0);
        case 'luminosidad':
            $frac = sin(M_PI * ($hh - 6) / 14);
            return round($frac <= 0 ? 0.0 : 12000.0 * pow($frac, 1.3), 0);
        default:
            return 0.0;
    }
}

function beeUnidad(string $tipo): string
{
    $unidades = [
        'temperatura_interna' => '°C',
        'humedad_relativa'     => '%HR',
        'presion'              => 'hPa',
        'peso'                 => 'kg',
        'sonido'               => 'Hz',
        'luminosidad'          => 'lux',
    ];
    return $unidades[$tipo] ?? '';
}

function beeEjecutarSql(PDO $pdo, string $sql, array $params = []): void
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

try {
    $pdo = getPDO();
} catch (Throwable $e) {
    fwrite(STDERR, 'No se pudo conectar: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

// ── 1. Usuario demo ──────────────────────────────────────────────────────────
$resUsuario = registrarUsuario($nombreDemo, $correoDemo, $claveDemo);
if (!($resUsuario['ok'] ?? false)) {
    // Si ya existía la cuenta demo, seguimos adelante con su id.
    $stmtDemo = $pdo->prepare('SELECT id_usuario AS id FROM usuario WHERE correo = ? LIMIT 1');
    $stmtDemo->execute([$correoDemo]);
    $idUsuario = (int) ($stmtDemo->fetchColumn() ?: 0);
    if ($idUsuario <= 0) {
        fwrite(STDERR, 'No se pudo preparar el usuario demo: ' . ($resUsuario['error'] ?? 'error desconocido') . PHP_EOL);
        exit(1);
    }
} else {
    $idUsuario = (int) $resUsuario['id_usuario'];
}

// ── 2. Apiario ───────────────────────────────────────────────────────────────
$stmtApi = $pdo->prepare('SELECT a.id_apiario AS id FROM apiario a INNER JOIN usuario u ON a.id_usuario = u.id_usuario WHERE u.id_usuario = ? AND a.nombre = ? LIMIT 1');
$stmtApi->execute([$idUsuario, 'Apiario Demostración']);
$apiarioId = (int) ($stmtApi->fetchColumn() ?: 0);
if ($apiarioId === 0) {
    beeEjecutarSql($pdo, 'INSERT INTO apiario (nombre, ubicacion, municipio, id_usuario) VALUES (?, ?, ?, ?)',
        ['Apiario Demostración', 'Vereda El Platanal (datos sintéticos)', 'El Bagre, Antioquia', $idUsuario]);
    $apiarioId = (int) $pdo->lastInsertId();
}

// ── 3. Colmenas ──────────────────────────────────────────────────────────────
$colmenas = [];
if ($reset) {
    $idUsuarioSql = $idUsuario;
    $pdo->prepare('DELETE FROM alerta WHERE id_indicador IN (SELECT i.id_indicador FROM indicador i INNER JOIN colmena c ON i.id_colmena = c.id_colmena INNER JOIN apiario a ON c.id_apiario = a.id_apiario WHERE a.id_usuario = ?)')
        ->execute([$idUsuarioSql]);
    $pdo->prepare('DELETE FROM indicador WHERE id_colmena IN (SELECT c.id_colmena FROM colmena c INNER JOIN apiario a ON c.id_apiario = a.id_apiario WHERE a.id_usuario = ?)')
        ->execute([$idUsuarioSql]);
    $pdo->prepare('DELETE FROM lectura WHERE id_sensor IN (SELECT s.id_sensor FROM sensor s INNER JOIN colmena c ON s.id_colmena = c.id_colmena INNER JOIN apiario a ON c.id_apiario = a.id_apiario WHERE a.id_usuario = ?)')
        ->execute([$idUsuarioSql]);
    $pdo->prepare('DELETE FROM sensor WHERE id_colmena IN (SELECT c.id_colmena FROM colmena c INNER JOIN apiario a ON c.id_apiario = a.id_apiario WHERE a.id_usuario = ?)')
        ->execute([$idUsuarioSql]);
    $pdo->prepare('DELETE FROM colmena WHERE id_apiario IN (SELECT id_apiario FROM apiario WHERE id_usuario = ?)')
        ->execute([$idUsuarioSql]);
}

for ($i = 1; $i <= $colmenasN; $i++) {
    $nombreColmena = 'Colmena Demo ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
    $stmtCol = $pdo->prepare('SELECT c.id_colmena AS id FROM colmena c INNER JOIN apiario a ON c.id_apiario = a.id_apiario WHERE a.id_apiario = ? AND c.nombre = ? LIMIT 1');
    $stmtCol->execute([$apiarioId, $nombreColmena]);
    $idColmena = (int) ($stmtCol->fetchColumn() ?: 0);
    if ($idColmena > 0) {
        $colmenas[] = ['id' => $idColmena, 'nombre' => $nombreColmena];
        continue;
    }
    $pdo->prepare('INSERT INTO colmena (nombre, especie, fecha_instalacion, estado, token_vinculacion, id_apiario) VALUES (?, ?, CURDATE(), ?, ?, ?)')
        ->execute([$nombreColmena, 'Apis mellifera', 'activa', generarTokenVinculacion('COL'), $apiarioId]);
    $colmenas[] = ['id' => (int) $pdo->lastInsertId(), 'nombre' => $nombreColmena];
}

// ── 4. Sensores y series de lecturas ─────────────────────────────────────────
$sensoresPorDefecto = [
    ['tipo' => 'temperatura_interna', 'modelo' => 'BME280', 'rango_min' => -40, 'rango_max' => 85,    'precision' => 0.1,   'variable' => 1],
    ['tipo' => 'humedad_relativa',     'modelo' => 'BME280', 'rango_min' => 0,  'rango_max' => 100,   'precision' => 0.5,   'variable' => 3],
    ['tipo' => 'presion',              'modelo' => 'BME280', 'rango_min' => 300, 'rango_max' => 1100, 'precision' => 0.1,   'variable' => 8],
    ['tipo' => 'peso',                 'modelo' => 'HX711',  'rango_min' => 0,  'rango_max' => 50,    'precision' => 0.01,  'variable' => 4],
    ['tipo' => 'sonido',               'modelo' => 'MAX4466', 'rango_min' => 0,  'rango_max' => 20000, 'precision' => 0.5,   'variable' => 5],
    ['tipo' => 'luminosidad',         'modelo' => 'BH1750', 'rango_min' => 0,  'rango_max' => 200000,'precision' => 0.1,   'variable' => 9],
];

$finTs = time() - ($finMinutos * 60);
$inicioTs = $finTs - ($horas * 3600);
$nMuestras = (int) ceil(($horas * 3600) / ($pasoMin * 60)) + 1;

foreach ($colmenas as $c) {
    $idC = $c['id'];

    foreach ($sensoresPorDefecto as $s) {
        $stmtSen = $pdo->prepare('SELECT id_sensor AS id FROM sensor WHERE id_colmena = ? AND tipo = ? LIMIT 1');
        $stmtSen->execute([$idC, $s['tipo']]);
        $idSensor = (int) ($stmtSen->fetchColumn() ?: 0);
        if ($idSensor > 0) { continue; }
        $pdo->prepare(
            'INSERT INTO sensor (tipo, modelo, rango_min, rango_max, precision_valor, estado, fecha_instalacion, id_colmena, id_variable)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $s['tipo'], $s['modelo'], $s['rango_min'], $s['rango_max'], $s['precision'], 'sin_senal', '2026-01-15', $idC, $s['variable'],
        ]);
    }

    $pesoActual = 41.2;
    $ultimoSonido = 450.0;

    for ($i = 0; $i < $nMuestras; $i++) {
        $ts = $inicioTs + ($i * ($pasoMin * 60));
        if ($ts > $finTs) { continue; }
        $fechaHora = date('Y-m-d H:i:s', $ts);

        foreach ($sensoresPorDefecto as $s) {
            $stmtSen = $pdo->prepare('SELECT id_sensor AS id FROM sensor WHERE id_colmena = ? AND tipo = ? LIMIT 1');
            $stmtSen->execute([$idC, $s['tipo']]);
            $idSensor = (int) ($stmtSen->fetchColumn() ?: 0);
            if ($idSensor <= 0) { continue; }

            $valor = ($s['tipo'] === 'peso') ? $pesoActual : beeValorMuestrada($s['tipo'], (float) $ts);
            if ($s['tipo'] === 'peso') {
                $hora = (int) floor($ts / 3600) % 24;
                $delta = ($hora >= 7 && $hora <= 18) ? 0.012 : -0.005;
                $pesoActual = round($pesoActual + $delta, 3);
            }

            $pdo->prepare(
                'INSERT INTO lectura (valor_bruto, valor_calibrado, unidad, fecha_hora, es_valida, seq, id_medicion, origen, es_sintetica, id_sensor)
                 VALUES (?, ?, ?, ?, 1, ?, NULL, ?, 1, ?)'
            )->execute([
                $valor, $valor, beeUnidad($s['tipo']), $fechaHora, ($i + 1), 'desconocido', $idSensor,
            ]);

            if ($s['tipo'] === 'sonido') { $ultimoSonido = $valor; }
        }
    }

    evaluarAlertaEnjambrazon($idC, (float) $ultimoSonido);
}

fwrite(STDOUT, 'Dataset de demo generado correctamente.' . PHP_EOL);
fwrite(STDOUT, '  usuario:  ' . $correoDemo . PHP_EOL);
fwrite(STDOUT, '  apiario:  Apiario Demostración (id ' . $apiarioId . ')' . PHP_EOL);
foreach ($colmenas as $c) {
    fwrite(STDOUT, '  colmena:  ' . $c['nombre'] . ' (id ' . $c['id'] . ')' . PHP_EOL);
}
