<?php

use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;

$company = new Company();

switch ($empresa) {
    case "GQFARMA":
        $company->setRuc('20608245163')
            ->setNombreComercial('UNICLINIC')
            ->setRazonSocial('UNISANA S.A.C.')
            ->setAddress((new Address())
                ->setUbigueo('130101')
                ->setDistrito('Trujillo')
                ->setProvincia('Trujillo')
                ->setDepartamento('La Libertad')
                ->setUrbanizacion('SANTA INES')
                ->setCodLocal('0000') //CODIGO FIJO
                ->setDireccion('CAL.LOS RUBIES NRO. 225'));
        break;

   
        
    default:
        $company->setRuc('20123456789')
            ->setNombreComercial($empresa)
            ->setRazonSocial('DEVELOPER S.A.C.')
            ->setAddress((new Address())
                ->setUbigueo('150101')
                ->setDistrito('LIMA')
                ->setProvincia('LIMA')
                ->setDepartamento('LIMA')
                ->setUrbanizacion('CASUARINAS')
                ->setCodLocal('0000')
                ->setDireccion('AV. NEW DEÁL 123'));
        break;
}

return $company;
