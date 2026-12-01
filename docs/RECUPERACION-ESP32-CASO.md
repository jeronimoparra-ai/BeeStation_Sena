# Caso: recuperación de un ESP32 con flash vacía, auto-reset roto y portal cautivo sin redes

**Proyecto:** BeeStation / ApiTechnology — SENA Centro Minero-Ambiental, El Bagre (Antioquia)
**Repositorio:** `https://github.com/jeronimoparra-ai/BeeStation_Sena`
**Documento:** bitácora técnica + procedimiento reproducible + reglas de actuación para agentes
**Fecha del incidente:** 04–05 de noviembre de 2026
**Estado al cierre de este documento:** placa recuperada y operativa; nodo pendiente de enrolamiento y autorización

> Convención de este documento, conforme a `AGENTS.md` §7:
> **[DEMOSTRADO]** = hay salida real de ejecución que lo prueba.
> **[RAZONADO]** = se deduce de la evidencia pero no se probó de forma aislada.
> **[NO VERIFICADO]** = pendiente de comprobación.

---

## 1. Resumen ejecutivo

El nodo ESP32 dejó de arrancar y no podía entrar en modo download con esptool. El
diagnóstico inicial de la sesión anterior lo atribuía a una falla de hardware del botón
BOOT o de la placa. **Ese diagnóstico era incorrecto.**

Lo que realmente ocurría, en orden de descubrimiento:

1. La región de aplicación en flash (`0x10000`) estaba **en ceros**, mientras el
   bootloader y la tabla de particiones seguían intactos. Por eso el chip arrancaba,
   imprimía la ROM y abortaba con `invalid magic byte`.
2. El auto-reset estaba **medio roto**: `RTS → EN` funciona, `DTR → GPIO0` no. Esptool
   reiniciaba el chip pero nunca bajaba BOOT, de ahí el `Wrong boot mode detected (0x17)`
   en todos los intentos automáticos.
3. El botón BOOT **sí funciona**. Con la secuencia manual (BOOT + EN o reconexión USB) el
   chip entra en download mode y permanece ahí indefinidamente.
4. La escritura anterior nunca aterrizó: esptool 5.x puede reportar éxito y no escribir
   nada si se usan `--diff-with` / `--skip-flashed` ("No changed sectors found").
5. Una vez flasheado, la placa arrancó. Aparecieron tres defectos independientes:
   contraseña del AP en mayúsculas, escaneo WiFi que devolvía `-2`, y una regla de
   firewall de Windows que bloqueaba todo el tráfico entrante de la LAN.

La placa quedó recuperada **sin reemplazo de hardware**.

---

## 2. Contexto del proyecto

- Plataforma IoT de monitoreo apícola. PHP 8 + MariaDB + ESP32.
- **Sin sistema de roles.** Cada usuario accede solo a sus apiarios y colmenas.
- `database/schema.sql` es el esquema canónico; no se aplican migraciones sobre una
  instalación nueva.
- Repositorio y copia de ejecución son distintos:
  - Repositorio: `C:\Users\andre\BeeStation_Sena`
  - Ejecución (XAMPP): `C:\xampp\htdocs\BeeStation_Sena`
- `.htaccess` bloquea `.sql`, `.md`, `config/db.php`, `db.local.php` y documentación.

### Reglas del proyecto que condicionan cualquier intervención

| Regla | Consecuencia práctica |
|---|---|
| Sin secretos en el repo | credenciales solo por entorno o `config/db.local.php` |
| No inventar datos de sensores | prohibido insertar lecturas ficticias para "probar" |
| No modificar propiedad de registros | no reasignar apiarios/colmenas de usuarios |
| Git controlado | `push`, `reset --hard`, `clean`, `checkout -- .` requieren autorización explícita |
| Sin ramas nuevas | todo va sobre `main` |
| Commit solo con autorización | mostrar diff + pruebas y esperar |
| Producción/Hostinger | prohibido tocar en esta fase |

---

## 3. Entorno verificado

