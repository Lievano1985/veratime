# Coordinación backend / iOS / Android: revisión de marcajes móviles

Fecha: 22/11/2026. Estado: implementación local; requiere despliegue antes de probar contra producción. Consultar los archivos y pruebas actuales como fuente de verdad.

## Cambios del backend

1. GET /api/v1/time/me/marking-security conserva las referencias online de cinco minutos, pero solo reutiliza una si quedan más de 120 segundos. Si quedan 120 segundos o menos crea otra. No cambia ni revoca la anterior, que sirve hasta su vencimiento original.
2. POST /api/v1/time/me/time-events y POST /api/v1/time/me/time-events/sync pasan por ReceivePersonalTimeEventAction. Una falla de seguridad online (por ejemplo time_unverifiable) se conserva en la misma tabla/bandeja existente de pendientes móviles, sin crear asistencia.
3. Se conserva origen online/offline, hora original, firma, referencia pública, hash, ubicación, payload validado original y trace_id. Las referencias internas a política/dispositivo se consultan dentro de empresa, usuario y trabajador; nunca se vincula evidencia de otra empresa. Los campos declarados por el cliente se conservan como evidencia no verificada.
4. La llave de idempotencia y el hash protegen el intento. Un reintento idéntico devuelve el mismo resultado; uno con contenido distinto devuelve conflicto. Un pendiente sigue pendiente aunque después cambie la política. No se registra automáticamente como asistencia.
5. La bandeja existente en Configuración de empresa → Marcaje móvil ahora se llama Marcajes móviles pendientes de revisión y muestra el origen. RH conserva el flujo existente: revisar el motivo y, si corresponde, registrar una captura justificada desde Eventos. No se añadió aprobación automática ni una resolución remota para la app.
6. No cambia la emisión/vigencia de las autorizaciones offline, el contrato de firmas ni la obligación de conservar la evidencia. No permite marcar offline sin una autorización previa válida.

## Respuesta individual

Asistencia creada: HTTP 201 con data.id (TimeEvent). Reenvío ya registrado: HTTP 200 con data.id y meta.idempotent_replay=true.

Evidencia recibida para revisión (online u offline): HTTP 202. No significa asistencia aceptada.

```json
{
  "data": {
    "status": "pending_review",
    "client_event_id": "MISMA-LLAVE-DEL-INTENTO",
    "review_reason": "time_unverifiable",
    "error_code": "time_unverifiable",
    "retryable": false,
    "retain_local": true,
    "capture_mode": "online"
  },
  "meta": {"trace_id": "trc_EJEMPLO"}
}
```

Los campos error_code, retryable y capture_mode son aditivos en esta respuesta. El formato de rechazos de validación/idempotencia sigue siendo HTTP 422; los errores de permisos/sesión conservan sus estados existentes. No todas las respuestas 422 tienen el mismo sobre: leer errors y error cuando existan.

## Sincronización por lote

HTTP 200 no significa que todas las checadas fueron aceptadas. Revisar CADA elemento de data por client_event_id:

- accepted: asistencia creada; evento en event.
- already_registered: asistencia ya existente; no crear otra.
- pending_review: evidencia en servidor; guardar aparte y detener reintentos automáticos de ese intento. error_code contiene el motivo, retryable=false, retain_local=true.
- conflict: misma llave con otro contenido; no sobrescribir, no cambiar de llave para eludirlo. Conservar y mostrar el problema.
- rejected: rechazo terminal o recuperable según error_code/retryable. Conservar la evidencia si retain_local=true.

meta incluye contadores accepted, already_registered, pending_review, rejected y conflict. Un pendiente/conflicto no detiene el procesamiento de los demás elementos válidos. Errores estructurales del cuerpo completo se rechazan por Request: corregir el formato, no asumir recepción parcial.

## Lo que debe cambiar iOS y Android

