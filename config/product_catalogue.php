<?php

return [
    'upload_kilobytes' => (int) env('CATALOGUE_UPLOAD_KILOBYTES', 8192),
    'max_rows' => (int) env('CATALOGUE_IMPORT_MAX_ROWS', 2000),
    'atomic_rows' => (int) env('CATALOGUE_ATOMIC_MAX_ROWS', 50),
    'retention_days' => (int) env('CATALOGUE_IMPORT_RETENTION_DAYS', 30),
];
