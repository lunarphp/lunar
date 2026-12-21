<?php

return [
    'non_purchasable_item' => 'النموذج ":class" لا يدعم واجهة الشراء (Purchasable).',
    'cart_line_id_mismatch' => 'عنصر السلة هذا لا ينتمي إلى هذه السلة.',
    'invalid_cart_line_quantity' => 'يجب أن تكون الكمية 1 على الأقل، تم العثور على ":quantity".',
    'maximum_cart_line_quantity' => 'لا يمكن أن تتجاوز الكمية :quantity.',
    'carts.invalid_action' => 'إجراء السلة غير صالح.',
    'carts.shipping_missing' => 'عنوان الشحن مطلوب.',
    'carts.billing_missing' => 'عنوان الفوترة مطلوب.',
    'carts.billing_incomplete' => 'عنوان الفوترة غير مكتمل.',
    'carts.order_exists' => 'يوجد طلب مرتبط بهذه السلة بالفعل.',
    'carts.discount_usage_limit_reached' => 'وصل الخصم ":name" إلى الحد الأقصى لعدد مرات الاستخدام',
    'carts.shipping_option_missing' => 'خيار الشحن مفقود.',
    'carts.line_unavailable' => 'أحد عناصر هذه السلة لم يعد متاحاً (:identifier).',
    'carts.line_not_purchasable' => 'العنصر :identifier لا يمكن شراؤه في هذه القناة أو من قبل مجموعة العملاء الخاصة بك.',
    'missing_currency_price' => 'لا يوجد سعر للعملة ":currency".',
    'minimum_quantity' => 'يجب إضافة حد أدنى قدره :quantity من العناصر.',
    'quantity_increment' => 'يجب أن تكون الكمية :quantity بمضاعفات قدرها :increment.',
    'fieldtype_missing' => 'نوع الحقل ":class" غير موجود.',
    'invalid_fieldtype' => 'الصنف ":class" لا يطبق واجهة FieldType.',
    'discounts.invalid_type' => 'يجب أن تحتوي التشكيلة فقط على ":expected"، وتم العثور على ":actual".',
    'disallow_multiple_cart_orders' => 'لا يمكن ربط أكثر من طلب واحد بالسلة.',
];
