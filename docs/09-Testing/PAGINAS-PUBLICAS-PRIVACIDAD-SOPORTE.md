# Páginas públicas de privacidad y soporte

El propietario aprobó el contenido público el 26 de noviembre de 2026. Se retiraron las leyendas de revisión y la directiva noindex del layout. Las rutas son públicas y accesibles sin sesión.

- Privacidad, https://gotvera.com/privacidad
- Soporte, https://gotvera.com/soporte

El pie de la página principal enlaza ambas rutas. Las vistas están en resources/views/public y usan layouts.public-info. Los textos aprobados se mantienen en resources/content/privacy-draft.md y support-draft.md por continuidad de las rutas internas. El nombre de archivo no se presenta al visitante. El componente public-draft renderiza Markdown con HTML de origen eliminado y enlaces inseguros deshabilitados.

Los documentos de docs/01-Legal son internos al repositorio y conservan la investigación, acuerdo modelo y pendientes operativos. Las notas internas no se renderizan en las páginas públicas. La aprobación del aviso no implementa automáticamente la depuración de datos ni sustituye la firma de cada acuerdo de empresa.

El propietario confirmó sus datos y declaró equivalencia funcional de Android con iOS. La verificación de las compilaciones, proveedores y ejecución de los procedimientos sigue siendo una responsabilidad operativa.

PublicInformationPagesTest comprueba acceso público, contenido aprobado, navegación, recuperación de contraseña y ausencia de notas internas e identificadores del servidor. No requiere migraciones.

Para desplegar, actualizar el código y los recursos compilados por el procedimiento habitual, y limpiar cachés de rutas y vistas si están activas. Revisar ambas URLs en producción antes de enviarlas a las tiendas de aplicaciones.

Referencia normativa consultada https://www.diputados.gob.mx/LeyesBiblio/pdf/LFPDPPP.pdf.