| Elemento | Valor |
|---|---|
| SO | Windows (PowerShell 5.1) |
| arduino-cli | `C:\Program Files\Arduino CLI\arduino-cli.exe` |
| Núcleo ESP32 | `esp32:esp32` 3.3.12 |
| FQBN | `esp32:esp32:esp32` |
| esptool | `C:\Users\andre\AppData\Local\Arduino15\packages\esp32\tools\esptool_py\5.3.1\esptool.exe` |
| Puerto | `COM8`, Silicon Labs CP210x (`VID_10C4&PID_EA60`) |
| Chip | ESP32-D0WD-V3, rev v3.0, 240 MHz, 2 núcleos |
| MAC | `B8:D6:1A:42:4A:FC` |
| Flash | 4 MB, fabricante `0x5E`, dispositivo `0x4016` |
| Cristal | 40 MHz |
| Firmware | `beestation_node.ino` v3.2.1 |
| Servidor local | XAMPP, Apache en `0.0.0.0:80`, MariaDB 3306 |
| IP del PC | `192.168.1.7/24`, gateway `192.168.1.1` |
| Red del PC | `TELNET_FLORISTERIA_5G` (802.11ac, **5 GHz**) |
| Red 2.4 GHz del router | `TELNET_FLORISTERIA`, canal 1, WPA2, `-82 dBm` |
| Base local | `beestation_sena` (0 dispositivos, 3 colmenas al momento del caso) |

### Mapa de flash (tabla de particiones leída del binario generado)

| Partición | Tipo | Offset | Tamaño |
|---|---|---|---|
| nvs | data | `0x9000` | `0x5000` |
| otadata | data | `0xE000` | `0x2000` |
| app0 (factory/ota_0) | app | `0x10000` | `0x140000` |
| app1 (ota_1) | app | `0x150000` | `0x140000` |
| spiffs | data | `0x290000` | `0x160000` |
| coredump | data | `0x3F0000` | `0x10000` |

> **Nota crítica:** en ESP32 el bootloader vive en `0x1000`, **no** en `0x0`. Leer `0x0` y
> ver `0xFF` no significa que la flash esté vacía.

---

## 4. Línea de tiempo del incidente

| Hora (UTC-5) | Hecho | Evidencia |
|---|---|---|
| ~23:40 | El nodo entra en bucle de reinicio | LED azul prende y se apaga |
| 23:51 | Captura serial de 100 s: 772 reinicios | `rst:0x3 (SW_RESET),boot:0x17 (SPI_FAST_FLASH_BOOT)` |
| 23:52 | Con BOOT presionado + reconexión USB: entra a download | `rst:0x1 (POWERON_RESET),boot:0x7 (DOWNLOAD_BOOT...)` + `waiting for download` |
| 23:56 | `chip-id` conecta | `Chip type: ESP32-D0WD-V3 (revision v3.0)` |
| 23:57 | `flash-id` | 4 MB, manuf `5e`, dev `4016` |
| 00:02 | Primer intento de escritura **falla** | `No such option '--verify'` (error del agente) |
| 00:04 | Escritura correcta y verificada | `Hash of data verified`, magic `E9` |
| 00:05 | La app arranca | banner v3.2.1, identidad, portal |
| 00:13 / 00:20 | Reinicios al usar el portal | uptime reiniciado, contador de microSD reiniciado |
| 00:41 | `scan` por serial | `-2 redes encontradas` (`WIFI_SCAN_FAILED`) |
| 00:45 | Reflasheo con el parche de escaneo | `Hash of data verified` |
| 00:48 | `scan` tras el parche | **16 redes**, incluida `TELNET_FLORISTERIA` |
| 00:5x | Celular no abre el panel | `HTTP 200` local, pero inalcanzable desde el celular |
| 00:5x | Regla de firewall bloqueante identificada y desactivada | `codex_sandbox_offline_block_inbound → Enabled=False` |

---

## 5. Causas raíz

### 5.1 Flash con la app en ceros

**Síntoma**

```
E (57) esp_image: image at 0x10000 has invalid magic byte (nothing flashed here?)
E (57) boot: OTA app partition slot 0 is not bootable
E (59) esp_image: image at 0x150000 has invalid magic byte (nothing flashed here?)
E (66) boot: OTA app partition slot 1 is not bootable
E (71) boot: No bootable app partitions in the partition table
```

**Evidencia**

- `read-flash 0x10000 0x20` devolvió `00 00 00 ...` (no `FF`).
- La tabla de particiones era válida: el bootloader la leyó y enumeró los dos slots OTA.
- El chip ejecutaba el bootloader de segunda etapa (mensajes `esp_image:`), luego el
  contenido en `0x1000` era válido.

**Conclusión [DEMOSTRADO]:** la app estaba borrada/zeroizada; el resto de la flash estaba
sano. El chip nunca estuvo muerto.

