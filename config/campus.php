<?php

return [
    'name' => env('CAMPUS_NAME', 'BINUS University Alam Sutera'),
    'lat' => (float) env('CAMPUS_LAT', -6.2236284),
    'lng' => (float) env('CAMPUS_LNG', 106.6492196),
    'email_domain' => strtolower(env('CAMPUS_EMAIL_DOMAIN', 'binus.ac.id')),
];
