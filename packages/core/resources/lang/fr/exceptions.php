<?php

return [
    'non_purchasable_item' => 'Le modèle ":class" n\'implémente pas l\'interface pursachable.',
    'cart_line_id_mismatch' => 'Cette ligne de panier n\'appartient pas à ce panier',
    'invalid_cart_line_quantity' => 'La quantité attendue doit être au moins "1", ":quantity" trouvée.',
    'maximum_cart_line_quantity' => 'La quantité ne peut pas dépasser :quantity.',
    'carts.invalid_action' => 'L\'action du panier est invalide',
    'carts.shipping_missing' => 'Une adresse de livraison est requise',
    'carts.billing_missing' => 'Une adresse de facturation est requise',
    'carts.billing_incomplete' => 'L\'adresse de facturation est incomplète',
    'carts.order_exists' => 'Une commande pour ce panier existe déjà',
    'carts.discount_usage_limit_reached' => 'La remise ":name" a atteint sa limite d\'utilisation',
    'carts.shipping_option_missing' => 'Option d\'expédition manquante',
    'carts.line_unavailable' => 'Un article de ce panier n\'est plus disponible (:identifier)',
    'carts.line_not_purchasable' => ':identifier ne peut pas être acheté sur ce canal ni par votre groupe de clients',
    'missing_currency_price' => 'Aucun prix pour la devise ":currency" n\'existe',
    'minimum_quantity' => 'Vous devez ajouter un minimum de :quantity articles.',
    'quantity_increment' => 'La quantité :quantity doit être par incréments de :increment',
    'fieldtype_missing' => 'Le type de champ ":class" n\'existe pas',
    'invalid_fieldtype' => 'La classe ":class" n\'implémente pas l\'interface FieldType.',
    'discounts.invalid_type' => 'La collection doit contenir uniquement ":expected", trouvé ":actual"',
    'disallow_multiple_cart_orders' => 'Les paniers ne peuvent avoir qu\'une seule commande associée.',
];
