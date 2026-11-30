<?php

declare(strict_types=1);

use CmsProvenance\ProvenanceReginald\Http\ManifestMiddleware;

return [
    'frontend' => [
        'cms-provenance/reginald-manifest' => [
            'target' => ManifestMiddleware::class,
            'after' => ['typo3/cms-frontend/site'],
            'before' => ['typo3/cms-frontend/base-redirect-resolver'],
        ],
    ],
];
