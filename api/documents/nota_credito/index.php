<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/../../src/util.php';

/* Determinamos la Zona Horaria */
$dtz = new DateTimeZone("America/Lima");

/* Estructura de la Nota de Credito */
$note = new Note();
$note
    ->setUblVersion('2.1')
    ->setTipoDoc('07'); // VALOR FIJO en caso de Nota de Credito - CATALAGO 01

/* Obtenemos Los DATOS Post */
$json_NotaCredito = file_get_contents('php://input');
if ($json_NotaCredito) {
    $notaCredito = json_decode($json_NotaCredito);
} else {
    $Respuesta = Resp("", "ERROR", "No Existen datos para procesar", "", "");
    envio_json($Respuesta);
    exit();
}

/* OBTENEMOS EMPRESA PARA CONFIGURACIONES */
if (isset($notaCredito->Empresa)) {
    $empresa = $notaCredito->Empresa;
} else {
    $Respuesta = Resp("", "ERROR", "Datos de empresa Erroneos", "", "");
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

$note->setCompany($company); //DATOS DE LA EMPRESA QUE EMITE EL COMPROBANTE 

/* validamos y completamos los DATOS DEL CLIENTE */
if (
    isset($notaCredito->Cliente) &&
    isset($notaCredito->Cliente->Nombre) &&
    isset($notaCredito->Cliente->TipoDoc) &&
    isset($notaCredito->Cliente->NumDoc)
) {
    /* VALIDAMOS E INSERTAMOS DATOS DEL CLIENTE */
    $client = new Client();
    $client->setRznSocial($notaCredito->Cliente->Nombre);
    $tipoDocClient = Valida_Doc_Client(str_replace(' ','',$notaCredito->Cliente->TipoDoc));
    if ($tipoDocClient != 'X') {
        $client->setTipoDoc($tipoDocClient);
        if (Valida_NumDoc_Client(str_replace(' ','',$notaCredito->Cliente->TipoDoc), $notaCredito->Cliente->NumDoc)) {
            $client->setNumDoc(str_replace(' ', '', $notaCredito->Cliente->NumDoc));
        } else {
            $Respuesta = Resp("", "ERROR", "Número de " . $notaCredito->Cliente->TipoDoc . " Incorrecto", "", "");
            envio_json($Respuesta);
            exit();
        }
    } else {
        $Respuesta = Resp("", "ERROR", "El numero de documento de identidad del Cliente debe ser DNI, RUC, PASAPORTE O CARNET DE EXTRANJERIA", "", "");
        envio_json($Respuesta);
        exit();
    }

    $note->setClient($client);
} else {
    $Respuesta = Resp("", "ERROR", "Faltan Datos del Cliente", "", "");
    envio_json($Respuesta);
    exit();
}

/* Validamos y Completamos los datos generales de la NOTA DE CREDITO */
if (
    isset($notaCredito->Serie) &&
    isset($notaCredito->Correlativo) &&
    isset($notaCredito->FechaEmision) &&
    isset($notaCredito->DocAfectado) &&
    isset($notaCredito->DocAfectado->TipoDoc) &&
    isset($notaCredito->DocAfectado->SerieNro) &&
    isset($notaCredito->CodMotivo) &&
    isset($notaCredito->DescripMotivo) &&
    isset($notaCredito->Moneda) &&
    isset($notaCredito->SubTotal) &&
    isset($notaCredito->Igv) &&
    isset($notaCredito->Total) &&
    isset($notaCredito->MontoLetras)
) {
    $note
        ->setSerie(strval(str_replace(' ','',$notaCredito->Serie))) //serie del documento
        ->setCorrelativo(strval(str_replace(' ','',$notaCredito->Correlativo))) //correlativo del documento 
        ->setTipDocAfectado(strval(str_replace(' ','',$notaCredito->DocAfectado->TipoDoc))) // Tipo Doc Afectado: Factura - Boleta
        ->setNumDocfectado(strval(str_replace(' ','',$notaCredito->DocAfectado->SerieNro))) // Factura: Serie-Correlativo
        ->setCodMotivo(strval(str_replace(' ','',$notaCredito->CodMotivo))) // codigo del motivo de la Nota de Credito - Catalogo. 09
        ->setDesMotivo(strval($notaCredito->DescripMotivo)) // Descripcion del Motivo en letras - Catalogo. 09
        ->setTipoMoneda(strval(str_replace(' ','',$notaCredito->Moneda))) // if(nuevo sol)-> PEN ELSE IF(US DOLLAR) -> USD
        ->setMtoOperGravadas(floatval($notaCredito->SubTotal)) //MONTO TOTAL SIN IGV DE OPERACIONES QUE SERÁN AFECTAS AL IGV
        ->setMtoIGV(floatval($notaCredito->Igv)) //IGV TOTAL
        ->setTotalImpuestos(floatval($notaCredito->Igv)) //IGV TOTAL
        ->setMtoImpVenta(floatval($notaCredito->Total))
        ->setLegends([
            (new Legend())
                ->setCode('1000') // VALOR FIJO (Monto en letras - Catalog. 52)
                ->setValue(strval($notaCredito->MontoLetras))
        ]);
    if (validar_fecha($notaCredito->FechaEmision)) {
        $note
            ->setFechaEmision(new DateTime($notaCredito->FechaEmision, $dtz));
    } else {
        $Respuesta = Resp("", "ERROR", "Formato Incorrecto en la Fecha de la Nota de Credito", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp("", "ERROR", "Faltan datos generales de la Nota de Credito", "", "");
    envio_json($Respuesta);
    exit();
}

/* Validamos y Cargamos los items */
if (isset($notaCredito->Detalle)) {
    $items = [];
    foreach ($notaCredito->Detalle as $xItem) {
        if (
            isset($xItem->Codigo) &&
            isset($xItem->Descripcion) &&
            isset($xItem->Cantidad) &&
            isset($xItem->ValorUnitario) &&
            isset($xItem->SubTotal) &&
            isset($xItem->Igv) &&
            isset($xItem->PrecioUnitario)
        ) {
            $item = new SaleDetail();
            $item
                ->setCodProducto(strval($xItem->Codigo)) //codigo del producto
                ->setUnidad('NIU') // unidad de medida (Unidad - Catalog. 03) - usaremos NIU = número de unidades internacionales
                ->setDescripcion(strval($xItem->Descripcion)) //Descripcion del producto o servicio
                ->setCantidad(floatval($xItem->Cantidad)) //cantidad
                ->setMtoValorUnitario(floatval($xItem->ValorUnitario)) // valor unitario sin igv
                ->setMtoValorVenta(floatval($xItem->SubTotal)) //producto de la cantidad con el valor unitario sin igv
                ->setMtoBaseIgv(floatval($xItem->SubTotal)) //monto sin igv
                ->setPorcentajeIgv(18) // 18%
                ->setIgv(floatval($xItem->Igv)) //igv total
                ->setTipAfeIgv('10') // Gravado Op. Onerosa - Catalog. 07
                ->setTotalImpuestos(floatval($xItem->Igv)) // Suma de impuestos en el detalle
                ->setMtoPrecioUnitario(floatval($xItem->PrecioUnitario)); //precio unitario con igv
            array_push($items, $item);
        } else {
            $Respuesta = Resp("", "ERROR", "Faltan datos en uno o mas Items de la Nota de Credito", "", "");
            envio_json($Respuesta);
            exit();
        }
    }
    if (!empty($items)) {
        /* Insertamos los Items */
        $note->setDetails($items);
    } else {
        $Respuesta = Resp("", "ERROR", "No existe información de los Items de la Nota de Credito", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp("", "ERROR", "No existen Items en la Nota de Credito", "", "");
    envio_json($Respuesta);
    exit();
}

/* GENERAR XML, FIRMARLO Y ENVIAR A SUNAT */
$result = $see->send($note);

/* Validamos si el directorio Existe o caso contrario es creado*/
$fileDir = __DIR__ . '/../../../data/files/' . $empresa->Ruc.'/notascredito';
if (!file_exists($fileDir)) {
    mkdir($fileDir, 0777, true);
}

/* Guardar XML firmado digitalmente */
$dir = $fileDir . '/' . $note->getName() . '.xml';
file_put_contents(
    $dir,
    $see->getFactory()->getLastXml()
);

/* Verificamos que la conexión con SUNAT fue exitosa. */
if (!$result->isSuccess()) {
    $Respuesta = Resp($result->getError()->getCode(), "CONNECTION", $result->getError()->getMessage(), "", $note->getName());
    envio_json($Respuesta);
    exit();
}

/* Guardamos el CDR */
$dir_cdr = $fileDir . '/' . 'R-' . $note->getName() . '.zip';
file_put_contents($dir_cdr, $result->getCdrZip());

/* Verificamos el CDR */
$cdr = $result->getCdrResponse();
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
$Respuesta = Resp($code, $estado, $descripcion, $observaciones, $note->getName());
envio_json($Respuesta);
