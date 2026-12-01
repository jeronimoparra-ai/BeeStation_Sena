# BeeStation — Guía de instalación para el usuario final

Guía corta para poner en marcha el sistema en cualquier red/entorno.
Para el caso completo de recuperación del ESP32 ver `docs/RECUPERACION-ESP32-CASO.md`.

## 1. Servidor (PC o hosting)

1. Copiar la carpeta de la app (contenido del ZIP) al servidor web (Apache/Nginx + PHP 8+).
2. Crear la base de datos y ejecutar `database/schema.sql` (instalación limpia).
3. Crear el primer usuario:
   ```
   php tools/crear-usuario-inicial.php
   ```
4. (Opcional) Crear `config/db.local.php` con `APP_URL` si el servidor es público.
   En redes privadas (LAN) el panel deriva la URL automáticamente.

## 2. Nodo ESP32 (hardware)

### Primera vez / red nueva
1. Alimentar el nodo (USB o batería). Si no hay Wi-Fi guardado, entra solo en
   **portal cautivo**:
   - Red Wi-Fi del nodo: `BeeStation_XXXX` (contraseña `beeXXXX`, últimos 4 hex de la MAC).
   - Abrir `http://192.168.4.1` y configurar:
     - SSID y contraseña de tu red Wi-Fi.
     - Host del servidor: IP (ej. `192.168.1.7`), dominio o URL completa
       (ej. `https://midominio.com/BeeStation_Sena`).
2. **Opción automática (mDNS):** si el servidor anuncia `beestation.local`
   (Avahi en Linux, Bonjour en Windows/macOS), el nodo lo encuentra solo en
   menos de 1 segundo, sin portal ni IP manual. Solo enciende ambas cosas.
3. Alternativa por monitor serie (Arduino IDE, 115200 baud):
   ```
   host 192.168.1.7
   ```

### Funcionamiento normal
- El nodo arranca, se conecta al Wi-Fi guardado y al servidor.
- Envía telemetría firmada (ECDSA) cada 30 s.
- Si cambia la red o el servidor, repetir el paso del portal o del comando `host`.

## 3. Enrolamiento (primera vez)

1. Al arrancar, el nodo se registra y muestra un **código de vinculación**
   (ej. `X2LG-4KFL`) en el monitor serie.
2. En el panel web → **Dispositivos**, ingresar el código + la colmena y autorizar.
3. A partir de ahí el nodo envía datos y aparece como "conectado".

## 4. Resumen para el usuario

> "Enciende el nodo. Si no se conecta, conéctate a su Wi-Fi `BeeStation_XXXX`
> y configura tu red y la IP del servidor en `http://192.168.4.1`.
> Luego autoriza el código que aparece en el monitor serie desde el panel."

## Configurar mDNS en el servidor (opcional, recomendado)

Para que el nodo encuentre el servidor solo en la LAN:

- **Linux (Ubuntu/Debian):** `sudo apt install avahi-daemon` (se inicia solo).
- **Windows:** instalar "Bonjour Print Services" de Apple (o iTunes, que lo incluye).
- **macOS:** ya viene incluido (Bonjour).

Verificar que el servidor responde:
```
ping beestation.local
```

Si el router bloquea multicast, el nodo cae automáticamente al escaneo de subred
o al portal cautivo.
## Cambiar de red (otro entorno)

### Escenario A - Red nueva, servidor en la misma LAN
1. Enciende el nodo con bateria en la nueva ubicacion.
2. Si no se conecta al Wi-Fi guardado, crea su propia red:
   - Wi-Fi del nodo: BeeStation_XXXX (contrasena beeXXXX).
3. Conectate a esa red desde tu celular/PC.
4. Abre http://192.168.4.1 y configura:
   - SSID de la nueva red.
   - Contrasena.
   - Host del servidor (IP, dominio o URL completa).
5. Guarda. El nodo se reinicia y conecta solo.

### Escenario B - Servidor en internet (hosting, otra red)
Igual que A, pero en Host del servidor escribe la URL completa:
https://midominio.com/BeeStation_Sena

### Escenario C - Tienes USB a mano (mas rapido)
1. Conecta el ESP32 por USB.
2. Monitor Serie (115200 baud) - escribe:
   host 192.168.1.7
   o
   host https://midominio.com/BeeStation_Sena
3. Veras "Servidor fijado". Desconecta USB y usa la bateria.

### Escenario D - mDNS (automatico)
Si el servidor anuncia beestation.local (Avahi/Bonjour):
- El nodo lo encuentra solo en <1 s. Sin portal ni comando.

### Resumen visual
Cambiaste de red?
    - Servidor en la misma LAN con mDNS? -> automatico
    - Tienes USB? -> comando "host <ip>"
    - No -> Portal cautivo: Wi-Fi "BeeStation_XXXX" -> http://192.168.4.1

### Lo que NO cambia entre redes
- Identidad del nodo (ECDSA) se conserva en la NVS.
- Codigo de vinculacion sigue siendo el mismo.
- Autorizacion en el panel no se pierde.

## Despliegue en hosting (HTTPS)

Si el servidor esta en un hosting con HTTPS (ej. https://beestation.cfmasoft.com):

1. En el nodo, configura el host con la URL completa:
   ```
   host https://beestation.cfmasoft.com/BeeStation_Sena
   ```
   (o desde el portal cautivo, campo "Servidor").
2. El firmware soporta HTTPS automaticamente (WiFiClientSecure).
3. En el servidor, define APP_URL en config/db.local.php:
   ```
   define('APP_URL', 'https://beestation.cfmasoft.com/BeeStation_Sena');
   ```
4. Ejecuta database/schema.sql en la BD del hosting y crea el usuario inicial.
5. mDNS no aplica en hosting: el nodo usa el host configurado directamente.

Nota: la verificacion de certificados esta desactivada (setInsecure) por simplicidad
en IoT. Para produccion estricta, fijar la CA raiz (Let's Encrypt ISRG Root X1).
