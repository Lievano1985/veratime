# Administrar la prueba de una empresa

Como superadministrador, abre Organización → Empresa → Editar empresa → Periodo de prueba.

- Ampliar prueba: elige un nuevo fin posterior al vencimiento vigente y al momento actual. Se reactiva la empresa si estaba suspendida y la prueba continúa hasta las 23:59:59 de la fecha elegida en la zona horaria de la empresa. El vencimiento se guarda en UTC. Al vencer de nuevo, se aplica la suspensión automática habitual.
- Activar como cliente: cambia el estado a Activa y desactiva la condición de prueba. El vencimiento anterior se conserva como referencia y no vuelve a suspenderla por esa prueba.

Ambas opciones conservan trabajadores, marcajes, centros y usuarios. No registran cobros ni modifican la contratación de productos o el estado de la cuenta cliente. Si la cuenta cliente o su producto están suspendidos, deben revisarse por separado en Cuentas cliente.

Las operaciones están restringidas al superadministrador tanto en pantalla como en las acciones de dominio. No requieren migraciones. No modifican otras empresas de la misma cuenta.
