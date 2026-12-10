<?php

return [
    'basic' => [
        'name' => 'Basic',
        'amount' => 0,
        'currency' => 'INR',
        'billing' => 'Free',
        'daily_limit' => 10,
    ],
    'advanced' => [
        'name' => 'Advanced',
        'amount' => 4900,
        'currency' => 'INR',
        'billing' => 'Monthly',
        'daily_limit' => 50,
        'razorpay_period' => 'monthly',
        'razorpay_interval' => 1,
        'subscription_cycles' => 1200,
    ],
    'enterprise' => [
        'name' => 'Enterprise',
        'amount' => 19900,
        'currency' => 'INR',
        'billing' => 'Yearly',
        'daily_limit' => null,
        'razorpay_period' => 'yearly',
        'razorpay_interval' => 1,
        'subscription_cycles' => 100,
    ],
];
