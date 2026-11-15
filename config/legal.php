<?php

declare(strict_types=1);

/*
| The company issuing receipts. Every "[À compléter …]" value must be set in .env before going
| live; keep it in sync with resources/js/data/legal.ts (the legal pages) until both read from one place.
| An empty variable falls back to its placeholder, so a missing value always shows on the documents.
*/

return [
    'brand' => env('LEGAL_BRAND') ?: 'VéninCorsé',
    'company_name' => env('LEGAL_COMPANY_NAME') ?: '[À compléter : raison sociale]',
    'legal_form' => env('LEGAL_FORM') ?: '[À compléter : forme juridique, capital]',
    'registration' => env('LEGAL_REGISTRATION') ?: '[À compléter : SIREN / RCS]',
    'address' => env('LEGAL_ADDRESS') ?: '[À compléter : adresse du siège]',
    'email' => env('LEGAL_EMAIL') ?: '[À compléter : email de contact]',
    // e.g. "TVA non applicable, art. 293 B du CGI" under the VAT franchise, or the VAT number and rate otherwise.
    'vat_mention' => env('LEGAL_VAT_MENTION') ?: '[À compléter : mention TVA]',
];
