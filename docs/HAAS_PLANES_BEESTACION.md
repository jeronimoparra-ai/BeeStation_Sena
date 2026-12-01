# Planes BeeStation (HaaS) — diseño, alcance verificado y análisis de costos

**Fecha:** 2026-11-17
**Estado:** sección implementada en local; precios y condiciones **preliminares**
**Archivos de la sección:** `landing.php`, `assets/css/landing.css`, `assets/img/planes/*.webp`
**Fuentes de las fotografías:** `docs/HAAS_FUENTES_IMAGENES.md`

> Este documento separa tres cosas que no deben mezclarse:
> 1. lo que el sistema **ya hace y está verificado**;
> 2. lo que es una **propuesta comercial** (precios, cupos, acompañamiento);
> 3. los **supuestos de costo** que todavía deben validarse con proveedores y
>    con apiarios reales.

---

## 1. Resumen de la oferta propuesta

| Plan | Público | Precio preliminar | Capacidad contemplada |
|---|---|---|---|
| Semilla | Apiario que inicia | $48.000 COP/colmena/mes | 1 a 5 colmenas |
| Colmenar | Apiario en crecimiento | $42.000 COP/colmena/mes | 6 a 25 colmenas |
| Asociación | Varios apiarios coordinados | desde $35.000 COP/colmena/mes | 26 colmenas o más |
| Investigación y Academia | Proyectos académicos | $38.000 COP/colmena/mes | Proyectos académicos |

Los valores son **propuestas**, no tarifas definitivas. No incluyen IVA ni
impuestos; no hay pagos ni suscripciones habilitados en esta versión.

---

## 2. Capacidades verificadas que respaldan los planes

### 2.1 Nodo de monitoreo

El firmware actual del nodo mide seis variables:

| Variable | Componente | Estado |
|---|---|---|
| Temperatura | BME280 | Verificado en firmware |
| Humedad relativa | BME280 | Verificado en firmware |
| Presión atmosférica | BME280 | Verificado en firmware |
| Luminosidad | BH1750 | Verificado en firmware |
| Peso | HX711 + celda de carga | Verificado en firmware |
| Actividad sonora | MAX4466 (micrófono analógico) | Verificado en firmware |

### 2.2 Aplicación web

Módulos y funciones comprobados en la instalación local:

- Panel de resumen, estado de conexión del nodo y colmena activa.
- Gestión de dispositivos, sensores y vinculación de nodos.
- Lecturas históricas y consulta por periodos.
- Modo Científico (análisis) y microclima.
- Vista acústica y vista de peso.
- Centro de alertas.
- Informe imprimible; el «PDF» se genera con la impresión del navegador.
- Exportación CSV de microclima, con valores crudos y marcas de datos sintéticos.
- Importación de registros desde microSD (CSV).
- Etiquetado de datos reales (`es_sintetica = 0`) y sintéticos (`es_sintetica = 1`).
- Funcionamiento en red local, con recursos locales y sin depender de Internet.
- Cuenta demo con dataset sintético (`demo@beestation.local`, ver `docs/GUIA_DEMOSTRACION.md`).

### 2.3 Capacidades que NO se anuncian

Para no vender algo que el sistema no puede sostener hoy:

- Detección **certificada** de enjambrazón o de estados sanitarios.
- Medición exacta de producción de miel.
- Energía solar, batería o monitoreo de energía: el módulo de energía está
  deshabilitado y el nodo actual no tiene INA219 ni panel solar.
- Medición de CO₂.
- Uso de MAX9814: el nodo usa **MAX4466**.
- Indicadores experimentales presentados como diagnósticos validados.
- Roles de usuario: el esquema no tiene tabla de roles ni columna `id_rol`.
- Reportes consolidados automáticos de varios apiarios: no están verificados.
- Pagos, suscripciones o cobros automáticos.

Las fotografías de la sección son de referencia y **no** representan
instalaciones reales de BeeStation. La landing no muestra avisos ni etiquetas
sobre las imágenes; la acreditación y la licencia están registradas en
`docs/HAAS_FUENTES_IMAGENES.md`.

---

## 3. Implementación de la sección

### 3.1 Comportamiento

