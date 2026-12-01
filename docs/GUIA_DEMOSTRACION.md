# GUIA_DEMOSTRACION.md — BeeStation en la feria (aplicación completa)

**Versión:** 2026-11-17 · **Recorrido:** desde la landing, con navegador **sin sesión**
**Regla de oro:** se muestra solo lo que es real hoy. Lo histórico se identifica como histórico; lo sintético, como sintético; lo no verificado (ESP32 físico), como pendiente de mesa de pruebas. Nada se simula como "en vivo".

---

## 0.1 Cuenta demo activa y dataset de demostración (actualizado 2026-11-18)

- **Cuenta demo (exhibición):** `demo@beestation.local` · usuario «Apicultor Demo» · contraseña `DemoBee2026!` (cuenta local de laboratorio de la feria; nunca es la cuenta real de producción).
- **Apiario:** `Apiario Demostración`. **Colmenas:** `Colmena Demo 01` y `Colmena Demo 02` (ambas activas; el selector de colmena del panel puede alternarlas).
- **Dataset:** telemetría generada para demostración (`tools/demo-datos.php`): 72 h de serie, muestras cada 10 min, última muestra ~45 min antes de «ahora». Todas las lecturas quedaron con `es_sintetica = 1` y `origen = 'desconocido'`.
- **Estado honesto:** el nodo se presenta como **«Sin reportar (hace ~47 min)»**; la última lectura visible es del 18/11 a las 09:10. No se simula una conexión en vivo.
- **Alerta activa:** observación acústica en banda 400–600 Hz (experimental, 468 Hz), sin interpretación diagnóstica.
- **Fuera del alcance del nodo:** IBB, EV, ΔT y H_miel no se presentan; requieren CO₂, temperatura exterior o humedad de miel que el nodo básico no mide.

### Comandos del generador

- `php tools/demo-datos.php` → (re)genera el dataset para las colmenas demo.
- `php tools/demo-datos.php --reset` → limpia lecturas, sensores, indicadores, alertas y colmenas del usuario demo, y regenera.
- Flags: `--horas=`, `--paso=`, `--fin=`, `--colmenas=`.

### Eliminación del dataset demo

- `php tools/demo-datos.php --reset` y, si se desea, la eliminación de la cuenta `demo@beestation.local`.

---

## 0. Alcance del recorrido (rutas reales)

| Paso | Ruta | Sección |
|---|---|---|
| 1 | `landing.php` | Portada pública (hero, ¿qué es?, CTA a login/registro) |
| 2 | `login.php` | Acceso con cuenta de la feria |
| 3 | `dashboard.php` | Dashboard / monitoreo (tarjetas, histórico, alertas rápidas) |
| 4 | `dispositivos.php` | Gestión de **apiarios y colmenas** + nodos ESP32 |
| 5 | `seleccionar_colmena.php` | Selección de colmena activa |
| 6 | `conectar_dispositivo.php` | Enrolamiento del nodo ESP32 (paso a paso) |
| 7 | `sensores.php` | Inventario de sensores y estado de calibración |
| 8 | `peso.php` / `acustica.php` | Gráficas e históricos (peso 30 d; acústica 6 h / selector) |
| 9 | `centro-alertas.php` | Alertas y observaciones |
| 10 | `importar-microsd.php` | Importación manual del CSV de la microSD |
| 11 | `informe.php` | Informe imprimible (botón "Descargar PDF" = impresión A4) |
| 12 | `insights.php` | **BeeStation Insights** (análisis automático explicable) |

Otras rutas reales: `index.php` → redirige a `landing.php`; `registro.php` → alta de cuenta; `energia.php` → placeholder honesto "no disponible en el nodo actual" (fuera del menú); `acustica.php`, `informe.php`, etc.

---

## 1. Preparación previa (checklist técnico, 15 minutos antes)

1. **XAMPP arrancado**: Apache + MySQL (`ss -ltn | grep -E ':(80|443|3306)'`); `/opt/lampp/htdocs/BeeStation_Sena/` desplegado con la versión del commit actual (incluye Insights).
2. **MariaDB/MySQL**: `beestation_local_test` disponible (o la BD de la feria que corresponda); login de prueba funcional (`admin@local.test` en entorno de pruebas).
3. **Navegador de demostración**: ventana limpia, **sin sesión iniciada**, zoom ~110-125 %, pantalla proyectada. Nunca credenciales a la vista.
4. **ESP32**: si el nodo físico está en la mesa y verificado ese día, listo para enrolar; si no, el recorrido continúa igual y se declara "sin transmisión en vivo".
5. **microSD del nodo** y portátil con lector (o el CSV de demostración `/tmp/opencode/demo_sintetico.csv`, **etiquetado sintético**).
6. **Insights en modo normal** (no en modo exposición salvo proyección); modo exposición activable con el botón superior derecho o `?modo=presentacion` para evidencia proyectada de grandes dimensiones.
7. Cuenta regresiva del guion en la mesa (10-15 minutos).

