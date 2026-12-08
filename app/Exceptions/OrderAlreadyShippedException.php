<?php

namespace App\Exceptions;

/**
 * Raised when a buyer attempts to cancel an order that has already been shipped, delivered, or cancelled.
 */
class OrderAlreadyShippedException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            __('app.errors.order_cancel_locked'),
            'ORDER_CANCEL_LOCKED',
            409,
        );
    }
}
