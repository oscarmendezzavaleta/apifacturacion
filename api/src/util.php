<?php
function validar_fecha($fechaTime)
{
    $fecha = explode(' ', $fechaTime);
    $valores = explode('-', $fecha[0]);
    if (count($valores) == 3 && checkdate($valores[1], $valores[2], $valores[0])) {
        return true;
    }
    return false;
}

/* FUNCION PARA ENVIAR LA RESPUESTA */
function Resp($cod = null, $state = null, $descrip = null, $obser = null, $cdr = null)
{
    $Resp = array();
    $Resp['Codigo'] = $cod;
    $Resp['Estado'] = $state;
    $Resp['Descripcion'] = $descrip;
    $Resp['Observaciones'] = $obser;
    $Resp['Cdr'] = $cdr;

    return $Resp;
}

function Resp2($cod = null, $state = null, $descrip = null, $obser = null, $ticket = null)
{
    $Resp = array();
    $Resp['Codigo'] = $cod;
    $Resp['Estado'] = $state;
    $Resp['Descripcion'] = $descrip;
    $Resp['Observaciones'] = $obser;
    $Resp['Ticket'] = $ticket;

    return $Resp;
}

/* FUNCION PARA CONSUMIR API Y ENVIAR DATOS MEDIANTE POST */
function file_post_contents($url, $data, $username = null, $password = null)
{
    // $postdata = http_build_query($data);

    $opts = array(
        'http' => array(
            'method'  => 'POST',
            'header'  => 'Content-type: application/x-www-form-urlencoded',
            'content' => $data
        )
    );

    if ($username && $password) {
        $opts['http']['header'] = ("Authorization: Basic " . base64_encode("$username:$password"));
    }

    $context = stream_context_create($opts);
    return file_get_contents($url, false, $context);
}

function envio_json($datos){
    header("Access-Control-Allow-Origin: *");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: PUT, GET, POST, DELETE, OPTIONS');
    header("Access-Control-Allow-Headers: X-Requested-With");
    header('Content-Type: text/html; charset=utf-8');
    header('P3P: CP="IDC DSP COR CURa ADMa OUR IND PHY ONL COM STA"');
    echo json_encode($datos ,JSON_UNESCAPED_UNICODE);
 }

function Valida_Doc_Client($tip_doc = null)
{
    switch ($tip_doc) {
        case 'DNI':
            $tipoDoc = '1'; //indica que el documento debe de ser DNI - CATALAGO 06            
            break;

        case 'PASAPORTE':
            $tipoDoc = '7'; //indica que el documento debe de ser PASAPORTE - CATALAGO 06
            break;

        case 'CARNET DE EXTRANJERIA':
            $tipoDoc = '4'; //indica que el documento debe de ser CARNET DE EXTRANJERIA - CATALAGO 06
            break;

        case 'RUC':
            $tipoDoc = '6'; //indica que el documento debe de ser RUC - CATALAGO 06           
            break;

        default:
            $tipoDoc = 'X';
            break;
    }

    return $tipoDoc;
}

function Valida_NumDoc_Client($tip_doc = null, $num_doc = null)
{
    switch ($tip_doc) {
        case 'DNI':
            if (strlen(str_replace(' ', '', $num_doc)) === 8) {
                $x = true;
            } else {
                $x = false;
            }
            break;

        case 'PASAPORTE':
            if (strlen(str_replace(' ', '', $num_doc)) === 12) {
                $x = true;
            } else {
                $x = false;
            }
            break;

        case 'CARNET DE EXTRANJERIA':
            if (strlen(str_replace(' ', '', $num_doc)) === 12) {
                $x = true;
            } else {
                $x = false;
            }
            break;

        case 'RUC':
            if (strlen(str_replace(' ', '', $num_doc)) === 11) {
                $x = true;
            } else {
                $x = false;
            }
            break;

        default:
            $x = false;
            break;
    }

    return $x;
}
