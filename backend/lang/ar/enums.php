<?php

return [
    'role' => ['customer' => 'زبون', 'merchant' => 'تاجر', 'driver' => 'سائق توصيل', 'admin' => 'مدير النظام'],
    'account_status' => ['active' => 'نشط', 'pending' => 'في انتظار التحقق', 'suspended' => 'موقوف'],
    'part_status' => ['published' => 'منشور', 'withdrawn' => 'مسحوب', 'suspended' => 'موقوف'],
    'condition_grade' => ['excellent' => 'ممتازة', 'good' => 'جيدة', 'fair' => 'مقبولة', 'for_repair' => 'تحتاج إصلاحًا'],
    'fuel_type' => ['petrol' => 'بنزين', 'diesel' => 'ديزل', 'hybrid' => 'هجين', 'electric' => 'كهرباء', 'lpg' => 'غاز'],
    'order_status' => [
        'pending' => 'قيد الانتظار', 'accepted' => 'مقبول', 'prepared' => 'جاهز', 'out_for_delivery' => 'خرج للتوصيل',
        'delivered' => 'تم التسليم', 'rejected' => 'مرفوض', 'cancelled' => 'ملغى', 'returned' => 'مرتجع',
    ],
    'delivery_status' => [
        'assigned' => 'مُسند', 'out_for_delivery' => 'خرج للتوصيل', 'delivered' => 'تم التسليم',
        'failed_attempt' => 'محاولة فاشلة', 'returned' => 'مرتجع',
    ],
];
