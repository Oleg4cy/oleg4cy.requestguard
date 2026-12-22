<?php

use Symfony\Component\Finder\Finder;

return [
    'prefix' => 'Oleg4cy\\RequestGuard\\Vendor',
    'finders' => [
        Finder::create()->files()->in(__DIR__ . '/vendor'),
    ],
    'exclude-namespaces' => [],
];
