# Aviso integral de privacidad — Vera Time y Vera ChecApp

**BORRADOR: no publicar hasta completar y aprobar los campos pendientes.** Preparado el 26 de noviembre de 2026. Abarca el sitio gotvera.com, la plataforma Vera Time, la PWA, Vera ChecApp para iOS y Android, y las conexiones con kioscos y relojes de asistencia.

## Responsable y contacto

José Luis López Liévano es el responsable identificado para la operación propia del servicio Vera. Domicilio: Av. Paseo Tabasco núm. 1120, altos, colonia Jesús García, municipio de Centro, Tabasco, C.P. 86040, México.

El canal de privacidad y soporte es [soporte@gotvera.com](mailto:soporte@gotvera.com). Para solicitudes de privacidad, utiliza el asunto «Privacidad Vera» e identifica el derecho o petición que deseas ejercer. Teléfono de orientación: 993 590 1300. Aviso disponible en [gotvera.com/privacidad](https://gotvera.com/privacidad) y soporte en [gotvera.com/soporte](https://gotvera.com/soporte).

Vera Time y Vera ChecApp son nombres del servicio y sus aplicaciones. El nombre comercial y la titularidad de una cuenta de tienda de aplicaciones deben distinguirse de la identidad legal del responsable aquí indicado.

## Alcance y relación con tu empresa

Este documento cubre el uso del sitio, la administración del servicio y las funciones de registro de jornada. La empresa empleadora determina qué trabajadores incorpora, sus horarios y las políticas de marcaje que les aplica. Sus administradores gestionan permisos, correcciones y reportes.

Para los datos laborales cuyo tratamiento decide la empresa, esta debe proporcionar su propio aviso y definir sus finalidades y fundamento. Vera procesa esos datos para prestar las funciones contratadas según las instrucciones que correspondan. Las responsabilidades de proveedor y empresa deben formalizarse en un acuerdo de tratamiento. Ese acuerdo está pendiente de elaboración y firma. Este borrador no sustituye el aviso de la empresa ni el acuerdo entre las partes.

Cuando contactas directamente a Vera para soporte, administración de cuenta o una demostración, Vera trata la información necesaria para atender esa relación. Si una solicitud comprende información administrada por tu empleador, se deberá identificar al responsable correspondiente y coordinar su atención.

## Datos que pueden tratarse

Según tu perfil, las funciones contratadas y los datos aportados por la empresa, el servicio puede tratar:

- Identificación y contacto: nombre, correo, teléfono, código de trabajador, fecha de nacimiento, CURP y RFC cuando se incorporen a la ficha laboral.
- Organización y trabajo: empresa, centro, unidad organizativa, puesto, relación laboral, vigencias, horarios, pausas, incidencias y correcciones.
- Jornada y evidencia: entrada, salida, inicio y fin de pausa, fecha y hora local y UTC, zona horaria, momento de recepción, medio de captura, estado, revisión y trazabilidad.
- Seguridad del marcaje móvil: dispositivo vinculado, clave pública, huella de clave, firmas de eventos, autorizaciones, versión de política y referencias de tiempo.
- Ubicación cuando la política la exige: coordenadas, precisión, hora de medición y distancia al centro autorizado.
- Operación y soporte: dirección IP, información del navegador o dispositivo, resultados de solicitudes, referencias de seguimiento y detalles que aportes al pedir ayuda.
- Demostraciones: datos de contacto, empresa e información proporcionada en la solicitud.

La empresa y la persona usuaria deben aportar únicamente información necesaria. Si un incidente o documento incluye datos de salud u otra información sensible, debe identificarse su necesidad, limitar el acceso y aplicar el consentimiento o excepción que corresponda antes de su tratamiento. [CONFIRMAR CATEGORÍAS DE DATOS SENSIBLES Y DOCUMENTOS QUE SE ADMITEN EN PRODUCCIÓN].

## Finalidades del tratamiento

Las finalidades operativas son habilitar y autenticar cuentas; gestionar empresas, permisos y dispositivos; consultar horarios; registrar y verificar eventos; sincronizar marcajes; atender correcciones; conservar evidencia; generar reportes; y resolver incidencias de seguridad y soporte. Los datos de una demostración se utilizan para responder y organizar esa demostración.

Los administradores autorizados de tu empresa pueden consultar y exportar información laboral conforme a sus permisos. La configuración de un reporte o exportación debe corresponder a las finalidades informadas por la empresa.

[CONFIRMAR SI EXISTEN FINALIDADES SECUNDARIAS COMO PUBLICIDAD O PROSPECCIÓN DISTINTA DE LA DEMOSTRACIÓN SOLICITADA]. Antes de incorporar una finalidad secundaria deberá describirse y habilitarse un medio para rechazarla cuando corresponda, sin condicionar el servicio necesario.

## Consentimiento y permisos

El tratamiento debe apoyarse en el consentimiento que resulte exigible o en una excepción legal aplicable, según el dato y la finalidad. Los datos sensibles requieren la forma de consentimiento prevista por la ley cuando no exista una excepción. Un permiso del sistema operativo autoriza una función técnica; el aviso y las obligaciones de la empresa también deben atenderse.

Puedes administrar ubicación, biometría del sistema y notificaciones desde los ajustes del teléfono o navegador. Negar un permiso puede impedir una función que lo necesite para cumplir la política de tu empresa. Para alternativas de registro o dudas sobre la política, contacta a RH.

## Web y PWA

La web utiliza sesiones y mecanismos de seguridad para mantener el acceso. La PWA puede conservar recursos e información local para operar y sincronizar. La captura móvil depende de la política asignada y puede requerir ubicación, vinculación y evidencia firmada.

La página pública carga tipografías desde Google Fonts, lo que genera solicitudes desde el navegador al proveedor de esas fuentes. [CONFIRMAR EL INVENTARIO COMPLETO DE COOKIES, ALMACENAMIENTO LOCAL, ANALÍTICA Y SUS DURACIONES EN PRODUCCIÓN].

Desde el navegador puedes revisar o eliminar datos del sitio. Antes de hacerlo, comprueba si hay marcajes pendientes de sincronización para evitar perder evidencia local.

## Vera ChecApp para iOS y Android

Ambas aplicaciones permiten consultar horarios y registrar entrada, inicio de pausa, fin de pausa y salida. Pueden requerir vincular el teléfono con la cuenta y obtener autorización para captura sin conexión.

La ubicación se solicita para el marcaje cuando la política la requiere. Según la descripción funcional confirmada por el propietario, la captura de ubicación se limita a ese uso y las aplicaciones no realizan seguimiento continuo en segundo plano. Los recordatorios de jornada se generan localmente y dependen de los permisos y del horario disponible.

En iOS, Face ID y Touch ID se verifican mediante el sistema del teléfono. En Android, la autenticación biométrica utiliza el mecanismo del dispositivo. El servidor recibe información de vinculación, claves públicas y firmas; las plantillas biométricas del sistema permanecen bajo control del dispositivo.

Según el borrador de iOS aportado y la equivalencia funcional declarada para Android, el acceso recordado se protege en el almacenamiento seguro del sistema y los marcajes pendientes se conservan cifrados. La clave privada de firma permanece en el teléfono. [VERIFICAR ESTAS MEDIDAS EN LAS COMPILACIONES PUBLICADAS DE AMBAS PLATAFORMAS].

La captura sin conexión necesita autorización vigente y las condiciones de seguridad previstas para el teléfono. Un reinicio puede exigir renovar la autorización con Internet. Los reintentos preservan el evento original. Cerrar sesión puede conservar evidencia pendiente; una solicitud de eliminación debe considerar también las copias locales. Una recepción para revisión significa que la evidencia está disponible para evaluar su validez.

## Kioscos y relojes de asistencia

Las terminales de kiosco autorizadas utilizan credenciales y, cuando se configura, un PIN para identificar al trabajador. Pueden estar asociadas a un centro de trabajo.

Los relojes conectados envían su número de serie, el identificador local del usuario, la fecha y hora y el estado del evento. Vera usa el vínculo entre reloj, empresa y trabajador para registrar asistencia. Los eventos sin vínculo o sin un estado reconocido pueden conservarse como pendientes de identificar o clasificar, fuera del cálculo de jornada.

El lector físico puede capturar rostro o huella bajo la configuración de la empresa. En el receptor ADMS revisado se reciben eventos de asistencia y se rechazan cargas de otras tablas, como plantillas biométricas. La empresa debe informar sobre el tratamiento realizado dentro del reloj, sus responsables, permisos y conservación. El alcance de Face ID o de la biometría de Android es distinto del tratamiento realizado por ese lector físico.

## Acceso, proveedores y transferencias

El acceso a datos laborales depende de la empresa y de los permisos otorgados a sus usuarios. Las exportaciones y las conexiones API autorizadas pueden poner información a disposición de los destinatarios que configure la empresa, bajo su responsabilidad y las condiciones aplicables.

El alojamiento previsto es GoDaddy y el código dispone de integración con Brevo para correo. [CONFIRMAR LAS ENTIDADES CONTRATADAS, SERVICIOS ACTIVOS, SUBENCARGADOS, UBICACIÓN DE DATOS Y RESPALDOS Y PAÍSES DE TRATAMIENTO]. Antes de aprobar el aviso debe documentarse qué datos recibe cada proveedor y con qué finalidad.

GoDaddy publica un acuerdo de tratamiento y una lista de subencargados por servicios. La región del alojamiento contratado por Vera está pendiente de confirmar. Brevo describe infraestructura de almacenamiento en la Unión Europea, con servicios en Francia, Alemania y Bélgica. La entidad y los servicios efectivos de cada cuenta deben verificarse antes de cerrar este inventario. La retención de mensajes y registros de correo depende de sus ajustes específicos. La investigación y fuentes están documentadas en el registro de proveedores de Vera.

Los proveedores que actúan por cuenta del responsable deben sujetarse a las instrucciones y condiciones contractuales aplicables. Las transferencias a terceros requieren informar sus destinatarios y finalidades y obtener consentimiento cuando corresponda; deben identificarse las excepciones legales utilizadas. [COMPLETAR TRANSFERENCIAS Y MECANISMO DE CONSENTIMIENTO, SI APLICAN].

## Conservación y seguridad

La conservación debe vincularse con la finalidad, la relación contractual, las obligaciones aplicables y la atención de responsabilidades. Al concluir los periodos correspondientes, deberán aplicarse bloqueo y supresión cuando proceda.

[DEFINIR PERIODOS O CRITERIOS OPERATIVOS PARA CUENTAS, DATOS LABORALES, MARCAJES, UBICACIÓN, EVIDENCIAS, SOLICITUDES DE SOPORTE, REGISTROS TÉCNICOS Y RESPALDOS, INCLUIDO EL TRATAMIENTO TRAS LA BAJA DE UNA EMPRESA].

El servicio incorpora autenticación, separación por empresa, permisos y comunicación HTTPS. Las medidas efectivas y su revisión deben documentarse según los riesgos. El cierre de una cuenta o la baja de un trabajador no equivale por sí solo a eliminar la evidencia histórica. Una eliminación debe considerar obligaciones de conservación y copias de respaldo y locales. [CONFIRMAR PROCEDIMIENTO DE ELIMINACIÓN, RESTAURACIÓN Y MANEJO DE INCIDENTES].

Si ocurre una vulneración que afecte significativamente derechos patrimoniales o morales, deberá informarse oportunamente a las personas afectadas conforme a la ley.

## Derechos ARCO, revocación y limitación de uso

Puedes solicitar acceso, rectificación, cancelación u oposición, así como revocación del consentimiento y limitación del uso o divulgación cuando procedan. Dirige la solicitud a [soporte@gotvera.com](mailto:soporte@gotvera.com), asunto «Privacidad Vera».

Incluye tu nombre, medio de respuesta, empresa y descripción de los datos y la petición. Se verificará tu identidad y, en su caso, representación; para rectificación, indica el cambio y sus documentos de soporte. Solicita instrucciones antes de enviar identificaciones. Comparte únicamente datos necesarios y conserva contraseñas, PIN y códigos de vinculación bajo tu control.

La determinación de una solicitud ARCO se comunica en un máximo de 20 días hábiles y, si procede, se ejecuta dentro de los 15 días hábiles siguientes a la respuesta. Pueden aplicarse las ampliaciones legales justificadas. El ejercicio es gratuito, salvo los costos permitidos por la ley.

La cancelación, oposición y revocación se atenderán considerando los límites y obligaciones aplicables. La revocación opera hacia el futuro. Una solicitud de privacidad se atenderá aunque también deba coordinarse con el empleador.

Puedes acudir a la Secretaría Anticorrupción y Buen Gobierno mediante los mecanismos vigentes de protección de datos personales. [DESIGNAR PERSONA O ÁREA ENCARGADA Y CONFIRMAR PROCEDIMIENTO INTERNO DE RECEPCIÓN, VERIFICACIÓN Y SEGUIMIENTO].

## Cambios y fecha de vigencia

Las actualizaciones se publicarán en [gotvera.com/privacidad](https://gotvera.com/privacidad) indicando fecha y versión. Los cambios que exijan un nuevo consentimiento deberán contar con él antes del tratamiento correspondiente.

Versión de trabajo del 26 de noviembre de 2026. La fecha efectiva se asignará al aprobar el documento y completar los campos pendientes. La referencia normativa es la [Ley Federal de Protección de Datos Personales en Posesión de los Particulares, texto vigente](https://www.diputados.gob.mx/LeyesBiblio/pdf/LFPDPPP.pdf).
