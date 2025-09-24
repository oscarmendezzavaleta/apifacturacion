<?php

use Greenter\Ws\Services\SunatEndpoints;
use Greenter\See;
use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;

$see = new See();

switch ($empresa) {
    case "GQFARMA":
        $pfx = file_get_contents(__DIR__ . '/../src/certificados/Certificado_' . $empresa . '.pfx');
        $password = 'Peru@Peru';
        $certificate = new X509Certificate($pfx, $password);
        $see->setCertificate($certificate->export(X509ContentType::PEM));
        $see->setService(SunatEndpoints::FE_BETA);
        $see->setClaveSOL('20000000001', 'MODDATOS', 'moddatos'); //RUC, USUARIO, PASSWORD
        break;

   
    default:
        $see->setCertificate(file_get_contents(__DIR__ . '/../src/certificados/cert_developer.pem'));
        $see->setService(SunatEndpoints::FE_BETA);
        $see->setClaveSOL('20000000001', 'MODDATOS', 'moddatos');
        break;
}

return $see;
