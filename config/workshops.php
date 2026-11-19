<?php

declare(strict_types=1);

/*
| Workshops ("ateliers"): short series of sessions on one theme at one level, in a group or one-on-one, one session
| a week. A grammar pack has a fixed number of sessions per level and a pack price; a practice workshop (Sprechen,
| Schreiben, Wortschatz) has 1 to `max_sessions` sessions chosen by the teacher, priced per session. Prices are per
| person and copied onto each group when it is created. Paid in full only.
*/

return [
    'currency' => 'EUR',
    'hold_minutes' => 45,
    'withdrawal_days' => 14,
    'max_sessions' => 6,
    'session_start_hours' => range(7, 20),
    'themes' => [
        'grammar' => [
            'duration_minutes' => 90,
            'sessions' => ['a1' => 4, 'a2' => 5, 'b1' => 6, 'b2' => 6],
            'pack_cents' => [
                'a1' => ['group' => 12000, 'solo' => 24000],
                'a2' => ['group' => 15000, 'solo' => 30000],
                'b1' => ['group' => 18000, 'solo' => 36000],
                'b2' => ['group' => 19500, 'solo' => 39000],
            ],
        ],
        'sprechen' => ['duration_minutes' => 90, 'session_cents' => ['group' => 3000, 'solo' => 6500]],
        'schreiben' => ['duration_minutes' => 90, 'session_cents' => ['group' => 3000, 'solo' => 6500]],
        'wortschatz' => ['duration_minutes' => 60, 'session_cents' => ['group' => 2000, 'solo' => 4500]],
    ],
];
