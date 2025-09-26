<?php
session_start();
 //  $GLOBALS["url"] = "/API_Facturacion_Sunat";
//   require_once("{$_SERVER['DOCUMENT_ROOT']}".$GLOBALS["url"]."/router.php");
  $projectDir = str_replace('\\','/', __DIR__);
  $docRoot    = str_replace('\\','/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
  $basePath   = preg_replace('#^'.preg_quote($docRoot, '#').'#', '', $projectDir);
  if ($basePath === false) { $basePath = ''; }
  $GLOBALS["url"] = $basePath;
  require_once(__DIR__."/router.php");
//require_once("{$_SERVER['DOCUMENT_ROOT']}"."/API_Facturacion_Sunat/router.php");

// ##################################################
// ##################################################
// ##################################################

// Static GET
// In the URL -> http://localhost
// The output -> Index
// get('/','404.php');

post('/boleta','/api/documents/boleta/index.php');
post('/factura','/api/documents/factura/index.php');
post('/nota-credito','/api/documents/nota_credito/index.php');
post('/nota-debito','/api/documents/nota_debito/index.php');
post('/resumen','/api/documents/resumen/index.php');
post('/resumen-consulta','/api/documents/resumen/consulta.php');

// GET dinámico. Ejemplo con 1 variable
// El $id estará disponible en user.php
// get('/user/$id', 'user.php');

// GET dinámico. Ejemplo con 2 variable
// El $name estará disponible en user.php
// El $$last_name estará disponible en user.php
// get('/user/$name/$last_name', 'user.php');

// GET dinámico. Ejemplo con 2 variables con estática
// In the URL -> http://localhost/product/shoes/color/blue
// El $tipo estará disponible en producto.php
// El $color estará disponible en product.php
// get('/product/$type/color/:color', 'product.php');

// GET dinámico. Ejemplo con 1 variable y 1 cadena de consulta
// En la URL -> http://localhost/item/car?price=10
// El $nombre estará disponible en items.php que está dentro de la carpeta de vistas
// get('/item/$name', 'views/items.php');


// ##################################################
// ##################################################
// ##################################################
// ANY puede usarse para GET o POST

// Para GET o POST
// El 404.php que está dentro de la carpeta de vistas se llamará
// El 404.php tiene acceso a $_GET y $_POST
any('/404','404.php');