1. Separar la cola pendiente de envío de la lista de evidencias que requieren revisión. pending_review y un rechazo terminal no deben bloquear el botón de marcar ni la sincronización de otros eventos. No presentar un intento sin aceptar como una entrada/salida confirmada.
2. Mostrar Enviado a revisión de RH y el motivo/trace_id al recibir 202 o pending_review. Conservar la captura original, pero no reenviarla automáticamente sin límite.
3. Al iniciar un nuevo marcaje online, consultar marking-security con suficiente margen. Considerar el tiempo de red y medir transcurso con reloj monotónico. server_time es la emisión de la referencia, no una garantía de la hora actual de recepción; el backend puede reutilizarla.
4. Comprobar la vigencia antes de pedir ubicación/desbloqueo y después de la firma biométrica. Si hace falta renovar durante la preparación y todavía NO se ha intentado enviar, obtener otra referencia y pedir la nueva firma correspondiente; una referencia distinta cambia la cadena firmada. No modificar bytes de una firma existente.
5. Tras intentar enviar (incluido un timeout con resultado desconocido), congelar llave y payload. Reintentar exactamente lo mismo: el servidor debe decidir si ya lo registró o si lo conserva para revisión. No cambiar hora, referencia, firma o idempotencia para forzar la aceptación de ese intento.
6. Para una acción nueva del usuario, generar otra llave y otra captura con referencia/firma vigentes. Esto no resuelve ni reemplaza silenciosamente el intento anterior. Respetar el estado de jornada confirmado por el servidor.
7. Para fallas temporales de transporte/5xx/429, aplicar reintento con espera conservando llave y contenido. Para 401 restablecer sesión; para 403 revisar permisos/vínculo. No borrar evidencia basándose solo en el código HTTP.
8. Conservar los contratos P-256 / SHA-256 / SPKI / firma DER / base64url y cadenas LF existentes; no firmar el JSON completo ni alterar los formatos de fecha y coordenadas que forman la cadena.
9. Mantener offline como flujo distinto: autorización emitida previamente, binding, política/versiones, expires_at y reloj monotónico en milisegundos. No convertir una captura online rechazada en offline ni inventar una autorización.
10. Revisar que los estados de carga UI y la cola se liberen tanto al aceptar como al enviar a revisión o rechazar. Cada intento debe poder finalizar su propio procesamiento sin detener los demás.

## Recuperar la checada antigua del iPhone

Después de desplegar backend y actualizar el cliente, enviar la captura original con su misma llave/payload/firma. Si continúa sin poder verificarse, el servidor la conservará como pending_review y RH la verá en la bandeja. No puede recuperarse automáticamente algo que solo exista en el teléfono sin que este lo envíe. No cambiar su hora por la actual ni crear una segunda asistencia para ocultar el primer intento.

## Pruebas de integración mínimas del cliente

Referencia con poco margen; Face ID/desbloqueo prolongado; expiración durante envío; 202 individual; lote mixto pendiente+válido; reintento idéntico; conflicto de contenido; timeout después de aceptar el servidor; nueva checada mientras otra está en revisión; autorización offline válida/vencida; reinicio del reloj monotónico; cambio de política; revocación del dispositivo; aislamiento entre empresas.

## Despliegue backend

Requiere la migración aditiva 2026_11_22_000000_add_online_evidence_to_mobile_marking_captures.php. Conserva la tabla y los registros anteriores; los históricos se consideran offline. Desplegar código, ejecutar php artisan migrate --force y reconstruir cachés según el procedimiento del proyecto. No ejecutar migrate:fresh ni borrar tablas. Revisar la compatibilidad de HTTP 202 en los clientes antes de la prueba coordinada.

## Archivos principales

- app/Domains/TimeRecords/Actions/ResolvePersonalMarkingSecurityAction.php
- app/Domains/TimeRecords/Actions/ReceivePersonalTimeEventAction.php
- app/Domains/TimeRecords/Actions/ReconcileOfflinePersonalTimeEventAction.php
- app/Domains/TimeRecords/Actions/SyncPersonalTimeEventsAction.php
- app/Http/Controllers/Api/V1/PersonalTimeController.php
- app/Models/MobileOfflineMarkingCapture.php
- resources/views/livewire/company-settings/index.blade.php
- tests/Feature/Api/PersonalOnlineReviewTest.php
- tests/Feature/Api/PersonalMarkingSecurityApiTest.php
- tests/Feature/Api/PersonalOfflineAuthorizationTest.php
- tests/Feature/Api/PersonalTimeOfflineSyncTest.php

## Descartar pendientes desde RH (23/11/2026)

En la misma bandeja se puede seleccionar Descartar y confirmar en el modal del sistema. El intento desaparece de los pendientes, conserva su evidencia original y guarda quién/cuándo lo descartó. Solo está permitido para administradores autorizados de esa empresa y para intentos pendientes sin asistencia creada.

No se borra la llave de idempotencia: el reenvío de un intento descartado no lo recrea ni genera asistencia. La respuesta individual es HTTP 422 con error.code=capture_dismissed_by_rh, retryable=false y retain_local=true. En sincronización devuelve status=rejected con el mismo error_code, sin impedir otros eventos del lote. Los clientes deben tratarlo como rechazo terminal de RH y conservar su copia según su flujo de revisión, sin reintentos automáticos. No se añadió un estado nuevo al contrato móvil.

Requiere la migración aditiva 2026_11_23_000000_add_dismissal_to_mobile_marking_captures.php. No ejecutar migrate:fresh.
