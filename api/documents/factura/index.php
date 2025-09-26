<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\FormaPagos\FormaPago;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/../../src/util.php';

/* Determinamos la Zona Horaria */
$dtz = new DateTimeZone("America/Lima");

/* Estructura de la Factura */
$invoice = new Invoice();
$invoice
    ->setUblVersion('2.1')
    ->setTipoOperacion('0101') //VALOR FIJO - CATALAGO 51
    ->setTipoDoc('01'); // VALOR FIJO en caso de Factura - CATALAGO 01

/* Obtenemos Los DATOS Post */
$json_Factura = file_get_contents('php://input');
if ($json_Factura) {
    $factura = json_decode($json_Factura);
} else {
    $Respuesta = Resp("", "ERROR", "No Existen datos para procesar", "", "");
    envio_json($Respuesta);
    exit();
}

/* OBTENEMOS EMPRESA PARA CONFIGURACIONES */
if (isset($factura->Empresa)) {
    $empresa = $factura->Empresa;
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

$invoice->setCompany($company); //DATOS DE LA EMPRESA QUE EMITE EL COMPROBANTE 

/* validamos y completamos los DATOS DEL CLIENTE */
if (
    isset($factura->Cliente) &&
    isset($factura->Cliente->Nombre) &&
    isset($factura->Cliente->TipoDoc) &&
    isset($factura->Cliente->NumDoc)
) {
    if ($factura->Cliente->TipoDoc === "RUC") {
        /* INSERTAMOS DATOS DEL CLIENTE JURIDICO O NATURAL CON NEGOCIO */
        $invoice->setClient(
            (new Client())
                ->setTipoDoc('6') //indica que el documento debe de ser ruc - CATALAGO 06
                ->setNumDoc(strval($factura->Cliente->NumDoc))
                ->setRznSocial(strval($factura->Cliente->Nombre))
        );
    } else {
        $Respuesta = Resp("", "ERROR", "El numero de documento de identidad del Cliente debe ser RUC", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp("", "ERROR", "Faltan Datos del Cliente", "", "");
    envio_json($Respuesta);
    exit();
}

/* Validamos y Completamos los datos generales de la FACTURA */
if (
    isset($factura->Serie) &&
    isset($factura->Correlativo) &&
    isset($factura->FechaEmision) &&
    isset($factura->FechaVencimiento) &&
    isset($factura->Moneda) &&
    isset($factura->SubTotal) &&
    isset($factura->Igv) &&
    isset($factura->Total) &&
    isset($factura->MontoLetras)
) {
    $invoice
        ->setSerie(strval($factura->Serie)) //serie del documento
        ->setCorrelativo(strval($factura->Correlativo)) //correlativo del documento 
        ->setTipoMoneda(strval($factura->Moneda)) // if(nuevo sol)-> PEN ELSE IF(US DOLLAR) -> USD
        ->setMtoOperGravadas(floatval($factura->SubTotal)) //MONTO TOTAL SIN IGV DE OPERACIONES QUE SERÁN AFECTAS AL IGV
        ->setMtoIGV(floatval($factura->Igv)) //IGV TOTAL
        ->setTotalImpuestos(floatval($factura->Igv)) //IGV TOTAL
        ->setValorVenta(floatval($factura->SubTotal)) //MONTO TOTAL SIN IGV
        ->setSubTotal(floatval($factura->Total)) //MONTO CON IGV
        ->setMtoImpVenta(floatval($factura->Total))
        ->setLegends([
            (new Legend())
                ->setCode('1000') // VALOR FIJO (Monto en letras - Catalog. 52)
                ->setValue(strval($factura->MontoLetras))
        ]);
    if (validar_fecha($factura->FechaEmision) && validar_fecha($factura->FechaVencimiento)) {
        $invoice
            ->setFechaEmision(new DateTime($factura->FechaEmision, $dtz))
            ->setFecVencimiento(new DateTime($factura->FechaVencimiento, $dtz));
    } else {
        $Respuesta = Resp("", "ERROR", "Formato Incorrecto en la Fecha de Factura", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp("", "ERROR", "Faltan datos generales de la Factura", "", "");
    envio_json($Respuesta);
    exit();
}

/* Validamos la Forma de Pago - en caso de ser al credito es necesario determinar las cuotas */
if (isset($factura->FormaPago->Tipo)) {
    $FormPago = $factura->FormaPago->Tipo;
    switch ($FormPago) {
        case 'Credito':
            if (isset($factura->FormaPago->Monto)) {
                /* insertamos forma de pago al credito */
                $invoice->setFormaPago(new FormaPago($FormPago, floatval($factura->FormaPago->Monto)));
                if (isset($factura->FormaPago->Cuotas)) {
                    $cuotas = [];
                    $sumCuotas = floatval($factura->FormaPago->Monto);
                    foreach ($factura->FormaPago->Cuotas as $cuota) {
                        if (
                            isset($cuota->MontoCuota) &&
                            isset($cuota->FechaPagoCuota)
                        ) {
                            $cuo = new Cuota();
                            $cuo->setMonto(floatval($cuota->MontoCuota));
                            /* validamos la fecha */
                            if (validar_fecha($cuota->FechaPagoCuota)) {
                                $cuo->setFechaPago(new DateTime($cuota->FechaPagoCuota, $dtz));
                            } else {
                                $Respuesta = Resp("", "ERROR", "Formato Incorrecto de la Fecha de cuota de pago", "", "");
                                envio_json($Respuesta);
                                exit();
                            }
                            array_push($cuotas, $cuo);
                            $sumCuotas = $sumCuotas - floatval($cuota->MontoCuota);
                        } else {
                            $Respuesta = Resp("", "ERROR", "Faltan datos en una o mas cuotas de pago", "", "");
                            envio_json($Respuesta);
                            exit();
                        }
                    }
                    /* Validamos la suma de las cuotas */
                    if ($sumCuotas == 0) {
                        if (!empty($cuotas)) {
                            /* Insertamos las cuotas */
                            $invoice->setCuotas($cuotas);
                        } else {
                            $Respuesta = Resp("", "ERROR", "Si el tipo de transaccion es al Credito debe existir al menos información de una cuota de pago", "", "");
                            envio_json($Respuesta);
                            exit();
                        }
                    } else {
                        $Respuesta = Resp("", "ERROR", "La Suma total de las cuotas no coincide con el Monto neto pendiente de pago: " . strval($sumCuotas), "", "");
                        envio_json($Respuesta);
                        exit();
                    }
                } else {
                    $Respuesta = Resp("", "ERROR", "No existen cuotas de pago", "", "");
                    envio_json($Respuesta);
                    exit();
                }
            } else {
                $Respuesta = Resp("", "ERROR", "Si el tipo de transaccion es al Credito debe consignarse el Monto neto pendiente de pago", "", "");
                envio_json($Respuesta);
                exit();
            }
            break;

        case 'Contado':
            /* insertamos forma de pago al contado */
            $invoice->setFormaPago(new FormaPago($FormPago, null));
            break;

        default:
            $Respuesta = Resp("", "ERROR", "Método de Pago Incorrecto", "", "");
            envio_json($Respuesta);
            exit();
            break;
    }
} else {
    $Respuesta = Resp("", "ERROR", "Falta Método de Pago", "", "");
    envio_json($Respuesta);
    exit();
}

/* Validamos y Cargamos los items */
if (isset($factura->Detalle)) {
    $items = [];
    foreach ($factura->Detalle as $xItem) {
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
            $Respuesta = Resp("", "ERROR", "Faltan datos en uno o mas Items de la Factura", "", "");
            envio_json($Respuesta);
            exit();
        }
    }
    if (!empty($items)) {
        /* Insertamos los Items */
        $invoice->setDetails($items);
    } else {
        $Respuesta = Resp("", "ERROR", "No existe información de los Items de la Factura", "", "");
        envio_json($Respuesta);
        exit();
    }
} else {
    $Respuesta = Resp("", "ERROR", "No existen Items en la Factura", "", "");
    envio_json($Respuesta);
    exit();
}


/* GENERAR XML, FIRMARLO Y ENVIAR A SUNAT */
$result = $see->send($invoice);

/* Validamos si el directorio Existe o caso contrario es creado*/
$fileDir = __DIR__ . '/../../../data/files/' . $empresa->Ruc.'/facturas';
if (!file_exists($fileDir)) {
    mkdir($fileDir, 0777, true);
}

/* Guardar XML firmado digitalmente */
$dir = $fileDir . '/' . $invoice->getName() . '.xml';
file_put_contents(
    $dir,
    $see->getFactory()->getLastXml()
);

/* Verificamos que la conexión con SUNAT fue exitosa. */
if (!$result->isSuccess()) {
    $Respuesta = Resp($result->getError()->getCode(), "CONNECTION", $result->getError()->getMessage(), "", $invoice->getName());
    envio_json($Respuesta);
    exit();
}

/* Guardamos el CDR */
$dir_cdr = $fileDir . '/' . 'R-' . $invoice->getName() . '.zip';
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
$Respuesta = Resp($code, $estado, $descripcion, $observaciones, $invoice->getName());
envio_json($Respuesta);
