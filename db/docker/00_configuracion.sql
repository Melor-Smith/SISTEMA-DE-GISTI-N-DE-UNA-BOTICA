-- Se ejecuta antes que los scripts del proyecto, solo al crear el contenedor
-- por primera vez. El cierre de mes y las vistas usan CURRENT_DATE y now().
ALTER DATABASE botica_brisas SET timezone TO 'America/Lima';
SET timezone TO 'America/Lima';