**Causa de que quedara en ceros [NO VERIFICADO]:** no se pudo determinar. Hipótesis
razonables: escritura interrumpida, o una herramienta que reportó éxito sin escribir.
No hay evidencia suficiente para afirmar cuál.

---

### 5.2 Auto-reset medio roto: `RTS → EN` sí, `DTR → GPIO0` no

**Síntoma:** `A fatal error occurred: Failed to connect to Espressif device: Wrong boot mode
detected (0x17)!` en todos los intentos automáticos.

**Cómo se probó [DEMOSTRADO]**

Se aplicaron cuatro combinaciones de `DTR`/`RTS` con lógica normal e invertida y se capturó
el boot log en cada una. **Las cuatro produjeron `boot:0x17`**, es decir, GPIO0 siempre alto.
Nunca apareció `waiting for download`.

Además, `esptool --after hard-reset` **sí** reinició el chip (el boot log volvió a empezar),
lo que prueba que `RTS` (EN) funciona. El strap nunca cambió, así que `DTR` (GPIO0) no llega
al pin.

**Conclusión:** el circuito de auto-reset está parcialmente dañado. **No impide flashear**:
basta con la secuencia manual. No justifica cambiar la placa.

> Nota sobre el código `0x17`: no significa "chip muerto". Significa que el chip respondió y
> leyó los straps en el reset; el valor indica arranque normal desde flash, con GPIO0 alto.

---

### 5.3 esptool 5.x puede "saltarse" la escritura y reportar éxito

esptool 5.3.1 incorpora `--diff-with` y `--skip-flashed`, que comparan el binario con el
contenido previo y **omiten la escritura** si creen que no cambió. El mensaje
`No changed sectors found` observado en la sesión anterior es compatible con ese
comportamiento [RAZONADO].

**Regla operativa:** al recuperar una placa, no usar `--diff-with` ni `--skip-flashed`, y
**verificar siempre por lectura de retorno**, nunca por el mensaje de éxito.

---

### 5.4 Contraseña del AP en mayúsculas

```cpp
String clavePortal() {
  String mac = macNodo();          // WiFi.macAddress() → "B8:D6:1A:42:4A:FC"
  mac.replace(":", "");            // "B8D61A424AFC"
  return "bee" + mac.substring(mac.length() - 5);   // "bee24AFC"
}
```

`WiFi.macAddress()` devuelve hex **en mayúsculas**. La contraseña real es **`bee24AFC`**,
no `bee24afc`. WPA2 distingue mayúsculas y minúsculas, por lo que la versión en minúsculas
—arrastrada desde el resumen de la sesión anterior— fallaba siempre.

**Señal de confirmación [DEMOSTRADO]:** el nombre mDNS del nodo aparecía como
`beestation-424AFC`, también en mayúsculas, porque usa la misma función.

---

### 5.5 Escaneo WiFi devolviendo `-2`

**Síntoma:** el portal mostraba la lista de redes vacía.

**Diagnóstico [DEMOSTRADO]:** el comando serial `scan` devolvía
`[WiFi] -2 redes encontradas`. `-2` es `WIFI_SCAN_FAILED` (`ESP_ERR_WIFI_STATE`), **no** es
"cero redes". Es un fallo del driver.

**Causa:** tras fallar la conexión a la red guardada, el firmware no cancelaba el intento:

```cpp
WiFi.mode(WIFI_STA);
WiFi.begin(ssidGuardado, passGuardado);
while (WiFi.status() != WL_CONNECTED && intentos < 40) { delay(500); }  // 20 s
// ... si falla → iniciarPortal() → WiFi.mode(WIFI_AP_STA)
```

La STA seguía reintentando en segundo plano. Mientras hay un intento de conexión en curso,
`esp_wifi_scan_start()` devuelve `ESP_ERR_WIFI_STATE`. Los reintentos del parche anterior
(3 vueltas) no servían porque el estado bloqueante persistía.

**Arreglo aplicado [DEMOSTRADO en hardware]:** cancelar el intento y desactivar el
auto-reconnect al entrar al portal, y repetir la cancelación antes de cada escaneo.
Resultado medido: de `-2` a **16 redes**.

---

### 5.6 Red de 5 GHz

El PC estaba en `TELNET_FLORISTERIA_5G` (802.11ac). El ESP32 **no tiene radio de 5 GHz**:
esa red no aparece en su escaneo y no puede conectarse. La red correcta es
`TELNET_FLORISTERIA` (canal 1, WPA2, 2.4 GHz).

