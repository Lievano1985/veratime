# Propuesta de conservación y registro de proveedores de Vera

Versión de trabajo del 26 de noviembre de 2026. El propietario aprobó los criterios y plazos propuestos durante la conversación. Sigue pendiente la implementación operativa y la validación de las condiciones de cada categoría. Este documento no activa borrado ni configura copias de seguridad.

## Conservación propuesta

No existe un plazo universal para todos los datos. El artículo 804 de la LFT exige conservar controles de asistencia del último año y durante un año después de terminar la relación laboral. Otras obligaciones y controversias pueden justificar una conservación mayor. La empresa debe documentarlas. Fuente oficial consultada https://www.diputados.gob.mx/LeyesBiblio/pdf/LFT.pdf.

| Datos | Propuesta inicial para decidir con cada empresa | Condiciones antes de aplicarla |
| --- | --- | --- |
| Eventos de asistencia, correcciones y reportes | Ventana operativa de 24 meses. Al terminar una relación laboral, conservar al menos los controles del último año durante un año después de la baja. | La ventana nunca puede recortar una retención legal o suspensión por litigio. Revisar obligaciones adicionales si los documentos sirven de soporte fiscal o de seguridad social. |
| Ficha de trabajador y relación laboral | Mientras sea necesaria para el servicio y para interpretar la evidencia conservada. Bloquear datos que ya no deban usarse operativamente. | Revisar dependencias históricas antes de eliminar identificadores. |
| Coordenadas precisas y evidencia firmada | Revisión de necesidad a los 90 días. Conservar más tiempo solo con finalidad y plazo documentados. | Las coordenadas pueden formar parte de un contenido firmado. Definir cómo preservar la verificabilidad antes de transformar o suprimir esa evidencia. |
| Checadas sin vínculo o estado reconocido | Revisión por la empresa a los 90 días. | El cierre debe decidirse y documentarse; una checada potencialmente laboral puede requerir conservación mayor. |
| Solicitudes de soporte | 12 meses desde el cierre. | Ampliar solo ante reclamación o necesidad documentada. Reducir adjuntos con datos personales al cerrar el caso cuando proceda. |
| Prospectos de demostración | 6 meses desde el último contacto útil. | Si pasan a clientes, conservar solo lo necesario para la nueva relación. |
| Registro técnico general | Objetivo inicial de 30 días, con extensión excepcional documentada para incidentes. | Inventariar registros de Laravel, Apache/cPanel, correo y proveedores. El código actual usa su propia configuración. |
| Diagnóstico ADMS | Conservar la rotación existente de 7 archivos diarios. | Es un límite de archivos, no una garantía de borrado cronológico. Verificar rotación efectiva y respaldos. |
| Respaldos | Objetivo inicial de ventana de 30 días para copias gestionadas por Vera. | Confirmar servicio contratado, pruebas de restauración y periodo real del proveedor. Ante restauración, reaplicar eliminaciones pendientes. |
| Baja de empresa | Proponer 30 días para devolución/exportación y luego una revisión de supresión o bloqueo. | Definir formatos, acceso, costos acordados, responsabilidades y excepciones. El término del servicio no elimina obligaciones de conservación. |

Estos números son una propuesta de operación, no una afirmación de que la ley exige exactamente esos plazos ni de que el software ya los aplica. Aprobar matriz, automatizar donde corresponda y probar antes de incorporarlos como compromisos públicos.

## Registro de proveedores para completar

Capturas aportadas por el propietario confirman GoDaddy Web Hosting Ultimate, 75 GB, cPanel y paquete interno Ultimate1. El panel identifica el servidor p3plzcpnl509320 y la IP compartida 148.72.56.122. Estos datos sirven para consultar al proveedor; no acreditan el país físico del servidor ni de los respaldos. Siguen pendientes región, entidad de facturación y condiciones del respaldo contratado.

