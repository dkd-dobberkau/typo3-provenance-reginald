<?php

declare(strict_types=1);

use CmsProvenance\ProvenanceReginald\Http\ManifestMiddleware;

return [
    'frontend' => [
        'cms-provenance/reginald-manifest' => [
            'target' => ManifestMiddleware::class,
            'after' => ['typo3/cms-frontend/site'],
            // The manifest is cached for everyone, so it is built before any
            // logged-in user or preview simulation (ADMCMD_simTime) can
            // change what the request sees.
            'before' => [
                'typo3/cms-frontend/backend-user-authentication',
                'typo3/cms-frontend/authentication',
                'typo3/cms-frontend/preview-simulator',
                'typo3/cms-frontend/base-redirect-resolver',
            ],
        ],
    ],
];