- Cuatro tarjetas con fotografía 4:3, nombre, descripción, precio, capacidad,
  cuatro funcionalidades verificadas, beneficio y acción.
- La acción «Conocer el plan» usa `<details>`/`<summary>` nativo:
  - funciona sin JavaScript;
  - es accesible con teclado (Enter/Espacio);
  - muestra ideal para quién es el plan, extras, condiciones y contacto;
  - no abre pagos ni formularios.
- Las tarjetas mantienen alturas iguales cuando están cerradas. Al abrir un
  detalle, las hermanas conservan su altura natural mediante
  `.bs-planes__grid:has(.bs-plan__details[open])`.

### 3.2 Canal comercial (datos ficticios de demostración)

> **Importante:** el correo y el WhatsApp que aparecen en la landing son
> **ficticios**, creados para que la sección se vea y se comporte como una oferta
> real durante la feria. **No deben publicarse así.** Antes de exponer la landing
> fuera del entorno de demostración hay que reemplazarlos por datos reales.

Los datos están en un único arreglo `$canalComercial` al inicio de la sección:

| Campo | Valor de demostración | Naturaleza |
|---|---|---|
| Correo | `comercial@beestation.co` | Ficticio, buzón no verificado |
| WhatsApp visible | `+57 300 000 0000` | Ficticio, numeración no asignada |
| Horario | Lunes a viernes · 8:00 a 17:00 | Supuesto de operación |
| Ubicación | El Bagre, Antioquia | Dato público del proyecto (sin dirección) |

Qué hace el canal:

- En cada tarjeta, el detalle abierto ofrece **«Solicitar información»**
  (`mailto:` con asunto y cuerpo ya redactados para ese plan) y
  **«Escribir por WhatsApp»** (`wa.me` con mensaje precargado).
- Al final de la sección hay un bloque de contacto con correo, WhatsApp,
  horario y ubicación, más los botones **«Solicitar propuesta»** y
  **«Escribir por WhatsApp»**.
- No hay formularios, captación de datos ni backend: solo enlaces de correo y
  WhatsApp que abren la aplicación del visitante.
- La landing sigue sin hacer peticiones externas al cargar; los dominios
  externos solo se tocan cuando el visitante pulsa el enlace.

El número usa la forma `000 0000` a propósito: se ve como una línea de atención
pero no puede pertenecer a nadie, de modo que un clic accidental no contacta a
un tercero. El correo sí podría rebotar o llegar a un buzón ajeno si el dominio
existe fuera del proyecto; por eso se marca aquí como dato de demostración.

### 3.2 Responsive

Probado en navegador real (Playwright/Chromium) en:

| Viewport | Columnas | Desbordamiento horizontal | Imágenes cargadas |
|---|---|---|---|
| 1920 × 1080 | 4 | No | 4/4 |
| 1366 × 900 | 4 | No | 4/4 |
| 1024 × 768 | 2 | No | 4/4 |
| 768 × 1024 | 2 | No | 4/4 |
| 390 × 844 | 1 | No | 4/4 |

Verificaciones adicionales:

- 0 errores de consola y 0 errores PHP en la carga.
- Navegación por teclado: foco visible y apertura con Enter.
- Sin peticiones a dominios externos: todos los recursos son `localhost`.
- Imágenes con `width`, `height`, `loading="lazy"` y `decoding="async"`.

### 3.3 Rendimiento de las imágenes

| Archivo | Dimensiones | Peso |
|---|---|---|
| `plan-semilla.webp` | 960 × 720 | 149.680 B (~146 KB) |
| `plan-colmenar.webp` | 960 × 720 | 177.880 B (~174 KB) |
| `plan-asociacion.webp` | 900 × 675 | 195.554 B (~191 KB) |
| `plan-investigacion.webp` | 960 × 720 | 96.012 B (~94 KB) |

Total: **619.126 B (~605 KB)** para las cuatro fotografías, todas por debajo de
200 KB. Se sirven localmente en WebP. La sección no añade JavaScript.

### 3.4 Capturas

En `docs/capturas-planes/`:

- `planes-1920x1080.png`, `planes-1366x900.png`, `planes-1024x768.png`,
  `planes-768x1024.png`, `planes-390x844.png` (viewport con navegación).
