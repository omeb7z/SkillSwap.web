<?php
declare(strict_types=1);

/**
 * Téléversements contrôlés : type MIME réel, taille, nom aléatoire.
 * Les fichiers restent hors de la racine web (data/uploads) et ne sont
 * servis que par une route PHP qui vérifie les droits.
 */
final class Televersement
{
    /** @return array{chemin: string, nom_original: string, type_mime: string, taille: int} */
    public static function enregistrer(?array $fichier, string $dossier, bool $imageSeule = false): array
    {
        if (!is_array($fichier) || !isset($fichier['error']) || is_array($fichier['error'])) {
            throw new ErreurMetier('Aucun fichier valide n’a été envoyé.');
        }
        if ((int) $fichier['error'] !== UPLOAD_ERR_OK) {
            throw new ErreurMetier(self::messageErreur((int) $fichier['error']));
        }
        $tmp = $fichier['tmp_name'] ?? '';
        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new ErreurMetier('Le fichier envoyé est invalide.');
        }
        $taille = (int) ($fichier['size'] ?? 0);
        $config = App::config()['uploads'];
        $max = $imageSeule ? (int) $config['avatar_max_bytes'] : (int) $config['max_bytes'];
        if ($taille <= 0 || $taille > $max) {
            throw new ErreurMetier('Le fichier est trop volumineux (maximum '
                . round($max / 1024 / 1024, 1) . ' Mo).');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $autorises = $config['mimes'];
        if ($imageSeule) {
            $autorises = array_intersect_key($autorises, array_flip([
                'image/jpeg', 'image/png', 'image/webp', 'image/gif',
            ]));
        }
        if (!isset($autorises[$mime])) {
            throw new ErreurMetier('Format de fichier non autorisé.');
        }
        if ($imageSeule && @getimagesize($tmp) === false) {
            throw new ErreurMetier('Le fichier envoyé n’est pas une image valide.');
        }
        $extension = $autorises[$mime];
        $dossier = trim(str_replace(['..', '\\'], '', $dossier), '/');
        $racine = rtrim((string) $config['dir'], '/\\') . DIRECTORY_SEPARATOR . $dossier;
        if (!is_dir($racine) && !@mkdir($racine, 0775, true) && !is_dir($racine)) {
            throw new ErreurMetier('Le dossier de stockage est indisponible.');
        }
        $nom = bin2hex(random_bytes(18)) . '.' . $extension;
        $destination = $racine . DIRECTORY_SEPARATOR . $nom;
        if (!@move_uploaded_file($tmp, $destination)) {
            throw new ErreurMetier('Le fichier n’a pas pu être enregistré.');
        }
        @chmod($destination, 0640);
        return [
            'chemin' => $dossier . '/' . $nom,
            'nom_original' => mb_substr(basename((string) ($fichier['name'] ?? 'fichier')), 0, 180),
            'type_mime' => $mime,
            'taille' => $taille,
        ];
    }

    public static function supprimer(?string $chemin): void
    {
        $absolu = self::absolu($chemin);
        if ($absolu !== null) {
            @unlink($absolu);
        }
    }

    public static function absolu(?string $chemin): ?string
    {
        $chemin = trim((string) $chemin);
        if ($chemin === '' || str_contains($chemin, '..') || str_contains($chemin, '\\')) {
            return null;
        }
        $racine = rtrim((string) App::config()['uploads']['dir'], '/\\');
        $absolu = $racine . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $chemin);
        return is_file($absolu) ? $absolu : null;
    }

    public static function servir(?string $chemin, ?string $nomTelechargement = null): never
    {
        $absolu = self::absolu($chemin);
        if ($absolu === null) {
            throw new ErreurHttp(404);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($absolu);
        $autorises = App::config()['uploads']['mimes'];
        if (!isset($autorises[$mime])) {
            throw new ErreurHttp(404);
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($absolu));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');
        $disposition = $nomTelechargement ? 'attachment' : 'inline';
        $nom = $nomTelechargement ?: basename($absolu);
        header('Content-Disposition: ' . $disposition . '; filename="'
            . str_replace(['"', "\r", "\n"], '', basename($nom)) . '"');
        readfile($absolu);
        exit;
    }

    private static function messageErreur(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille autorisée.',
            UPLOAD_ERR_PARTIAL => 'Le fichier n’a été que partiellement téléversé.',
            UPLOAD_ERR_NO_FILE => 'Aucun fichier sélectionné.',
            default => 'Le téléversement a échoué. Réessayez.',
        };
    }
}
