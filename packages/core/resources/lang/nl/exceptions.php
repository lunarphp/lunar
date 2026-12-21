<?php

return [
    'non_purchasable_item' => 'Het ":class" model implementeert de koopbare interface niet.',
    'cart_line_id_mismatch' => 'Deze winkelwagenregel behoort niet tot deze winkelwagen',
    'invalid_cart_line_quantity' => 'Verwachte hoeveelheid is minimaal "1", ":quantity" gevonden.',
    'maximum_cart_line_quantity' => 'Hoeveelheid mag niet meer zijn dan :quantity.',
    'carts.invalid_action' => 'De winkelwagenactie was ongeldig',
    'carts.shipping_missing' => 'Een verzendadres is vereist',
    'carts.billing_missing' => 'Een factuuradres is vereist',
    'carts.billing_incomplete' => 'Het factuuradres is onvolledig',
    'carts.order_exists' => 'Er bestaat al een bestelling voor deze winkelwagen',
    'carts.discount_usage_limit_reached' => 'De korting ":name" heeft het maximale aantal keer gebruik bereikt',
    'carts.shipping_option_missing' => 'Ontbrekende verzendoptie',
    'carts.line_unavailable' => 'Een regel in deze winkelwagen is niet meer beschikbaar (:identifier)',
    'carts.line_not_purchasable' => ':identifier kan niet worden gekocht in dit kanaal of door uw klantgroep',
    'missing_currency_price' => 'Er bestaat geen prijs voor valuta ":currency"',
    'minimum_quantity' => 'U moet minimaal :quantity items toevoegen.',
    'quantity_increment' => 'Hoeveelheid :quantity moet in stappen van :increment zijn',
    'fieldtype_missing' => 'FieldType ":class" bestaat niet',
    'invalid_fieldtype' => 'Klasse ":class" implementeert de FieldType interface niet.',
    'discounts.invalid_type' => 'Collectie moet alleen ":expected" bevatten, gevonden ":actual"',
    'disallow_multiple_cart_orders' => 'Winkelwagens kunnen slechts één bestelling hebben.',
];
