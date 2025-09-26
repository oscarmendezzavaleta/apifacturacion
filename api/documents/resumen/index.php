<?php

declare(strict_types=1);

use Greenter\Model\Sale\Document;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/../../src/util.php';

/* Determinamos la Zona Horaria */
$dtz = new DateTimeZone("America/Lima");

/* Obtenemos Los DATOS Post */
$json_Resumen = file_get_contents('php://input');

if ($json_Resumen) {
    $resumen = json_decode($json_Resumen);
} else {
    $Respuesta = Resp2("", "ERROR", "No Existen datos para procesar", "", "");
    envio_json($Respuesta);
    exit();
}

/* OBTENEMOS EMPRESA PARA CONFIGURACIONES */
if (isset($resumen->Empresa)) {
    $empresa = $resumen->Empresa;
} else {
    $Respuesta = Resp2("", "ERROR", "Datos de empresa Erroneos", "", "");
    envio_json($Respuesta);
    exit();
}

/* Determinamos la Configuracion para el CERTIFICADO */
$see = require __DIR__ . '/../../config/config.php';
if (is_array($see) && isset($see['error']) && $see['error'] === true) {
    $Respuesta = Resp2($see['code'] ?? '', 'ERROR', $see['message'] ?? 'Error de configuración', '', '');
    envio_json($Respuesta);
    exit();
}

/* Determinamos la Empresa Emisora */
$company = require __DIR__ . '/../../config/config_company.php';
if (is_array($company) && isset($company['error']) && $company['error'] === true) {
    $Respuesta = Resp2($company['code'] ?? '', 'ERROR', $company['message'] ?? 'Empresa no válida', '', '');
    envio_json($Respuesta);
    exit();
}

/* Estructura del Resumen */
$sum = new Summary();

/* INSERTAMOS EMPRESA EMISORA */
$sum->setCompany($company);