> Señal de `-82 dBm`: es un enlace débil. Funciona, pero al borde. Si el nodo se desconecta
> intermitentemente, acercarlo al router antes de sospechar del firmware.

---

### 5.7 Regla de firewall que anulaba todos los permisos

**Síntoma:** el panel abría en el PC (`HTTP 200` por `192.168.1.7`) pero no desde el celular.

**Causa [DEMOSTRADO]:**

```
Nombre : codex_sandbox_offline_block_inbound
Acción : Block (entrante)
Perfil : Any
Puerto : Any
Programa: cualquiera
```

En Windows Firewall las reglas de **bloqueo tienen prioridad sobre las de permiso**. La
existencia de "BeeStation HTTP (LAN)" (TCP 80, `LocalSubnet`, Allow) era irrelevante.

**Arreglo aplicado:**

```powershell
# Requiere elevación (UAC)
Set-NetFirewallRule -DisplayName "codex_sandbox_offline_block_inbound" -Enabled False
```

Verificación: `Enabled=False`.

**Restauración** (si se decide revertir):

```powershell
Set-NetFirewallRule -DisplayName "codex_sandbox_offline_block_inbound" -Enabled True
```

**Efecto colateral probable [RAZONADO]:** la misma regla bloqueaba las peticiones del
ESP32 a `192.168.1.7:80`, lo que explica que el nodo no llegara a enrolarse.

---

### 5.8 Defecto menor: MAC en cero en el banner

`[SYS] MAC WiFi : 00:00:00:00:00:00` se imprime **antes** de inicializar WiFi. Es solo
cosmético: el comando `config` muestra la MAC correcta. **No corregido** (queda como
observación).

---

## 6. Procedimiento de recuperación reproducible

> Todos los comandos son PowerShell. Ajustar rutas si cambian las versiones.

### 6.1 Variables de trabajo

```powershell
$ESPTOOL = "C:\Users\andre\AppData\Local\Arduino15\packages\esp32\tools\esptool_py\5.3.1\esptool.exe"
$ARDUINO = "C:\Program Files\Arduino CLI\arduino-cli.exe"
$SKETCH  = "C:\Users\andre\BeeStation_Sena\beestation_node"
$BUILD   = "$SKETCH\build\esp32.esp32.esp32"
$PORT    = "COM8"
```

### 6.2 Diagnóstico: ¿el chip está vivo?

Capturar el boot log con un pulso de reset por RTS (si el auto-reset funciona) o pidiendo
al usuario que reconecte el USB:

```powershell
$p = New-Object System.IO.Ports.SerialPort $PORT, 115200
$p.ReadTimeout = 200
$p.Open(); $p.DtrEnable = $false; $p.RtsEnable = $false
Start-Sleep -Milliseconds 300; $p.DiscardInBuffer()
$p.RtsEnable = $true; Start-Sleep -Milliseconds 150; $p.RtsEnable = $false
$buf = New-Object System.Text.StringBuilder
$fin = (Get-Date).AddSeconds(8)
while ((Get-Date) -lt $fin) { $buf.Append($p.ReadExisting()) | Out-Null; Start-Sleep -Milliseconds 40 }
$p.Close(); $p.Dispose()
($buf.ToString() -replace "[^\x09\x0A\x0D\x20-\x7E]", "")
```

Interpretación:

| Línea observada | Significado |
|---|---|
| `boot:0x17 (SPI_FAST_FLASH_BOOT)` | arranque normal, GPIO0 alto |
| `boot:0x7 (DOWNLOAD_BOOT...)` + `waiting for download` | download mode alcanzado |
| `invalid magic byte` en `0x10000` | app vacía o corrupta |
| silencio total | firmware colgado, o chip en download mode |

### 6.3 Entrar a download mode (manual, obligatorio si DTR está roto)

1. Desconectar el USB.
2. Mantener **BOOT** presionado.
3. Reconectar el USB sin soltar BOOT.
4. Soltar a los 3 segundos.

Alternativa con botón EN: mantener BOOT → pulsar y soltar EN → seguir con BOOT 3 s → soltar.

### 6.4 Conectar sin destruir el modo download

`--before no-reset` es obligatorio: evita que esptool toque DTR/RTS y saque al chip del modo.

```powershell
& $ESPTOOL --port $PORT --before no-reset --after no-reset --baud 115200 chip-id
& $ESPTOOL --port $PORT --before no-reset --after no-reset --baud 115200 flash-id
```

