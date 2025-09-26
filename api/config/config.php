<?php

use Greenter\Ws\Services\SunatEndpoints;
use Greenter\See;
use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;
require_once __DIR__ . '/../config/db.php';

$see = new See();

// switch ($empresa) {
//     case "GQFARMA":
//         $pfx = file_get_contents(__DIR__ . '/../src/certificados/Certificado_' . $empresa . '.pfx');
//         $password = 'Peru@Peru';
//         $certificate = new X509Certificate($pfx, $password);
//         $see->setCertificate($certificate->export(X509ContentType::PEM));
//         $see->setService(SunatEndpoints::FE_BETA);
//         $see->setClaveSOL('20000000001', 'MODDATOS', 'moddatos'); //RUC, USUARIO, PASSWORD
//         break;

   
//     default:
//         $see->setCertificate(file_get_contents(__DIR__ . '/../src/certificados/cert_developer.pem'));
//         $see->setService(SunatEndpoints::FE_BETA);
//         $see->setClaveSOL('20000000001', 'MODDATOS', 'moddatos');
//         break;
// }

 try {
    // $empresa contiene el RUC según el JSON de entrada
    // $ruc = isset($empresa) ? strval($empresa) : '';
    // echo "<pre>";
    // print_r($empresa);
    // echo "</pre>";
    // exit;

    $ruc = isset($empresa->Ruc) ? strval($empresa->Ruc) : '';
    if ($ruc === '') {
        throw new RuntimeException('RUC (Empresa) no especificado');
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "SELECT CertPath AS cert_path,
                CertPassword AS cert_password,
                SolUser AS sol_usuario,
                SolPassword AS sol_password,
                Emp_cNumRuc AS sol_ruc,
                CASE WHEN Emp_cEstado = 'P' THEN 'FE_PRODUCCION' ELSE 'FE_BETA' END AS sunat_endpoint
         FROM EMPRESAX WHERE Emp_cNumRuc = :ruc"
    );
    $stmt->execute([':ruc' => $ruc]);
    $row = $stmt->fetch();

    // echo "<pre>";
    // print_r($row);
    // echo "</pre>";
    // exit;

     if ($row) {
        $certPath = $row['cert_path'];
        if (!$certPath || !file_exists($certPath)) {
            $alt = __DIR__ . '/../src/certificados/' . basename((string)$certPath);
            if (file_exists($alt)) {
                $certPath = $alt;
            }
        }

        // Inferir tipo según extensión: .pfx/.p12 => PFX, si no => PEM
        $ext = strtolower(pathinfo((string)$certPath, PATHINFO_EXTENSION));
        if ($ext === 'pfx' || $ext === 'p12') {
            $pfx = file_get_contents($certPath);
            $password = (trim($row['cert_password']) ?? '');
            if ($password === '') {
                $password = getenv('CERT_PFX_PASSWORD') ?: '';
            }
            $certificate = new X509Certificate($pfx, $password);
            $see->setCertificate($certificate->export(X509ContentType::PEM));
        } else {
            $see->setCertificate(file_get_contents($certPath));
        }

        $endpoint = (strtoupper((string)trim($row['sunat_endpoint'])) === 'FE_PRODUCCION') ? SunatEndpoints::FE_PRODUCCION : SunatEndpoints::FE_BETA;
        $see->setService($endpoint);

        $see->setClaveSOL(
            (trim($row['sol_ruc']) ?: $ruc),
            (trim($row['sol_usuario']) ?: 'MODDATOS'),
            (trim($row['sol_password']) ?: 'moddatos')
        );
    } else {
         return [
            'error' => true,
            'code' => 'EMPRESA_NO_REGISTRADA',
            'message' => 'La empresa (RUC) no está registrada en la base de datos.'
         ];
     }
} catch (Throwable $e) {
    return [
        'error' => true,
        'code' => 'CONFIG_ERROR',
        'message' => $e->getMessage()
    ];
}

return $see;
