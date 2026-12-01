-- =====================================================================
-- 08_administradora.sql · Botica Brisas
-- La cuenta de administración deja de llamarse "duena / Dueña de la botica".
-- Solo cambia datos (no estructura). Se ejecuta después de 02_datos.sql.
-- La contraseña la asigna la aplicación: php artisan botica:claves
-- =====================================================================
BEGIN;

UPDATE empleado
   SET nombre_empleado = 'Administradora',
       cargo           = 'Administradora'
 WHERE dni = '41236587';

UPDATE usuario
   SET usuario = 'administradora'
 WHERE usuario = 'duena';

COMMIT;