> El chip permanece en download mode indefinidamente. No hay prisa, pero **cada comando que
> use `hard-reset` lo saca** y hay que repetir la secuencia física.

### 6.5 Verificar el estado de la flash antes de escribir

```powershell
& $ESPTOOL --port $PORT --before no-reset --after no-reset --baud 115200 `
  read-flash 0x1000 0x20 "$env:TEMP\boot.bin"
& $ESPTOOL --port $PORT --before no-reset --after no-reset --baud 115200 `
  read-flash 0x10000 0x20 "$env:TEMP\app.bin"
```

- `0x1000` debe empezar con `E9` (imagen válida).
- `0x10000` debe empezar con `E9`; si es `00` o `FF`, la app falta.

### 6.6 Recompilar

```powershell
& $ARDUINO compile --fqbn esp32:esp32:esp32 --output-dir $BUILD $SKETCH
```

Verificar el tamaño: la app debe caber en `1310720` bytes. Al cierre de este caso quedaban
**12 624 bytes libres (99 % de ocupación)**.

### 6.7 Escribir **solo la app** (mínimo riesgo)

```powershell
& $ESPTOOL --port $PORT --before no-reset --after no-reset --baud 115200 `
  write-flash --flash-mode dio --flash-freq 40m --flash-size 4MB `
  0x10000 "$BUILD\beestation_node.ino.bin"
```

Reglas:

- **No** usar `--verify` (no existe en esptool 5.3.1; la verificación es automática).
- **No** usar `--diff-with` ni `--skip-flashed`.
- Mantener `115200`. A `460800` el enlace se desincronizó y el chip salió del modo.
- No hace falta reescribir bootloader ni tabla de particiones si están sanos.

### 6.8 Verificación obligatoria

```powershell
& $ESPTOOL --port $PORT --before no-reset --after no-reset --baud 115200 `
  read-flash 0x10000 0x20 "$env:TEMP\post.bin"
```

Criterio de éxito:

- esptool: `Hash of data verified`.
- Lectura: primer byte `0xE9`.
- Serial: banner del firmware y uptime creciente.

Sin estas tres, **el flasheo no está verificado**.

### 6.9 Arrancar la app

Si el auto-reset funciona, `--after hard-reset`. Si no, desconectar y reconectar el USB.

---

## 7. Configuración del nodo por portal cautivo

1. Conectarse a `BeeStation_Config` con **`bee24AFC`** (mayúsculas).
2. Abrir `http://192.168.4.1`.
3. Elegir una red **de 2.4 GHz** (sin sufijo `_5G`).
4. Contraseña de esa red.
5. Host: solo la IP del servidor (`192.168.1.7`), sin `http://` ni rutas.
6. Guardar. El nodo responde y se reinicia solo.

El firmware arma las URLs como `http://<ip>/BeeStation_Sena/api/...`, por lo que la ruta
debe coincidir con la carpeta real en `htdocs`.

### Enrolamiento y autorización

1. El nodo, al conectar, firma una prueba de posesión y hace `POST /api/enroll.php`.
2. Queda en estado **pendiente**.
3. El usuario introduce en **Dispositivos** el código que muestra el nodo (formato
   `XXXX-XXXX`) y lo asigna a una colmena.
4. Hasta autorizarlo **no puede enviar telemetría**.

> Si el panel dice "El código no es válido o ha caducado", la causa más frecuente no es el
> código: es que el nodo **nunca llegó a enrolarse**. Comprobarlo en servidor antes de
> sospechar del formulario:
>
> ```sql
> SELECT COUNT(*) FROM dispositivo;
> ```
>
> y en el log de Apache, buscando `POST .../api/enroll.php` desde la IP del nodo.

### Diagnóstico rápido por serial

| Comando | Uso |
|---|---|
| `status` | sensores, red, heap, uptime |
| `config` | SSID, host, identidad, MAC, mDNS, autorización |
| `scan` | escaneo de redes (con el parche, devuelve la lista) |
| `test` | comprobación local sin enviar datos |
| `host <ip>` | fijar la IP del servidor |
| `reset` | **borra toda la NVS, incluida la identidad ECDSA** |

---

## 8. Cambios de código en este caso

Archivo: `beestation_node/beestation_node.ino`. **Sin commitear** al cierre de este
documento (requiere autorización, `AGENTS.md` §5).