- `planes-full-*.png` (sección completa).
- `planes-detalle-1366x900.png` (detalle abierto).

---

## 4. Supuestos del análisis de costos

**Todos los valores están en COP y son hipótesis de trabajo.** No son cotizaciones
ni precios de proveedores. Deben validarse antes de publicar tarifas definitivas.

| # | Supuesto | Valor usado | Estado |
|---|---|---|---|
| A1 | Costo de materiales por nodo (ESP32, BME280, BH1750, HX711, celda, MAX4466, fuente, carcasa, cableado) | $450.000 | Por cotizar (rango 380.000–520.000) |
| A2 | Densidad de nodos | 1 nodo por cada 5 colmenas | Por validar en campo |
| A3 | Amortización del hardware | 36 meses, sin valor residual | Supuesto financiero |
| A4 | Instalación y puesta en marcha | 4 h × $35.000 = $140.000 por nodo, **cobro único aparte** | Por validar |
| A5 | Logística de instalación | $80.000 por visita | Por validar |
| A6 | Soporte mensual | Semilla 1,5 h; Colmenar 2 h; Asociación 6 h; Investigación 4 h | Supuesto de operación |
| A7 | Tarifa de soporte | $40.000/h general; $50.000/h especializado | Supuesto |
| A8 | Hospedaje y energía | $35.000 / $50.000 / $80.000 / $50.000 según plan | Servidor local compartido |
| A9 | Conectividad | LAN/Wi-Fi provista por el apiario: $0 | Si es celular, sumar |
| A10 | Conectividad celular (opcional) | +$45.000 por nodo/mes | No incluida |
| A11 | Pasarela de pagos | 3,0 % de los ingresos | Si se habilita |
| A12 | Administración | 8 % de los ingresos | Supuesto |
| A13 | Garantía y contingencia | 3 % de los ingresos | Supuesto |
| A14 | Impuestos | No incluidos (verificar IVA y retenciones) | Pendiente |
| A15 | Escenario | Estado estable, sin churn y con hardware ya amortizado | Simplificación |

**Fórmula mensual:**

```
Margen = Ingresos
       − (hardware del nodo / 36 meses)
       − soporte
       − hospedaje y energía
       − pasarela (3 %)
       − administración (8 %)
       − garantía (3 %)
```

La instalación ($140.000 + logística) se cobra aparte; si se «regala», consume el
margen de varios meses.

---

## 5. Escenarios ilustrativos

| Concepto | Semilla | Colmenar | Asociación | Investigación |
|---|---:|---:|---:|---:|
| Colmenas | 3 | 12 | 50 | 8 |
| Nodos | 1 | 3 | 10 | 2 |
| Precio/colmena/mes | $48.000 | $42.000 | $35.000 | $38.000 |
| **Ingresos** | **$144.000** | **$504.000** | **$1.750.000** | **$304.000** |
| Hardware amortizado | $12.500 | $37.500 | $125.000 | $25.000 |
| Soporte | $60.000 | $80.000 | $240.000 | $200.000 |
| Hospedaje/energía | $35.000 | $50.000 | $80.000 | $50.000 |
| Pasarela (3 %) | $4.320 | $15.120 | $52.500 | $9.120 |
| Administración (8 %) | $11.520 | $40.320 | $140.000 | $24.320 |
| Garantía (3 %) | $4.320 | $15.120 | $52.500 | $9.120 |
| **Costos** | **$127.660** | **$238.060** | **$690.000** | **$317.560** |
| **Margen** | **$16.340** | **$265.940** | **$1.060.000** | **−$13.560** |
| **Margen %** | **11,3 %** | **52,8 %** | **60,6 %** | **−4,5 %** |

### Lectura

- **Semilla** queda cerca del punto de equilibrio con 3 colmenas. Con 1 colmena
  el margen es negativo; con 5 colmenas ronda el 41 %. Conviene exigir un mínimo
  de 3–5 colmenas o un pago de instalación.
- **Colmenar** es el plan con mejor relación esfuerzo/margen en el escenario
  propuesto.
- **Asociación** aprovecha economías de escala, siempre que el soporte no crezca
  más rápido que las colmenas.
