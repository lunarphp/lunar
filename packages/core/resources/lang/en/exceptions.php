<?php

return [
    'non_purchasable_item' => 'The ":class" model does not implement the purchasable interface.',
    'cart_line_id_mismatch' => 'This cart line does not belong to this cart',
    'invalid_cart_line_quantity' => 'Expected quantity to be at least "1", ":quantity" found.',
    'maximum_cart_line_quantity' => 'Quantity cannot exceed :quantity.',
    'carts.invalid_action' => 'The cart action was invalid',
    'carts.shipping_missing' => 'A shipping address is required',
    'carts.billing_missing' => 'A billing address is required',
    'carts.billing_incomplete' => 'The billing address is incomplete',
    'carts.order_exists' => 'An order for this cart already exists',
    'carts.discount_usage_limit_reached' => 'The discount ":name" has reached its usage limit',
    'carts.shipping_option_missing' => 'Missing Shipping Option',
    'carts.line_unavailable' => 'A line in this cart is no longer available (:identifier)',
    'carts.line_not_purchasable' => ':identifier cannot be purchased in this channel or by your customer group',
    'missing_currency_price' => 'No price for currency ":currency" exists',
    'minimum_quantity' => 'You must add a minimum of :quantity items.',
    'quantity_increment' => 'Quantity :quantity must be in increments of :increment',
    'fieldtype_missing' => 'FieldType ":class" does not exist',
    'invalid_fieldtype' => 'Class ":class" does not implement the FieldType interface.',
    'discounts.invalid_type' => 'Collection must only contain ":expected", found ":actual"',
    'disallow_multiple_cart_orders' => 'Carts can only have one order associated to them.',
];
