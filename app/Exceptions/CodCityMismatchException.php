<?php

namespace App\Exceptions;

/**
 * Raised when a buyer attempts Postpaid (COD) checkout for a shop in a different city.
 */
class CodCityMismatchException extends DomainException
{
    public function __construct(string $shopName, string $shopCity, string $shippingCity)
    {
        parent::__construct(
            __('app.errors.cod_city_mismatch', [
                'shop' => $shopName,
                'shop_city' => $shopCity,
                'buyer_city' => $shippingCity,
            ]),
            'COD_CITY_MISMATCH',
            422,
            [
                'shop' => $shopName,
                'shop_city' => $shopCity,
                'shipping_city' => $shippingCity,
            ],
        );
    }
}