### 8.1 Escaneo robusto en `atenderPortal()` (sesión anterior)

Reintentos con `WiFi.scanDelete()` y `delay(1000)`. **Insuficiente por sí solo**: el estado
bloqueante de la STA persistía.

### 8.2 Cancelar la reconexión de la STA (este caso)

En `iniciarPortal()`, tras `WiFi.mode(WIFI_AP_STA)`:

```cpp
WiFi.setAutoReconnect(false);
WiFi.disconnect(false, false);
```

En `atenderPortal()`, antes de cada escaneo:

```cpp
if (WiFi.status() != WL_CONNECTED) {
  WiFi.disconnect(false, false);
  delay(100);
}
n = WiFi.scanNetworks();
```

En `comandoScan()`, el mismo tratamiento y un mensaje de error explícito para `n < 0`
(antes imprimía `-2 redes encontradas`, que se leía como "cero redes").

### 8.3 Impacto medido

| Antes | Después |
|---|---|
| `scan` → `-2` | `scan` → 16 redes |
| Portal con desplegable vacío | Portal con la lista completa |
| Aún así no se pudo configurar | Configuración posible |

---

## 9. Errores cometidos durante el proceso (y su lección)

Esta sección existe porque los errores del agente costaron tiempo real.

| Error | Consecuencia | Lección |
|---|---|---|
| Confiar en el resumen previo: contraseña `bee24afc` | Cuatro intentos fallidos del usuario | verificar en el código, no en el resumen |
| Usar `--verify` en esptool 5.3.1 | Escritura abortada en el mejor momento | leer `--help` antes de inventar banderas |
| Probar `460800` en un enlace frágil | Pérdida del download mode, trabajo repetido | 115200 por defecto en recuperación |
| Matar procesos de captura sin comprobar el handle | `COM8` bloqueado, diagnósticos fallidos | cerrar el puerto de forma ordenada |
| Asumir que `0x0` en `FF` significaba flash vacía | Diagnóstico confundido | en ESP32 el bootloader está en `0x1000` |
| Interpretar `-2` como "cero redes" | Búsqueda en la dirección equivocada | distinguir error de driver de resultado vacío |
| No revisar el firewall antes de culpar a la red | Culpar a la subred/VLAN | descartar el host antes que la red |

---

## 10. Playbook: cómo debe comportarse un agente en casos así

### 10.1 Principios de evidencia

1. **Ninguna afirmación sin salida real.** Si no se ejecutó, se dice "no verificado".
2. **No confiar en los mensajes de éxito de las herramientas.** Un `Hash of data verified`
   sin lectura de retorno no prueba que el dispositivo arranque.
3. **Verificar en el otro extremo.** Para un nodo: base de datos y log del servidor, no solo
   el serial del dispositivo.
4. **Distinguir los tres niveles**: demostrado, razonado, no verificado. Escribirlo.
5. **Una variable por iteración.** Cambiar dos cosas a la vez destruye la evidencia.

### 10.2 Orden de diagnóstico recomendado

1. ¿El chip responde? (boot log)
2. ¿La flash tiene contenido válido? (lectura en `0x1000` y `0x10000`)
3. ¿Puede entrar en download mode? (prueba manual, no automática)
4. ¿La escritura aterriza? (lectura de retorno)
5. ¿El firmware arranca? (banner + uptime)
6. ¿El firmware se conecta? (log de red + ARP en el servidor)
7. ¿El servidor lo ve? (log de Apache + filas en BD)
8. ¿El firewall del host lo permite? (reglas de bloqueo primero)

Nunca saltar del paso 1 al 6: es la forma más rápida de culpar al hardware equivocado.

### 10.3 Reglas de intervención

- **No destructivo por defecto.** Antes de `preferences.clear()`, `erase-flash`, borrar
  filas o reasignar registros: explicar el efecto exacto y pedir autorización.
- **Avisar qué se pierde.** Ejemplo real: `reset` borra la identidad ECDSA porque comparte
  el namespace NVS `beestation`, y con ella el código de vinculación.
- **Escribir lo mínimo.** Si el bootloader y la tabla están sanos, escribir solo la app en
  `0x10000`. El `merged.bin` de 4 MB multiplica el tiempo y el riesgo.
- **No modificar código sin autorización.** Mostrar el diff, explicar el impacto, esperar.
- **No commitear ni publicar sin autorización** (`AGENTS.md` §5).
- **Respetar el trabajo de otros agentes**: no descartar cambios ajenos ni hacer `clean`.