| Proveedor o recurso | Uso y datos previstos | Verificación pendiente |
| --- | --- | --- |
| GoDaddy | Alojamiento web, base de datos y registros de acceso según el plan. | Entidad de la factura, titular de cuenta, plan, región física del servidor y respaldos, DPA vigente, subencargados, retención y eliminación del plan contratado. |
| Brevo | Correo transaccional, destinatario y contenido de mensajes efectivamente enviados. | Confirmar uso activo, entidad contratada, DPA, datos enviados, retención del historial y subencargados. |
| Google Fonts | Solicitudes de fuentes desde la página pública. | Evaluar alojar las fuentes localmente. Si continúa, describir la solicitud externa y revisar las condiciones aplicables. |
| Apple y Google | Distribución de apps y servicios del sistema operativo según las funciones usadas. | Inventariar SDK, informes de fallos, notificaciones, analítica, identificadores y servicios realmente habilitados por plataforma. |
| Otros correos, monitoreo y respaldos | Según el inventario real. | Confirmar su existencia y contratos antes de declarar el inventario cerrado. |

GoDaddy publica su DPA en https://www.godaddy.com/en/legal/agreements/data-processing-addendum. La entidad contratante y el alcance deben verificarse contra la cuenta y contrato de Vera.

Brevo indica dónde encontrar su DPA en https://help.brevo.com/hc/en-us/articles/15403782599570-Where-can-I-find-the-Data-Processing-Agreement-DPA. Su documentación de ubicación describe infraestructura en la Unión Europea, incluidos Francia, Alemania y Bélgica. Verificar el servicio concreto de la cuenta. Fuente https://help.brevo.com/hc/en-us/articles/360001005510-Data-storage-location.

## Pasos con acceso a las cuentas

### Investigación pública del 26 de noviembre de 2026

GoDaddy publica un DPA que contempla tratamiento por instrucciones y subencargados. La entidad se determina por el contrato del cliente. Sus condiciones asignan al cliente responsabilidades sobre la seguridad de su cuenta y los respaldos. La devolución o eliminación al finalizar depende del acuerdo y las obligaciones aplicables. Fuente https://www.godaddy.com/en/legal/agreements/data-processing-addendum.

La lista pública de GoDaddy incluye cPanel para administración de hosting y Acronis para respaldos, entre otros. La lista agrupa varios productos; hay que confirmar cuáles intervienen en el plan de Vera. El país de constitución del proveedor no acredita la ubicación física del servidor. Fuente https://www.godaddy.com/en/legal/agreements/subprocessor-list.

Brevo documenta almacenamiento en la Unión Europea con OVH en Francia y Alemania y Google Cloud en Bélgica. Esto describe su infraestructura publicada y aún debe contrastarse con los servicios contratados. Fuente https://help.brevo.com/hc/en-us/articles/360001005510-Data-storage-location.

La documentación de Brevo permite ajustar retención de registros transaccionales entre 1 y 24 meses. Indica que sin regla se conservan por defecto sin plazo, salvo políticas especiales; las vistas previas HTML tienen configuración propia. Cambiar la retención de registros afecta datos anteriores; cambiar la opción de vistas previas solo afecta mensajes nuevos. Revisar antes de guardar cambios. Fuente https://help.brevo.com/hc/en-us/articles/4415743225746-Configure-a-custom-retention-period-for-your-transactional-logs-and-email-previews.

Brevo remite a sus términos para el DPA. El extractor no pudo leer el contenido completo de esa página, por lo que entidad, subencargados y cláusulas específicas siguen pendientes de verificación documental. Fuentes https://help.brevo.com/hc/en-us/articles/15403782599570-Where-can-I-find-the-Data-Processing-Agreement-DPA y https://www.brevo.com/legal/termsofuse/.

El código local envía a Brevo mensajes de bienvenida de administradores y notificaciones de solicitudes de demostración. La existencia de la integración no acredita su activación actual en producción. Para confirmar los datos concretos hay que comprobar plantillas y ajustes efectivos, sin divulgar credenciales.

1. Descargar factura y condiciones vigentes de GoDaddy y Brevo. Guardar evidencia de versión y aceptación del DPA.
2. Confirmar región del hosting y respaldos en la cuenta o mediante un ticket al proveedor; conservar la respuesta.
3. Identificar el administrador de cada cuenta y los permisos mínimos para soporte.
4. Completar entidad, servicio, ubicación, subencargados y plazos en esta matriz y en el anexo de cada empresa.
5. Verificar las declaraciones de privacidad de las tiendas contra el inventario real antes de publicarlas.