---

## 2. Guion de 10-15 minutos

### Paso 1 — Landing pública sin sesión (1 min)
Abrir `http://localhost/BeeStation_Sena/` (redirige a `landing.php`).

- Qué decir: *"BeeStation monitorea colmenas con un nodo propio: temperatura, humedad, presión, peso y actividad acústica. Este panel funciona en la red del apiario, sin Internet."*
- Mostrar: hero, propuesta de valor, enlace a **Iniciar sesión** / **Regístrate**. Nada interactivo aún.

### Paso 2 — Login con la cuenta de exhibición (30 s)
`login.php`. Ingresar la cuenta de la feria.

- Qué decir: *"El acceso es con sesión y contraseña; cada apicultor solo ve sus colmenas."*
- **Nunca** proyectar la contraseña; escribirla con el teclado a la vista de forma normal (fallar una vez a propósito NO).

### Paso 3 — Dashboard / monitoreo (2 min)
`dashboard.php`.

- Qué decir: *"Resumen de la colmena activa: temperatura, humedad, peso y acústica al último dato; alertas; revisión pendiente. El HX711 sin calibrar muestra unidades del conversor, no kilogramos verificados."*
- Mostrar: tarjetas con insignias de **"Dato antiguo"** si el nodo no transmite, aviso "Sin reportar (hace N días)", selector de periodo (24 h / 7 días / 30 días) y la gráfica de temperatura 7 días renderizada.
- **Honesto si toca**: "La última lectura es de hace 3 días — el nodo está apagado; esto es un histórico, no un latido en vivo."

### Paso 4 — Apiarios y colmenas (1½ min)
`dispositivos.php` → "Dispositivos y Nodos".

- Qué decir: *"El apicultor crea aquí sus apiarios y colmenas; cada nodo pertenece a una colmena."*
- Mostrar: lista de apiarios/colmenas; formulario de alta (sin enviar nada en la feria); colmena activa (`seleccionar_colmena.php` si hace falta cambiar).
- Si hay que **crear**: usa nombres reales de la finca, evita fechas crípticas.

### Paso 5 — Conectar / enrolar el ESP32 (1½ min, opcional si hay hardware)
`conectar_dispositivo.php`.

- Qué decir: *"El nodo se enrola con un código de vinculación de un solo uso y firma ECDSA; no hay tokens compartidos."*
- Si el nodo físico está presente y verificado: mostrarlo encendido, pedir el código, enrolar.
- **Si el nodo no está o no arranca**: *"El nodo no está en esta mesa; continuamos con los datos históricos registrados. No voy a simular una conexión que no existe."*

### Paso 6 — Sensores e inventario (1 min)
`sensores.php`.

- Qué decir: *"Inventario del nodo: BME280, HX711, MAX4466, BH1750. Estado por sensor: en línea, sin señal, sin calibrar."*
- Mostrar: tabla de sensores, estado de calibración del peso (sin calibrar ⇒ no se expresan kg), enlace al inventario.

### Paso 7 — Peso y acústica (históricos) (2 min)
`peso.php` y `acustica.php`.

- Peso: gráfica de **30 días** con promedio diario; "la hora corresponde a la última muestra válida del día". Dato antiguo = etiqueta clara.
- Acústica: señal **experimental** de 400–600 Hz; **no** confirma ni descarta enjambrazón; ninguna alerta diagnóstico.
- Qué decir: *"Aquí se ve cuándo hay que ir al apiario — nunca qué hay que hacer dentro de él; eso lo decide la persona."*

### Paso 8 — Alertas (30 s)
`centro-alertas.php`.

- Qué decir: *"Las alertas de hoy son observaciones técnicas (sin datos, salto de peso, cobertura), no diagnósticos sanitarios."*

### Paso 9 — Importación offline microSD (1½ min)
`importar-microsd.php`.

- Qué decir: *"Sin cobertura o sin energía, el nodo guarda en su microSD; de vuelta en el apiario se importa el CSV por el mismo camino que usa producción."*
- **Demo en vivo con CSV sintético**: subir `/tmp/opencode/demo_sintetico.csv` → resultado: **0 filas nuevas, 2586 duplicadas, lote_nuevo=false** (idempotencia demostrada).
- Qué resaltar: `origen='microsd'` y `es_sintetica=1` quedan marcados; los datos sintéticos **nunca** se presentan como mediciones reales.

