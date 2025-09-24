<?php

declare(strict_types=1);

namespace Greenter\Model\Sale\FormaPagos;

use Greenter\Model\Sale\PaymentTerms;

class FormaPago extends PaymentTerms
{
    /**
     * FormaPago constructor.
     * @param string|null $tipo
     * @param float|null $monto
     */
    public function __construct(?string $tipo = null, ?float $monto = null)
    {
        $this->tipo = $tipo;
        $this->monto = $monto;
    }
}