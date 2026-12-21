<?php

return [
    'non_purchasable_item' => 'Modelul ":class" nu implementează interfața de achiziționare.',
    'cart_line_id_mismatch' => 'Această linie din coș nu aparține acestui coș',
    'invalid_cart_line_quantity' => 'Cantitatea așteptată trebuie să fie cel puțin 1, s-a găsit: :quantity.',
    'maximum_cart_line_quantity' => 'Cantitatea nu poate depăși :quantity.',
    'carts.invalid_action' => 'Acțiunea pentru coș este invalidă',
    'carts.shipping_missing' => 'Este necesară o adresă de livrare',
    'carts.billing_missing' => 'Este necesară o adresă de facturare',
    'carts.billing_incomplete' => 'Adresa de facturare este incompletă',
    'carts.order_exists' => 'Există deja o comandă pentru acest coș',
    'carts.discount_usage_limit_reached' => 'Reducerea ":name" a atins limita de utilizare',
    'carts.shipping_option_missing' => 'Opțiune de livrare lipsă',
    'carts.line_unavailable' => 'Un articol din acest coș nu mai este disponibil (:identifier)',
    'carts.line_not_purchasable' => ':identifier nu poate fi cumpărat în acest canal sau de grupul tău de clienți',
    'missing_currency_price' => 'Nu există un preț pentru moneda ":currency"',
    'minimum_quantity' => 'Trebuie să adăugați cel puțin :quantity articole.',
    'quantity_increment' => 'Cantitatea :quantity trebuie să fie în multipli de :increment',
    'fieldtype_missing' => 'FieldType ":class" nu există',
    'invalid_fieldtype' => 'Clasa ":class" nu implementează interfața FieldType.',
    'discounts.invalid_type' => 'Colecția trebuie să conțină doar ":expected", s-a găsit ":actual"',
    'disallow_multiple_cart_orders' => 'Un coș poate avea asociată doar o singură comandă.',
];
