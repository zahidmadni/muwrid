<?php

return [
    'button' => 'تعديل الطلب',
    'title' => 'تعديل الطلب :number',
    'intro' => 'يمكنك تعديل هذا الطلب حتى يتم شحنه. يُحفظ كل تغيير في سجل النشاط.',
    'submit' => 'حفظ التغييرات',
    'submitting' => 'جارٍ الحفظ…',
    'fix_errors' => 'صحّح الحقول المميزة لحفظ الطلب.',
    'saved' => 'تم تحديث الطلب :number.',
    'unchanged' => 'لم يتغير شيء في الطلب :number.',
    'discount' => 'خصم −:amount',
    'items_locked_hint' => 'بدأ التجهيز أو تسليم المورد، لذلك لا يمكن تغيير المنتجات والكميات. يمكن تغيير الأسعار وباقي التفاصيل.',
    'items_locked' => 'لا يمكن تغيير المنتجات والكميات لأن التجهيز أو تسليم المورد قد بدأ.',
    'closed' => 'لا يمكن تعديل هذا الطلب لأنه شُحن أو أُغلق.',
    'outdated' => 'تغيّر هذا الطلب منذ أن فتحته. حدّث الصفحة وحاول مرة أخرى.',
    'total_limit' => 'يتجاوز الطلب الحد الأقصى للإجمالي.',
    'log' => [
        'title' => 'تعديل الطلب',
        'money' => ':amount ر.س',
        'added' => 'إضافة :name × :count',
        'removed' => 'إزالة :name × :count',
        'quantity' => 'كمية :name: من :from إلى :to',
        'price' => 'سعر :name: من :from إلى :to',
        'field' => ':field: من :from إلى :to',
        'fields' => [
            'reference' => 'المرجع', 'warehouse_id' => 'المستودع', 'receiver_name' => 'اسم المستلم', 'receiver_mobile' => 'جوال المستلم',
            'delivery_address' => 'عنوان التوصيل', 'required_delivery_date' => 'التوصيل المتوقع', 'payment_type' => 'نوع الدفع',
            'payment_method' => 'طريقة الدفع', 'payment_within_days' => 'الدفع خلال (أيام)', 'delivery_charges' => 'رسوم التوصيل',
            'cod_amount' => 'مبلغ الدفع عند الاستلام', 'notes' => 'ملاحظات', 'total' => 'إجمالي الطلب',
        ],
    ],
];
