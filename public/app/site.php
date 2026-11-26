<?php
/*
 * Language-independent site data (proper names and links). Translated texts
 * are in lang/*.php; this file holds facts that are the same in every
 * language, so they are defined once (review R10). Sources: content
 * inventory in docs/02-content-privacy-ethics.md.
 */
declare(strict_types=1);
defined('APP_ROOT') || exit;

return [
    'profiles' => [
        'github' => 'https://github.com/atalgatbek',
        'linkedin' => 'https://www.linkedin.com/in/abilkhaiyr-talgatbek-7921103a2/',
    ],
    'project_url' => 'https://github.com/atalgatbek/Family-Budget-Tracker',
    'skills' => ['SQL', 'Python', 'C++', 'Java', 'JavaScript'],
    'tools' => ['Git', 'GitHub'],
    'hobbies' => [
        'basketball' => ['teams' => ['Golden State Warriors'], 'players' => ['Stephen Curry', 'Kyrie Irving']],
        'football' => ['teams' => ['FC Barcelona', 'Como 1907'], 'players' => ['Lionel Messi', 'Pedri']],
        'esports' => ['teams' => ['FURIA'], 'players' => ['molodoy']],
    ],
];