- **Investigación** a $38.000/colmena no cubre el acompañamiento metodológico con
  8 colmenas. Opciones: mínimo de 10–12 colmenas, tarifa por proyecto o cobro
  separado de horas de investigación.

### Sensibilidad rápida

| Caso | Ingresos | Costos | Margen |
|---|---:|---:|---:|
| Semilla, 1 colmena | $48.000 | ~$114.220 | −$66.220 |
| Semilla, 5 colmenas | $240.000 | ~$141.100 | +$98.900 |
| Investigación, 12 colmenas / 3 nodos | $456.000 | ~$351.340 | +$104.660 |
| Asociación, 26 colmenas / 6 nodos | $910.000 | ~$522.400 | +$387.600 |

Punto de equilibrio de Semilla con los supuestos: **≈ 3 colmenas**
($48.000 × 3 = $144.000 frente a ~$127.660 de costo).

---

## 6. Decisiones pendientes antes de publicar tarifas definitivas

1. **Canal comercial real:** la landing ya tiene el bloque de contacto, pero con
   datos ficticios de demostración (`comercial@beestation.co` y
   `+57 300 000 0000`). Reemplazarlos en `$canalComercial` por un buzón y una
   línea reales antes de publicar fuera del entorno de feria.
2. **Modelo HaaS:** ¿el hardware se arrienda, se vende o se entrega en comodato?
   ¿Quién lo recupera si termina el servicio?
3. **Instalación:** precio único, logística y cobertura (El Bagre y municipios
   cercanos).
4. **Conectividad:** requisito mínimo de Wi-Fi en el apiario; costo de la opción
   celular.
5. **Soporte:** horario, tiempo de respuesta y alcance (remoto o visita).
6. **Contrato:** plazo mínimo, cancelación, garantía y reposición de equipos.
7. **Datos:** propiedad, exportación, conservación, eliminación y tratamiento de
   datos personales.
8. **Facturación e impuestos:** IVA, retenciones y factura electrónica.
9. **Validación de precios:** probar con 3–5 apiarios reales y medir tiempos de
   soporte.
10. **Piloto:** 2 apiarios durante 8–12 semanas para ajustar A1, A2 y A6 con
    datos medidos.
11. **Revisión legal de afirmaciones:** mantener fuera enjambrazón certificada,
    producción exacta, energía solar y CO₂.
12. **Accesibilidad y contenido:** revisar contraste, textos y foco con usuarios
    reales.

---

## 7. Riesgos identificados

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Costo real del nodo mayor a $450.000 | Margen bajo en Semilla | Cotizar 3 proveedores y ajustar precio o mínimo |
| Soporte mayor a 2 h/mes por cuenta | Erosiona Colmenar y Semilla | Medir horas en piloto; kit de autoservicio |
| Conectividad inestable en el apiario | Datos incompletos | Modo offline, microSD y expectativas claras |
| Instalaciones dispersas | Costo logístico | Zonas de cobertura y visitas agrupadas |
| Expectativas sobre diagnósticos | Riesgo reputacional | Lenguaje de «indicadores» y nota técnica visible |
| Dependencia de una sola persona | Continuidad | Documentación y repuestos |
| Impuestos no contemplados | Precio final incorrecto | Revisión contable antes de publicar |

---

## 8. Criterios de aceptación de esta fase

- [x] Cuatro tarjetas con fotografía real, licencia verificada y archivo local.
- [x] Precio, capacidad, funcionalidades verificadas y beneficio visibles.
- [x] Acción «Conocer el plan» funcional sin JavaScript y con teclado.
- [x] Sin pagos ni formularios de captación de datos.
- [x] Canal comercial visible (correo, WhatsApp, horario) con datos de
      demostración identificados en la documentación.
- [x] Nota visible de precios preliminares; sin avisos sobre las fotografías.
- [x] Sin desbordamiento horizontal en 1920, 1366, 1024, 768 y 390.
- [x] Imágenes por debajo de 200 KB y con dimensiones declaradas.
- [x] Landing sin peticiones externas al cargar; funciona en local.
- [x] Login, registro y dashboard sin cambios funcionales.
- [ ] Reemplazar el correo y el WhatsApp ficticios por los datos reales.
- [ ] Validar costos y condiciones antes de considerar la oferta definitiva.
