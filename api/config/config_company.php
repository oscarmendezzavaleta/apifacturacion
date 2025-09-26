<?php

use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
require_once __DIR__ . '/../config/db.php';

$company = new Company();

// switch ($empresa) {
//     case "GQFARMA":
//         $company->setRuc('20608245163')
//             ->setNombreComercial('UNICLINIC')
//             ->setRazonSocial('UNISANA S.A.C.')
//             ->setAddress((new Address())
//                 ->setUbigueo('130101')
//                 ->setDistrito('Trujillo')
//                 ->setProvincia('Trujillo')
//                 ->setDepartamento('La Libertad')
//                 ->setUrbanizacion('SANTA INES')
//                 ->setCodLocal('0000') //CODIGO FIJO
//                 ->setDireccion('CAL.LOS RUBIES NRO. 225'));
//         break;

   
        
//     default:
//         $company->setRuc('20123456789')
//             ->setNombreComercial($empresa)
//             ->setRazonSocial('DEVELOPER S.A.C.')
//             ->setAddress((new Address())
//                 ->setUbigueo('150101')
//                 ->setDistrito('LIMA')
//                 ->setProvincia('LIMA')
//                 ->setDepartamento('LIMA')
//                 ->setUrbanizacion('CASUARINAS')
//                 ->setCodLocal('0000')
//                 ->setDireccion('AV. NEW DEÁL 123'));
//         break;
// }

// echo "<pre>";
// print_r($empresa);
// echo "</pre>";
// exit;

 try {
    // $empresa contiene el RUC según el JSON de entrada
    $ruc = isset($empresa->Ruc) ? strval($empresa->Ruc) : '';
    if ($ruc === '') {
        throw new RuntimeException('RUC (Empresa) no especificado');
    }

    // $pdo = get_pdo();
    // $stmt = $pdo->prepare(
    //     "SELECT Emp_cNumRuc AS ruc,
    //             Emp_cNombreLargo AS razon_social,
    //             Emp_cNombreCorto AS nombre_comercial,
    //             Ubigeo AS ubigeo,
    //             distrito,
    //             provincia,
    //             departamento,
    //             Emp_cCodSuc AS cod_local,
    //             Emp_cDireccion AS direccion
    //      FROM EMPRESAX WHERE Emp_cNumRuc = :ruc"
    // );
    // $stmt->execute([':ruc' => $ruc]);
    // $row = $stmt->fetch();

    if ($empresa) {
        $company->setRuc(trim($empresa->Ruc))
        ->setNombreComercial(!empty(trim($empresa->NombreComercial ?? '')) ? trim($empresa->NombreComercial) : trim($empresa->RazonSocial ?? ''))
            ->setRazonSocial(trim($empresa->RazonSocial))
            ->setAddress((new Address())
                ->setUbigueo(trim($empresa->Direccion->Ubigeo ?? '130101'))
                ->setDistrito(trim($empresa->Direccion->Distrito ?? 'TRUJILLO'))
                ->setProvincia(trim($empresa->Direccion->Provincia ?? 'TRUJILLO'))
                ->setDepartamento(trim($empresa->Direccion->Departamento ?? 'LA LIBERTAD'))
                ->setUrbanizacion(trim($empresa->Direccion->Urbanizacion ?? ''))
                ->setCodLocal(!empty(trim($empresa->Direccion->CodLocal ?? '')) ? trim($empresa->Direccion->CodLocal) : '0000')
                ->setDireccion(trim($empresa->Direccion->Direccion ?? '')));
    } else {
        // Fallback si no existe en el JSON
        $company->setRuc($ruc ?: '20123456789')
            ->setNombreComercial('DEVELOPER')
            ->setRazonSocial('DEVELOPER S.A.C.')
            ->setAddress((new Address())
                ->setUbigueo('150101')
                ->setDistrito('LIMA')
                ->setProvincia('LIMA')
                ->setDepartamento('LIMA')
                ->setUrbanizacion('CASUARINAS')
                ->setCodLocal('0000')
                ->setDireccion('AV. NEW DEAL 123'));
    }
} catch (Throwable $e) {
    // Fallback por error
    $company->setRuc('20123456789')
        ->setNombreComercial('DEVELOPER')
        ->setRazonSocial('DEVELOPER S.A.C.')
        ->setAddress((new Address())
            ->setUbigueo('150101')
            ->setDistrito('LIMA')
            ->setProvincia('LIMA')
            ->setDepartamento('LIMA')
            ->setUrbanizacion('CASUARINAS')
            ->setCodLocal('0000')
            ->setDireccion('AV. NEW DEAL 123'));
}

return $company;