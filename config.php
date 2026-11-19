<?php
declare(strict_types=1);

/**
 * Configuration de SkillSwap Campus.
 *
 * Toutes les valeurs sensibles ou dépendantes du déploiement passent par des
 * variables d'environnement. Les valeurs par défaut permettent de lancer
 * l'application en local sans fichier .env.
 */
$env = static function (string $cle, ?string $defaut = null): ?string {
    $valeur = getenv($cle);
    return ($valeur === false || trim($valeur) === '') ? $defaut : trim($valeur);
};
$booleen = static function (string $cle, bool $defaut = false) use ($env): bool {
    $valeur = $env($cle);
    if ($valeur === null) {
        return $defaut;
    }
    return in_array(strtolower($valeur), ['1', 'true', 'oui', 'yes', 'on'], true);
};
$entier = static function (string $cle, int $defaut) use ($env): int {
    $valeur = $env($cle);
    return $valeur !== null && filter_var($valeur, FILTER_VALIDATE_INT) !== false ? (int) $valeur : $defaut;
};
$liste = static function (string $cle, array $defaut = []) use ($env): array {
    $valeur = $env($cle);
    if ($valeur === null) {
        return $defaut;
    }
    return array_values(array_filter(array_map(
        static fn(string $item): string => strtolower(ltrim(trim($item), '@')),
        explode(',', $valeur)
    )));
};

return [
    'database' => $env('SKILLSWAP_DB') ?: __DIR__ . '/data/skillswap.db',

    // Un compte créé avec une adresse de ces domaines est vérifié
    // automatiquement (établissement / messagerie universitaire).
    'institutional_domains' => $liste('SKILLSWAP_INSTITUTIONAL_DOMAINS', []),
    'auto_verify_all' => $booleen('SKILLSWAP_AUTO_VERIFY_ALL', false),
    'welcome_credits' => max(0, min(20, $entier('SKILLSWAP_WELCOME_CREDITS', 2))),

    'uploads' => [
        'dir' => $env('SKILLSWAP_UPLOAD_DIR') ?: __DIR__ . '/data/uploads',
        'max_bytes' => max(1024, min(20 * 1024 * 1024, $entier('SKILLSWAP_UPLOAD_MAX_BYTES', 5 * 1024 * 1024))),
        'avatar_max_bytes' => max(1024, min(10 * 1024 * 1024, $entier('SKILLSWAP_AVATAR_MAX_BYTES', 2 * 1024 * 1024))),
        'mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            'application/zip' => 'zip',
        ],
    ],

    'mail' => [
        'enabled' => $booleen('SKILLSWAP_MAIL_ENABLED', false),
        'from' => $env('SKILLSWAP_MAIL_FROM', 'no-reply@skillswap.local'),
        'from_name' => $env('SKILLSWAP_MAIL_FROM_NAME', 'SkillSwap Campus'),
        'reply_to' => $env('SKILLSWAP_MAIL_REPLY_TO'),
    ],

    'stats_cache_seconds' => max(0, $entier('SKILLSWAP_STATS_CACHE_SECONDS', 300)),
    'reminders' => [
        'enabled' => $booleen('SKILLSWAP_REMINDERS_ENABLED', true),
        'hours_before' => max(1, min(168, $entier('SKILLSWAP_REMINDER_HOURS', 24))),
    ],
];