/* Validamos y Completamos los datos generales del RESUMEN */
if (
    isset($resumen->Correlativo) &&
    isset($resumen->FechaEmision) &&
    isset($resumen->FechaResumen) &&
    isset($resumen->Moneda)
) {
    $sum
        ->setCorrelativo(strval($resumen->Correlativo)) // CORRELATIVO DEL RESUMEN
        ->setMoneda(strval($resumen->Moneda)); //Moneda de los documentos del resumen - if(nuevo sol)-> PEN ELSE IF(US DOLLAR) -> USD
    if (validar_fecha($resumen->FechaEmision) && validar_fecha($resumen->FechaResumen)) {
        $sum
            ->setFecGeneracion(new DateTime($resumen->FechaEmision, $dtz)) // FECHA DE EMISION DE LOS COMPROBANTES (DEBEN SER TODOS DE LA MISMA FECHA)
            ->setFecResumen(new DateTime($resumen->FechaResumen, $dtz)); //FECHA QUE SE GENERA EL RESUMEN
    } else {
        $Respuesta = Resp2("", "ERROR", "Formato Incorrecto en la Fecha del RESUMEN", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp2("", "ERROR", "Faltan datos generales del RESUMEN", "", "");
    envio_json($Respuesta);
    exit();
}

/* VALIDAMOS Y CARGAMOS LOS DOCUMENTOS EN EL RESUMEN - CONSIDERAR QUE SOLO SE DEBEN ENVIAR BOLETAS Y DE EXISTIR LAS NOTAS CORRESPONDIENTES */
if (isset($resumen->Documentos) && is_array($resumen->Documentos)) {
    $documents = [];
    foreach ($resumen->Documentos as $doc) {
        if (
            isset($doc->Tipo) &&
            isset($doc->SerieNro) &&
            isset($doc->Estado) &&
            isset($doc->Cliente) &&
            isset($doc->Cliente->TipoDoc) &&
            isset($doc->Cliente->NumDoc) &&
            isset($doc->SubTotal) &&
            isset($doc->Igv) &&
            isset($doc->Total)
        ) {
            $document = new SummaryDetail();

            $tipoDocClient = Valida_Doc_Client($doc->Cliente->TipoDoc);
            if ($tipoDocClient != 'X') {
                $document->setClienteTipo(strval($tipoDocClient)); // INDICA QUE TIPO DE DOCUMENTO TIENE EL CLIENTE - CATALAGO 06
                if (Valida_NumDoc_Client($doc->Cliente->TipoDoc, $doc->Cliente->NumDoc)) {
                    $document->setClienteNro(str_replace(' ', '', $doc->Cliente->NumDoc)); // NUMERO DE DOCUMENTO DEL CLIENTE
                } else {
                    $Respuesta = Resp2("", "ERROR", "Número de " . $doc->Cliente->TipoDoc . " Incorrecto", "", "");
                    envio_json($Respuesta);
                    exit();
                }
            } else {
                $Respuesta = Resp2("", "ERROR", "El numero de documento de identidad del Cliente debe ser DNI, RUC, PASAPORTE O CARNET DE EXTRANJERIA", "", "");
                envio_json($Respuesta);
                exit();
            }

            if ($doc->Tipo === '03') {
                $document
                    ->setTipoDoc(strval($doc->Tipo)) // TIPO DE DOCUMENTO - CATALAGO 01
                    ->setSerieNro(strval($doc->SerieNro)) // SERTIE Y NUMERO DE DOCUMENTO
                    ->setEstado(strval($doc->Estado)) //INDICA EL ESTADO DEL DOCUMENTO - CATALAGO 19 (1 = INSERTAR, 2 = MODIFICAR, 3 = ANULAR)
                    ->setMtoOperGravadas(floatval($doc->SubTotal)) // MONTO TOTAL SIN IGV    
                    ->setMtoIGV(floatval($doc->Igv)) //IGV TOTAL
                    ->setTotal(floatval($doc->Total)); // MONTO TOTAL DEL DOCUMENTO
            } else if ($doc->Tipo === '07' || $doc->Tipo === '08') {
                $document
                    ->setTipoDoc(strval($doc->Tipo)) // TIPO DE DOCUMENTO - CATALAGO 01
                    ->setSerieNro(strval($doc->SerieNro)) // SERTIE Y NUMERO DE DOCUMENTO
                    ->setEstado(strval($doc->Estado)) //INDICA EL ESTADO DEL DOCUMENTO - CATALAGO 19 (1 = INSERTAR, 2 = MODIFICAR, 3 = ANULAR)
                    ->setMtoOperGravadas(floatval($doc->SubTotal)) // MONTO TOTAL SIN IGV    
                    ->setMtoIGV(floatval($doc->Igv)) //IGV TOTAL
                    ->setTotal(floatval($doc->Total)); // MONTO TOTAL DEL DOCUMENTO

                if (
                    isset($doc->DocReferencia) &&
                    isset($doc->DocReferencia->TipoDoc) &&
                    isset($doc->DocReferencia->SerieNro)
                ) {
                    if ($doc->DocReferencia->TipoDoc === '03') { // || $doc->DocReferencia->TipoDoc === '12') {
                        $document
                            ->setDocReferencia((new Document()) // IF(TIPO_DOCUMENTO == 07 || TIPO_DOCUMENTO == 08)
                                ->setTipoDoc(strval($doc->DocReferencia->TipoDoc)) // SIEMPRE DEBE DE SER 03 - PUESTO QUE SERÁ DECLARADA EN UN RESUMEN
                                ->setNroDoc(strval($doc->DocReferencia->SerieNro))); // SERTIE Y NUMERO DE DOCUMENTO DE REFERENCIA  
                    } else {
                        $Respuesta = Resp2("", "ERROR", "El tipo de comprobante relacionado debe de ser boleta", "", "");
                        envio_json($Respuesta);
                        exit();
                    }
                } else {
                    $Respuesta = Resp2("", "ERROR", "Falta uno o más documentos de Referencia en el RESUMEN", "", "");
                    envio_json($Respuesta);
                    exit();
                }
            } else {
                $Respuesta = Resp2("", "ERROR", "Tipo de documento no permitido en el RESUMEN", "", "");
                envio_json($Respuesta);
                exit();
            }
            array_push($documents, $document);
        } else {
            $Respuesta = Resp2("", "ERROR", "Faltan datos de uno o mas documentos del RESUMEN", "", "");
            envio_json($Respuesta);
            exit();
        }
    }

    if (!empty($documents)) {
        /* Insertamos los Documentos */
        $sum->setDetails($documents); // DETALLE DEL RESUMEN, AQUÍ SE ADJUNTAN LAS BOLETAS Y NOTAS DE CREDITO/DEBITO
    } else {
        $Respuesta = Resp2("", "ERROR", "No existe información de los Documentos del Resumen", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp2("", "ERROR", "Faltan datos del RESUMEN", "", "");
    envio_json($Respuesta);
    exit();
}

/* GENERAR XML, FIRMARLO Y ENVIAR A SUNAT */
$result = $see->send($sum);

/* Validamos si el directorio Existe o caso contrario es creado*/
$fileDir = __DIR__ . '/../../../data/files/' . $empresa->Ruc.'/resumen';
if (!file_exists($fileDir)) {
    mkdir($fileDir, 0777, true);
}

/* Guardar XML firmado digitalmente */
$dir = $fileDir . '/' . $sum->getName() . '.xml';
file_put_contents(
    $dir,
    $see->getFactory()->getLastXml()
);

/* Verificamos que la conexión con SUNAT fue exitosa. */
if (!$result->isSuccess()) {
    $Respuesta = Resp2($result->getError()->getCode(), "CONNECTION", $result->getError()->getMessage(), "", "");
    envio_json($Respuesta);
    exit();
}

/* Obtenemos el Ticket */
$ticket = $result->getTicket();

/* Consultamos el estado del ticket enviado */
 $urlConsultita = 'http://localhost/API_Facturacion_Sunat/resumen-consulta';
//$urlConsultita = 'https://facturacionuci.azurewebsites.net/resumen-consulta';
$data = [];
$data['Empresa'] = $empresa;
$data['Ticket'] = $ticket;
$data['Xml'] = $sum->getName();

$consultita = file_post_contents($urlConsultita, json_encode($data));

echo $consultita;
