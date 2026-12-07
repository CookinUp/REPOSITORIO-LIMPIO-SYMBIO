<?php
require_once __DIR__.'/../config/bootstrap.php';Auth::authenticate();
header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="plantilla_proveedores.csv"');
echo "\xEF\xBB\xBF";echo "CIF/NIF;Nombre;Productos/Descripción;Teléfono;Dirección;Código Postal;Ciudad;Provincia;País;Email;Web;Contacto;Tel. Contacto;Email Contacto;Notas\n";
echo "B12345678;Mi Proveedor S.L.;Carnes y derivados;+34 952 000 000;C/ Ejemplo 1;29001;Málaga;Málaga;España;info@proveedor.com;www.proveedor.com;Juan García;+34 600 000 000;juan@proveedor.com;Proveedor habitual\n";
