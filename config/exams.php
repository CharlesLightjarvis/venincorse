<?php

declare(strict_types=1);

/*
| Exam preparation ("prépa examen"): a short group or one-on-one course training for one certificate (Goethe,
| ÖSD or TELC) at one level, on all its parts or only the written or oral ones. Training sessions come first,
| then the mock exams. Prices are per person, computed from the catalog below and copied onto each group when
| it is created, so a later change here never alters what already-booked students pay. Paid in full only.
*/

return [
    'currency' => 'EUR',
    'hold_minutes' => 45,
    'withdrawal_days' => 14,
    'session_minutes' => 90,
    'session_start_hours' => range(7, 20),
    'paces' => [
        'regular' => ['weekdays' => [2, 4]],
        'intensive' => ['weekdays' => [1, 2, 3, 4, 5]],
    ],
    // Training sessions of a full preparation; the written and oral ones keep a share of them.
    'training_sessions' => ['a1' => 4, 'a2' => 6, 'b1' => 10, 'b2' => 10],
    'scope_training_ratio' => ['full' => 1, 'written' => 0.6, 'oral' => 0.4],
    // A full B1 or B2 preparation ends with two mock exams, every other one with a single mock exam.
    'mock_sessions' => ['full_b1_b2' => 2, 'default' => 1],
    'prices' => [
        'base_cents' => [
            'a1' => ['group' => 17000, 'solo' => 35000],
            'a2' => ['group' => 24000, 'solo' => 49000],
            'b1' => ['group' => 43000, 'solo' => 89000],
            'b2' => ['group' => 46000, 'solo' => 95000],
        ],
        'provider_extra_cents' => [
            'osd' => ['group' => 0, 'solo' => 0],
            'goethe' => ['group' => 2000, 'solo' => 4000],
            'telc' => ['group' => 1000, 'solo' => 2000],
        ],
        'scope_ratio' => ['full' => 1, 'written' => 0.65, 'oral' => 0.45],
    ],
];
