<?php

namespace App\Exceptions;

/**
 * Raised when requested item quantity exceeds available locked product stock.
 */
class InsufficientStockException extends DomainException
{
    public function __construct(string $productName, int $availableStock)
    {
        parent::__construct(
            __('app.errors.insufficient_stock', ['product' => $productName, 'stock' => $availableStock]),
            'INSUFFICIENT_STOCK',
            409,
            ['product' => $productName, 'available_stock' => $availableStock],
        );
    }
}
