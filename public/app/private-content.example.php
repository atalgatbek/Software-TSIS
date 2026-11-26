<?php
/*
 * EXAMPLE ONLY. Structure of the private area content.
 *
 * Copy this file to private-content.php (git-ignored), write the real texts
 * and upload it to htdocs/app/ with the InfinityFree File Manager.
 * Never commit private-content.php: the repository is public.
 *
 * Each section has a list of blocks per language (kk, ru, en). A block can
 * have a "heading", a "text" and a list of "items". Missing languages fall
 * back to English.
 */
declare(strict_types=1);
defined('APP_ROOT') || exit;

return [
    'cv' => [
        'en' => [
            ['heading' => 'Example heading', 'text' => 'Replace this example with the detailed CV.'],
        ],
    ],
    'notes' => [
        'en' => [
            ['heading' => 'Example', 'items' => ['First note', 'Second note']],
        ],
    ],
    'contacts' => [
        'en' => [
            ['items' => ['Email: (write it in private-content.php)', 'Telegram: (write it in private-content.php)']],
        ],
    ],
    'drafts' => [
        'en' => [
            ['heading' => 'Example draft', 'text' => 'Short description of an unfinished idea.'],
        ],
    ],
];
