<?php

return [
    'insufficient_stock' => 'The available quantity of ":title" is not enough.',
    'invalid_transition' => 'This status change is not allowed.',
    'push_titles' => [
        'new_order' => 'New order',
        'return_reminder' => 'Return reminder',
        'return_due_today' => 'Return due today',
        'return_overdue' => 'Overdue book',
    ],
    'notifications' => [
        'new_order' => ':borrower_name placed a new order (#:order_id).',
        'return_reminder' => 'Return ":book_title" in :days_left day(s).',
        'return_due_today' => 'Return ":book_title" today.',
        'return_overdue' => '":book_title" is overdue. Please return it as soon as possible.',
    ],
];
