<?php

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/../../src/util.php';

/* Determinamos la Zona Horaria */
$dtz = new DateTimeZone("America/Lima");

/* Obtenemos Los DATOS Post */
$json_Consulta = file_get_contents('php://input');
if ($json_Consulta) {
    $consulta = json_decode($json_Consulta);
} else {
    $Respuesta = Resp2("", "ERROR", "No Existen datos para procesar", "","");
    envio_json($Respuesta);
    exit();
}

/* Inicializamos variables */
if (
    isset($consulta->Empresa) &&
    isset($consulta->Ticket) &&
    isset($consulta->Xml)
) {
    $empresa = $consulta->Empresa;
    $ticket = $consulta->Ticket;
    $xml = $consulta->Xml;
} else {
    $Respuesta = Resp2("", "ERROR", "Datos Vacios", "","");
    envio_json($Respuesta);
    exit();
}

/* Determinamos la Configuracion para el CERTIFICADO */
$see = require __DIR__ . '/../../config/config.php';

/* Determinamos la Configuracion para el CERTIFICADO */
$see = require __DIR__ . '/../../config/config.php';
if (is_array($see) && isset($see['error']) && $see['error'] === true) {
    $Respuesta = Resp2($see['code'] ?? '', 'ERROR', $see['message'] ?? 'Error de configuración', '', '');
    envio_json($Respuesta);
    exit();
}

/* Validamos si el directorio Existe o caso contrario es creado*/
$fileDir = __DIR__ . '/../../../data/files/' . $empresa->Ruc.'/resumen';
if (!file_exists($fileDir)) {
    mkdir($fileDir, 0777, true);
}

/* Verificamos que la conexión con SUNAT para consultar por el estado del ticket fue exitosa. */
$result2 = $see->getStatus($ticket);
//echo  $result2->getError()->getMessage();
if (!$result2->isSuccess()) {

    $Respuesta = Resp2($result2->getError()->getCode(), "CONSULTA", $result2->getError()->getMessage() . "omz", "", $ticket . '||' . $xml);
    envio_json($Respuesta);
    exit();
}

/* Obtenemos el CDR */
$cdr = $result2->getCdrResponse();

/* Guardamos el CDR */
$dir_cdr = $fileDir . '/' . 'R-' . $xml . '.zip';
file_put_contents($dir_cdr, $result2->getCdrZip());

/* Verificamos el CDR */
$code = (int)$cdr->getCode();

$descripcion = $cdr->getDescription();
$estado = "";
$observaciones = "";


if ($code === 0) {
    $estado = "ACEPTADA";
    if (count($cdr->getNotes()) > 0) {
        foreach ($cdr->getNotes() as $obs) {
            $observaciones = $observaciones . "||" . $obs;
        }
    }
} else if ($code >= 2000 && $code <= 3999) {
    $estado = "RECHAZADA";
} else {
    /* Esto no debería darse, pero si ocurre, es un CDR inválido que debería tratarse como un error-excepción. */
    /*code: 0100 a 1999 */
    $estado = "EXCEPTION";
}

/* ENVIAMOS RESULTADOS MEDIANTE JSON */
$Respuesta = Resp2($code, $estado, $descripcion, $observaciones, $ticket . '||' . $xml);
envio_json($Respuesta);