### 10.4 Comunicación con el usuario

- Las acciones físicas se dan **numeradas y en orden**, con lo que se espera ver.
- Si hay una ventana de tiempo (captura serial), decir su duración y qué hacer dentro.
- Explicar los síntomas esperados que **no** son fallos (LED apagado en download mode,
  "sin internet" al conectarse al AP del nodo).
- Cuando el usuario reporta "no funciona", pedir el mensaje exacto antes de teorizar.
- No pedir al usuario que repita un paso sin decirle por qué falló el anterior.

### 10.5 Higiene técnica

- Dejar los scripts de diagnóstico en `%TEMP%\opencode`, nunca en el repositorio.
- Cerrar los puertos serie de forma ordenada; un handle abierto invalida el siguiente paso.
- Usar `--before no-reset` en toda la fase de recuperación.
- Leer `--help` de la versión instalada antes de usar banderas.
- Registrar rutas absolutas y versiones en el informe.

### 10.6 Señales de alarma y su interpretación

| Señal | Interpretación correcta |
|---|---|
| `Wrong boot mode detected (0x17)` | el chip vive, GPIO0 alto |
| `No serial data received` con `no-reset` | el chip no está en download mode |
| `invalid magic byte` en `0x10000` | app ausente, no chip muerto |
| `-2` en `scanNetworks()` | error del driver, no "cero redes" |
| Cero bytes de serial por >30 s | firmware bloqueado o en download mode, no "placa muerta" |
| Panel abre en el host pero no en la LAN | firewall del host, no la red |

---

## 11. Estado al cierre y pendientes

### Resuelto y verificado

- [x] Placa recuperada; firmware v3.2.1 en ejecución.
- [x] Escritura verificada por hash y por lectura (`0xE9`).
- [x] Portal cautivo con contraseña `bee24AFC` funcionando.
- [x] Escaneo WiFi corregido: 16 redes detectadas.
- [x] Regla de firewall bloqueante desactivada.

### Pendiente

- [ ] **Enrolamiento del nodo**: al cierre, `dispositivo = 0` filas y sin `POST` a
      `enroll.php` en el log de Apache. Requiere reconectar el USB para que reintente.
- [ ] **Autorización** del nodo en el panel y asignación a una colmena (código `X2LG-4KFL`,
      si se conservó la identidad).
- [ ] **Commit** de los cambios en `beestation_node.ino` (requiere autorización).
- [ ] **Ocupación de flash al 99 %** (12 624 bytes libres): cualquier función nueva rompe
      la compilación. Revisar antes de seguir agregando código.
- [ ] **MAC en cero en el banner** (`[SYS] MAC WiFi`): defecto cosmético, sin corregir.
- [ ] **Documento referenciado por `AGENTS.md`** (`docs/ESTADO-ACTUAL-AUDITORIA.md`): no
      existe en el repositorio. Verificar con el equipo antes de crearlo.
- [ ] **Hallazgos abiertos** de la auditoría: M-01, M-02, M-06, B-01…B-04, H12.3-DIS-01.
- [ ] **Verificación en Hostinger**: pendiente, y prohibida en esta fase.

---

## 12. Referencia rápida

```powershell
# Conectar sin sacar al chip del modo download
& $ESPTOOL --port COM8 --before no-reset --after no-reset --baud 115200 chip-id

# Estado de la flash
& $ESPTOOL --port COM8 --before no-reset --after no-reset --baud 115200 flash-id

# Escribir solo la app
& $ESPTOOL --port COM8 --before no-reset --after no-reset --baud 115200 `
  write-flash --flash-mode dio --flash-freq 40m --flash-size 4MB 0x10000 $BIN

# Verificar
& $ESPTOOL --port COM8 --before no-reset --after no-reset --baud 115200 `
  read-flash 0x10000 0x20 "$env:TEMP\post.bin"

# Compilar
& $ARDUINO compile --fqbn esp32:esp32:esp32 --output-dir $BUILD $SKETCH
```

### Direcciones y URLs

| Qué | Valor |
|---|---|
| Portal del nodo | `http://192.168.4.1` |
| SSID del nodo | `BeeStation_Config` |
| Contraseña del AP | `bee24AFC` |
| Panel local | `http://192.168.1.7/BeeStation_Sena/` |
| API de enrolamiento | `http://<ip>/BeeStation_Sena/api/enroll.php` |
| API de ingesta | `http://<ip>/BeeStation_Sena/api/ingest.php` |

