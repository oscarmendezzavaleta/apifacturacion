REQUERIMIENTOS

- Técnico
PHP 7.2 o superior
Certificado en formato PEM o PFX
Credenciales Clave SOL

Se necesita tener las siguientes extensiones habilitadas en php.ini.
* extension=soap
* extension=openssl

CONFIGURACION
Para firmar nuestro comprobante electrónico utilizaremos un certificado de prueba, y para conectarnos a los servicios BETA de SUNAT, usaremos las credenciales Clave SOL por defecto.

* RUC: 20000000001
* Usuario: MODDATOS
* Contraseña: moddatos

Estos datos pueden ser modificados en el archivo config.php - ruta: Api/config/config.php



* cabmios en routes.php

 $GLOBALS["url"] = "/API_Facturacion_Sunat";
 require_once("{$_SERVER['DOCUMENT_ROOT']}".$GLOBALS["url"]."/router.php");
 
//require_once("{$_SERVER['DOCUMENT_ROOT']}"."/API_Facturacion_Sunat/router.php");