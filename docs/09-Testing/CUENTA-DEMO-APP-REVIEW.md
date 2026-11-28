# Vinculación de la cuenta demo para App Review

Las tarjetas revocadas incluyen **Eliminar de la lista**. Tras confirmar, se registra `archived_at` y se retiran de Usuarios y de la lista personal de dispositivos. El registro sigue revocado y las referencias de eventos y evidencias se conservan. Requiere aplicar `2026_11_28_000000_archive_revoked_mobile_bindings.php`. Un dispositivo activo debe revocarse antes de eliminar su tarjeta.

El superadministrador puede designar una sola cuenta para un código demo activo en **Usuarios → Editar → Dispositivo móvil → Cuenta de demostración para App Review**. Debe seleccionar una cuenta y trabajador con vínculo activo y datos ficticios en una empresa de demostración. El sistema identifica la excepción por la autorización guardada; no depende del nombre ni del correo de la cuenta.

Pulsa **Generar código demo reutilizable**, confirma el destino de pruebas y guarda el código mostrado una vez. Apple usará el correo y contraseña de esa cuenta y el mismo código en cada iPhone. Comparte esas credenciales únicamente en App Review Information. El código autoriza vinculación después del inicio de sesión.

Cada intento crea un desafío separado de cinco minutos y requiere la firma P-256 del dispositivo. El código demo tiene caducidad nula y permanece pendiente para reutilizarlo. El índice único permite una sola cuenta con código demo activo. Los códigos ordinarios mantienen quince minutos y un solo desafío.

**Revocar código demo** impide nuevos desafíos y completar los pendientes de esa autorización. Los teléfonos ya vinculados se revocan individualmente en la lista de dispositivos. Generar un código nuevo para la misma identidad sustituye el anterior. Para cambiar de cuenta demo, revoca primero la autorización anterior.

Desplegar la migración `2026_11_27_000000_add_review_binding_authorizations.php` antes de utilizar esta función. Las apps siguen usando las mismas rutas, tamaño del código y contrato de desafío y firma. La autorización offline y las políticas de ubicación conservan sus condiciones.

Las pruebas cubren dos vinculaciones firmadas independientes con el mismo código después de cuarenta días, desafíos coexistentes, aislamiento por identidad, emisión restringida, revocación y acciones desde Usuarios. La prueba física en la compilación enviada a Apple queda pendiente.

Verificación local del 27 de noviembre de 2026, 36 pruebas y 187 comprobaciones con las suites PersonalMarkingSecurityApiTest y UserManagementTest. La migración en la base local quedó pendiente porque MariaDB aborta su arranque con errores de inicialización de Aria. Las pruebas usan una base aislada. Al desplegar, aplicar la migración antes de acceder a Usuarios.

Antes de enviar a revisión, comprobar que la cuenta accede a todas las funciones de prueba, sus horarios están publicados y puede marcar desde la ubicación del evaluador conforme a la política configurada. Preparar instrucciones reales de acceso en App Store Connect. Referencia https://developer.apple.com/app-store/review/guidelines/.