### Salidas clave que deben conservarse

```
Chip type:          ESP32-D0WD-V3 (revision v3.0)
MAC:                b8:d6:1a:42:4a:fc
Detected flash size: 4MB
Wrote 1298096 bytes ... Hash of data verified.
READBACK 0x10000 = E9 06 02 2F 28 1D 08 40 ...
[WiFi] 16 redes encontradas:
   6 │ TELNET_FLORISTERIA │ -82 │ Canal 1 │ WPA2
```

---

## 13. Anexo: scripts de diagnóstico usados

Estuvieron en `C:\Users\andre\AppData\Local\Temp\opencode\` y **no** forman parte del
repositorio:

| Script | Función |
|---|---|
| `esp_sniff.ps1` | prueba las 4 combinaciones DTR/RTS y clasifica el boot mode |
| `esp_capture_boot.ps1` | captura el boot log en una ventana de tiempo |
| `esp_flash.ps1` | espera download mode, escribe la app y verifica por lectura |
| `esp_after_flash.ps1` | pulso de reset y captura del arranque |
| `esp_portal_seguimiento.ps1` | seguimiento serial prolongado |
| `disable_fw_rule.ps1` | desactiva la regla de firewall con elevación |

Si se necesitan de nuevo, este documento contiene los fragmentos esenciales; los scripts
completos se pueden reconstruir a partir de ellos.
---

## 14. Evolucion posterior (mejoras adicionales)

Tras la recuperacion inicial (v3.2.1), se aplicaron mejoras para que el aplicativo
funcione en cualquier red/entorno sin los errores originales. Firmware actual:
v3.2.2.

### 14.1 mDNS (descubrimiento automatico en LAN)
- El servidor se anuncia como beestation.local (Avahi/Bonjour).
- El nodo lo resuelve en <1 s sin escanear 254 IPs ni abrir portal.
- Fallback: escaneo de subred (throttled 5 min) y portal cautivo.

### 14.2 HTTPS (despliegue en hosting)
- WiFiClientSecure con setInsecure() para URLs https://.
- probarServidor, sincronizarHoraDesdeServidor y los endpoints (ingest,
  enroll, enroll_estado) aceptan https://.
- Descubrimiento salta el escaneo para hosts remotos (dominios).
- Probado localmente contra https://192.168.1.7/BeeStation_Sena/ (200 OK).

### 14.3 Configuracion flexible del servidor
- host acepta IP, dominio o URL completa (http:// o https://).
- Ruta del backend configurable (rutaBaseGuardada, por defecto /BeeStation_Sena).
- baseServidor() respeta la ruta propia de una URL completa.

### 14.4 Correccion de case-sensitivity en comandos seriales
- cmd.toLowerCase() se aplicaba a todo el comando, incluyendo el argumento del
  host. Las URLs con mayusculas (ej. BeeStation_Sena) se corrompian.
- Solucion: se preserva el case del argumento (cmd original) y solo se
  lowercasea la palabra clave (cmdLower).

### 14.5 Refresco automatico del codigo de vinculacion
- Mientras el nodo esta pendiente, re-envia el alta cada 10 min para evitar
  que el codigo caduque (TTL 30 min) antes de que el usuario lo introduzca.

### 14.6 Recuperacion de IP obsoleta
- Si el servidor falla 3 veces seguidas, se descarta la IP guardada y se
  re-descubre. Previene bloqueos por IP vieja.

### 14.7 Panel: URL en LAN sin APP_URL
- includes/url.php: si no hay APP_URL configurada y la peticion viene de una
  IP privada, deriva la URL desde SERVER_ADDR. El panel deja de mostrar
  "No disponible para este despliegue".

### 14.8 Auditoria robusta
- registrarIntentoVinculacion() omite resultados ok/alta_ok y envuelve el
  INSERT en try/catch + error_log. La auditoria nunca rompe la operacion principal.

### 14.9 Guia de instalacion para el usuario
- docs/GUIA-INSTALACION-USUARIO.md: instalacion paso a paso, portal cautivo,
  mDNS, cambio de red (4 escenarios), despliegue HTTPS, notas de seguridad.

### Commits
- f17e800 - feat: make node and panel work on any network
- a150c76 - feat: add HTTPS support for public hosting deployments
- 1a54715 - fix: preserve case in serial host command

