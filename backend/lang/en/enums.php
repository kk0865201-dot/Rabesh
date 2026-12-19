<?php

return [
    'role' => ['customer' => 'Customer', 'merchant' => 'Merchant', 'driver' => 'Delivery driver', 'admin' => 'Administrator'],
    'account_status' => ['active' => 'Active', 'pending' => 'Pending verification', 'suspended' => 'Suspended'],
    'part_status' => ['published' => 'Published', 'withdrawn' => 'Withdrawn', 'suspended' => 'Suspended'],
    'condition_grade' => ['excellent' => 'Excellent', 'good' => 'Good', 'fair' => 'Fair', 'for_repair' => 'For repair'],
    'fuel_type' => ['petrol' => 'Petrol', 'diesel' => 'Diesel', 'hybrid' => 'Hybrid', 'electric' => 'Electric', 'lpg' => 'LPG'],
    'order_status' => [
        'pending' => 'Pending', 'accepted' => 'Accepted', 'prepared' => 'Prepared', 'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'returned' => 'Returned',
    ],
    'delivery_status' => [
        'assigned' => 'Assigned', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered',
        'failed_attempt' => 'Failed attempt', 'returned' => 'Returned',
    ],
];