### Paso 10 — Informe imprimible (1 min)
`informe.php`.

- Qué decir: *"Informe de la colmena con impresión A4 nativa del navegador — sin librerías externas."*
- Mostrar: secciones (resumen, última lectura por variable, evolución, alertas) y el botón **Descargar PDF** (usa `window.print()`).

### Paso 11 — BeeStation Insights (2-3 min) ⭐
`insights.php` → periodo **7 días** → **Generar análisis**.

- Qué decir:
  1. *"Primero calidad: cobertura, duplicados, procedencia — ¿podemos confiar en los datos?"*
  2. *"Luego indicadores y eventos: variaciones de peso, datos sintéticos, monitoreo detenido."*
  3. *"Las recomendaciones son multicausales, con fuente citada (PMC5965838, revisiones 2025, guías ICA) y nivel de evidencia; el sistema se **abstiene** donde faltan datos o herramientas."*
  4. *"Ninguna fuente valida este software; no está aprobado por el ICA; no diagnostica sanidad ni enjambrazón; el peso sin calibrar son unidades del conversor."*
- Mostrar: resumen, eventos, recomendaciones (REC-CALIB-01, REC-PESO-01, REC-INTERR-01, REC-DATOS-01), abstenciones, explicación técnica con fórmulas y fuentes.

---

## 3. Online vs histórico vs sintético (tabla de referencia)

| Señal | Qué significa | Dónde se ve |
|---|---|---|
| **En vivo** | Nodo transmitió hace < 5 min | Píldora "ESP32 en línea", hora reciente en tarjetas |
| **Histórico** | Datos guardados, sin transmisión actual | "Sin reportar (hace N días)", insignia **Dato antiguo** |
| **Sintético** | Datos de demostración generados para pruebas | Insights: "Datos sintéticos de demostración"; `es_sintetica=1`; banner de modo exposición |
| **microSD recuperada** | Importada sin conexión del nodo | "Registros recuperados desde microSD" + lote `MICROSD_MANUAL` |

---

## 4. Contingencia ante fallos (no improvisar)

| Fallo | Respuesta |
|---|---|
| Sin Internet en el puesto | **Nada cambia**: panel, Insights y assets son locales |
| Nodo físico no disponible | Presentar datos históricos declarados como tales; no simular en vivo |
| XAMPP caído | `sudo /opt/lampp/lampp start`; `curl http://localhost/BeeStation_Sena/api/ping.php` debe devolver `ok` |
| "No hay colmena activa" | Entrar como admin de la feria; seleccionar colmena en `dispositivos.php` |
| Login rechaza la cuenta | NO crear cuenta en vivo; usar la cuenta del puesto validada previamente |
| Base de datos inaccesible | Revisar `beestation_local_test` con `/opt/lampp/bin/mysql`; nunca recrear esquema en vivo |
| Pantalla congelada / gráfica vacía | "Ampliar periodo a 7 días"; si sigue vacío, mostrar `insights.php` (análisis completo) |
| Alguien pregunta por "detección de enjambrazón" | "Señal experimental no validada; confirmación presencial. Nunca un diagnóstico." |
| "¿Está aprobado por el ICA?" | "No. El ICA certifica predios en BPAP; BeeStation apoya registros, no certifica ni aprueba." |

---

## 5. Verificación post-recorrido (checklist)

- [ ] Todas las rutas del recorrido responden 200 con sesión (y 302→login sin sesión).
- [ ] Landing carga **sin Internet** (todos los assets locales).
- [ ] Insights genera análisis con datos del puesto.
- [ ] Importación microSD idempotente demostrada.
- [ ] Consola del navegador sin errores en Dashboard/Acústica/Peso (js/historico-graficas.js corregido).
- [ ] Modo exposición muestra banner honesto (histórico/sintético).
- [ ] Ningún dato sintético presentado como real; ningún diagnóstico sanitario afirmado.

---

## 6. Prohibido en la feria

- Proyecciones con credenciales (correo/clave/BD) o archivos `.env`/`config`.
- Activar o desplegar nada en Hostinger ni cambiar registros DNS.
- "Probar" en vivo funcionalidades no verificadas (ESP32 físico, IA generativa real, calibración de pesaje).
- Borrar o alterar datos/tablas de la base de la feria; borrar lotes importados.
- Cambiar código en el puesto: los cambios van a la rama, se verifican y se despliegan antes, no durante.
