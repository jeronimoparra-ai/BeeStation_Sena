# ACCESO_LOCAL_LAN.md — BeeStation en la LAN local (sin Internet)

**Fecha:** 2026-11-18  
**Alcance:** acceso desde el mismo equipo con nombre local y desde otros equipos de la red local. Sin Internet.

---

## 1. Qué se cambió (2026-11-18)

| Archivo / recurso | Cambio | Respaldo |
|---|---|---|
| `C:/xampp/apache/conf/extra/httpd-vhosts.conf` | Se añadió el VirtualHost `beestation.local` → `C:/xampp/htdocs/BeeStation_Sena`, con alias `beestation.localhost`. El primer vhost (`localhost` → `C:/xampp/htdocs`) se mantiene como receptor por defecto. | `httpd-vhosts.conf.bak-20261118-081509` |
| `C:/Windows/System32/drivers/etc/hosts` | Se añadió `127.0.0.1  beestation.local  # BeeStation (local, sin internet)` | `hosts.bak-20261118-081609` |
| Firewall de Windows | Regla **BeeStation (Apache) HTTP 80 LAN**: inbound TCP 80, acción Allow, perfiles Domain/Private/Public, scope `LocalSubnet`, grupo *BeeStation*. | — |
| Apache | `httpd -t` → `Syntax OK`; arranque limpio; `beestation.local` responde 200. | — |

El VirtualHost no requiere que el nombre tenga DNS externo: Apache lo resuelve por nombre y la entrada en `hosts` hace la conversión a loopback.

## 2. URLs disponibles (sin Internet)

| URL | Resuelve a | Comentario |
|---|---|---|
| `http://localhost/BeeStation_Sena/...` | loopback | Ruta clásica del XAMPP |
| `http://beestation.local/...` | loopback | Nombre local configurado |
| `http://beestation.localhost/...` | loopback | Alias; navegadores modernos lo resuelven como loopback sin tocar `hosts` |
| `http://192.168.211.86/BeeStation_Sena/...` | IP de la Wi-Fi | Acceso desde la red local (mismo vhost) |

## 3. Verificación realizada

- `http://beestation.local/landing.php`, `.../login.php` → **HTTP 200**.
- `http://beestation.localhost/landing.php` → **HTTP 200** (Chromium).
- `http://192.168.211.86/BeeStation_Sena/landing.php` → **HTTP 200**.
- La landing cargada en `http://beestation.local/` pide **un único host** (`beestation.local`) durante la carga → sin dependencia de Internet.
- 0 errores de consola, 0 respuestas 4xx en la landing, sin desbordamiento horizontal.
- `php -l` limpio y batería de pruebas `php tests/run.php` → **OK** (29 casos, 104 PASS, 0 FAIL, 1 SKIP).

## 4. Desmontar / revertir

```powershell
# 1. Eliminar la línea del hosts (respaldada en hosts.bak-*)
Remove-Item 'C:\Windows\System32\drivers\etc\hosts.bak-20261118-081609'

# 2. Eliminar la regla de firewall
Remove-NetFirewallRule -DisplayName 'BeeStation (Apache) HTTP 80 LAN'

# 3. Restaurar el VirtualHost anterior
Copy-Item 'C:\xampp\apache\conf\extra\httpd-vhosts.conf.bak-20261118-081509' 'C:\xampp\apache\conf/extra/httpd-vhosts.conf'

# 4. Reiniciar Apache
C:\xampp\apache\bin\httpd.exe -d C:/xampp/apache -k restart
```

## 5. Notas operativas

- La IP `192.168.211.86` pertenece a la interfaz Wi-Fi y es **DHCP**: si cambia, la regla de firewall (scope `LocalSubnet`) no hace falta moverla, pero las guías/URLs de red deberían actualizarse.
- El endpoint de ingesta que muestra el panel depende de la URL desde la que se entre: entrando por `beestation.local` se ve `http://127.0.0.1/api/ingest.php`; entrando por la IP de la red (`http://192.168.211.86/BeeStation_Sena/dispositivos.php`) se ve `http://192.168.211.86/BeeStation_Sena/api/ingest.php`. Para configurar el nodo ESP32, usar la IP de la red.
