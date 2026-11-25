<?php
declare(strict_types=1);

/** Comptes, profils, portefeuille (RG01, RG16, RG18). */
final class ServiceComptes extends Service
{
    public const CREDITS_BIENVENUE = 2; // valeur historique, la configuration fait foi
    private const MAX_ECHECS_EMAIL = 5;
    private const MAX_ECHECS_IP = 20;
    private const FENETRE_MINUTES = 15;
    public const NIVEAUX_ETUDE = ['1A', '2A', '3A', 'M1', 'M2', 'DOCTORAT'];
    private static ?string $hashFactice = null;

    private function creditsBienvenue(): int
    {
        return max(0, (int) (App::config()['welcome_credits'] ?? self::CREDITS_BIENVENUE));
    }

    private function estInstitutionnel(string $email): bool
    {
        $domaines = App::config()['institutional_domains'] ?? [];
        if ((bool) (App::config()['auto_verify_all'] ?? false)) {
            return true;
        }
        $domaine = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
        return $domaine !== '' && in_array($domaine, $domaines, true);
    }

    /**
     * Attribue le bonus de bienvenue une seule fois. Le portefeuille existe
     * déjà ; l'insertion du mouvement met à jour le cache via le déclencheur.
     *
     * Seuls les étudiants vérifiés et actifs y ont droit. La méthode peut donc
     * être appelée sans risque à la connexion ou à l'ouverture du tableau de
     * bord pour régulariser les comptes créés avant l'activation du bonus.
     */
    public function attribuerBienvenue(int $uid): bool
    {
        if ($this->creditsBienvenue() <= 0) {
            return false;
        }
        $u = $this->db->un('SELECT role, verifie, actif FROM utilisateur WHERE id = ?', [$uid]);
        if ($u === null || $u['role'] !== 'ETUDIANT' || !(int) $u['verifie'] || !(int) $u['actif']) {
            return false;
        }
        $deja = (bool) $this->db->valeur(
            "SELECT 1 FROM mouvement WHERE etudiant_id = ? AND type = 'BIENVENUE'", [$uid]);
        if ($deja) {
            return false;
        }
        try {
            $this->mouvement($uid, 'BIENVENUE', $this->creditsBienvenue(), null, 'Crédits de bienvenue');
        } catch (ErreurMetier $e) {
            // Deux requêtes simultanées ont déjà créé le mouvement : le solde
            // est correct, on ne transforme pas la connexion en erreur.
            if (str_contains($e->getMessage(), 'déjà été effectuée')) {
                return false;
            }
            throw $e;
        }
        $this->db->executer('UPDATE portefeuille SET bienvenue_attribuee = 1 WHERE etudiant_id = ?', [$uid]);
        return true;
    }

    private function validerMotDePasse(?string $mdp, ?string $confirmation = null, bool $verifierConf = true): void
    {
        $mdp = (string) $mdp;
        if (strlen($mdp) < 8 || !preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
            throw new ErreurMetier('Le mot de passe doit contenir au moins 8 caractères, dont une lettre et un chiffre.');
        }
        if ($verifierConf && $mdp !== (string) $confirmation) {
            throw new ErreurMetier('Les deux mots de passe ne correspondent pas.');
        }
    }

    /** Adresse IP tronquée : suffisante pour le quota, jamais affichée. */
    private function adresseIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        return substr(is_string($ip) ? $ip : 'cli', 0, 45);
    }

    private static function hashFactice(): string
    {
        // Un vrai hash pour que la vérification d'un compte inconnu coûte le
        // même temps qu'un compte existant (limite l'énumération par chronométrage).
        return self::$hashFactice ??= password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    }

    private function verifierLimiteConnexion(string $email, string $ip): void
    {
        $depuis = Horloge::texte(Horloge::maintenant()->modify('-' . self::FENETRE_MINUTES . ' minutes'));
        $parEmail = (int) ($this->db->valeur(
            'SELECT COUNT(*) FROM tentative_connexion WHERE email = ? AND reussi = 0 AND cree_le >= ?',
            [$email, $depuis]
        ) ?? 0);
        $parIp = (int) ($this->db->valeur(
            'SELECT COUNT(*) FROM tentative_connexion WHERE ip = ? AND reussi = 0 AND cree_le >= ?',
            [$ip, $depuis]
        ) ?? 0);
        if ($parEmail >= self::MAX_ECHECS_EMAIL || $parIp >= self::MAX_ECHECS_IP) {
            throw new ErreurMetier(
                'Trop de tentatives de connexion. Réessayez dans ' . self::FENETRE_MINUTES . ' minutes.',
                'RG01'
            );
        }
    }

    private function enregistrerEchecConnexion(string $email, string $ip): void
    {
        $this->db->transaction(function () use ($email, $ip): void {
            $maintenant = Horloge::maintenant();
            $this->db->executer('DELETE FROM tentative_connexion WHERE cree_le < ?', [
                Horloge::texte($maintenant->modify('-1 day')),
            ]);
            $this->db->executer(
                'INSERT INTO tentative_connexion(email, ip, reussi, cree_le) VALUES (?, ?, 0, ?)',
                [$email, $ip, Horloge::texte($maintenant)]
            );
        });
    }

    /**
     * Crée un compte. Un étudiant dont l'adresse appartient à un domaine
     * institutionnel connu est vérifié immédiatement et reçoit le bonus ;
     * les autres passent par la vérification du statut étudiant.
     */
    public function inscrire(?string $nom, ?string $prenom, ?string $email, ?string $mdp, ?string $confirmation,
                             ?string $filiere, string $role = 'ETUDIANT'): int
    {
        $nom = $this->texte($nom, 'Nom', 2, 50);
        $prenom = $this->texte($prenom, 'Prénom', 2, 50);
        $email = mb_strtolower(trim((string) $email));
        $this->exiger(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, 'Adresse électronique invalide.');
        $filiere = $this->texte($filiere, 'Filière', 2, 60, $role === 'ETUDIANT');
        $this->validerMotDePasse($mdp, $confirmation);
        $verifieAuto = $role === 'ETUDIANT' && $this->estInstitutionnel($email);

        return $this->db->transaction(function () use ($nom, $prenom, $email, $mdp, $filiere, $role, $verifieAuto) {
            $this->exiger(!$this->db->valeur('SELECT 1 FROM utilisateur WHERE email = ?', [$email]),
                'Cette adresse électronique est déjà utilisée.', 'RG01');
            try {
                $t = $this->maintenant();
                $uid = $this->db->inserer(
                    'INSERT INTO utilisateur(nom, prenom, email, mot_de_passe_hash, role, filiere, verifie, verifie_le, cree_le)
                     VALUES (?,?,?,?,?,?,?,?,?)',
                    [$nom, $prenom, $email, password_hash((string) $mdp, PASSWORD_DEFAULT), $role, $filiere,
                        $verifieAuto || $role === 'ADMIN' ? 1 : 0, $verifieAuto || $role === 'ADMIN' ? $t : null, $t]);
            } catch (PDOException) {
                throw new ErreurMetier('Cette adresse électronique est déjà utilisée.', 'RG01');
            }
            if ($role === 'ETUDIANT') {
                $this->db->executer('INSERT INTO portefeuille(etudiant_id) VALUES (?)', [$uid]);
                if ($verifieAuto) {
                    $this->attribuerBienvenue($uid);
                    $this->notifier($uid, 'Bienvenue sur SkillSwap Campus ! Votre compte étudiant est vérifié et '
                        . $this->creditsBienvenue() . ' heures vous ont été offertes.', '/portefeuille', 'BIENVENUE');
                    (new ServiceBadges($this->db))->mettreAJour($uid);
                } else {
                    $this->notifier($uid, 'Bienvenue sur SkillSwap Campus ! Faites vérifier votre statut étudiant '
                        . 'pour recevoir vos ' . $this->creditsBienvenue() . ' heures de bienvenue.',
                        '/parametres#verification', 'VERIFICATION');
                }
            }
            return $uid;
        });
    }

    /** Message identique pour un courriel inconnu et un mauvais mot de passe. */
    public function authentifier(?string $email, ?string $mdp): array
    {
        $email = mb_strtolower(trim((string) $email));
        $ip = $this->adresseIp();
        $this->verifierLimiteConnexion($email, $ip);

        $u = $this->db->un('SELECT * FROM utilisateur WHERE email = ?', [$email]);
        $hash = $u['mot_de_passe_hash'] ?? self::hashFactice();
        $correct = password_verify((string) $mdp, (string) $hash);
        if ($u === null || !$correct) {
            $this->enregistrerEchecConnexion($email, $ip);
            throw new ErreurMetier('Identifiants incorrects.');
        }
        if (!(int) $u['actif']) {
            throw new ErreurMetier("Ce compte est désactivé. Contactez l'administration.", 'RG18');
        }
        if (password_needs_rehash((string) $u['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
            $this->db->executer('UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?',
                [password_hash((string) $mdp, PASSWORD_DEFAULT), $u['id']]);
        }
        // Une connexion réussie efface les échecs récents de ce compte et de cette IP.
        $this->db->executer('DELETE FROM tentative_connexion WHERE email = ? OR ip = ?', [$email, $ip]);
        $this->db->executer('UPDATE utilisateur SET derniere_activite = ? WHERE id = ?', [$this->maintenant(), $u['id']]);
        $u['derniere_activite'] = $this->maintenant();
        return $u;
    }

    public function modifierProfil(int $uid, ?string $nom, ?string $prenom, ?string $filiere, ?string $bio,
                                   array $proposees, array $recherchees, ?string $niveauEtude = null,
                                   ?bool $emailNotifications = null): void
    {
        $nom = $this->texte($nom, 'Nom', 2, 50);
        $prenom = $this->texte($prenom, 'Prénom', 2, 50);
        $filiere = $this->texte($filiere, 'Filière', 2, 60);
        $bio = $this->texte($bio, 'Présentation', 0, 400, false);
        $niveauEtude = $niveauEtude !== null ? trim($niveauEtude) : null;
        $this->exiger($niveauEtude === null || $niveauEtude === '' || in_array($niveauEtude, self::NIVEAUX_ETUDE, true),
            'Niveau d’études invalide.');
        $niveauEtude = $niveauEtude === '' ? null : $niveauEtude;
        $valides = array_map('intval', array_column($this->db->tous('SELECT id FROM competence'), 'id'));
        $filtrer = function (array $ids) use ($valides): array {
            $resultat = [];
            foreach ($ids as $id) {
                if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
                    continue;
                }
                $id = (int) $id;
                if (in_array($id, $valides, true)) {
                    $resultat[] = $id;
                }
            }
            return array_values(array_unique($resultat));
        };
        $proposees = $filtrer($proposees);
        $recherchees = $filtrer($recherchees);
        $this->db->transaction(function () use ($uid, $nom, $prenom, $filiere, $bio, $proposees, $recherchees,
            $niveauEtude, $emailNotifications) {
            $champs = 'nom=?, prenom=?, filiere=?, bio=?';
            $params = [$nom, $prenom, $filiere, $bio];
            if ($niveauEtude !== null) {
                $champs .= ', niveau_etude=?';
                $params[] = $niveauEtude;
            }
            if ($emailNotifications !== null) {
                $champs .= ', email_notifications=?';
                $params[] = $emailNotifications ? 1 : 0;
            }
            $params[] = $uid;
            $this->db->executer("UPDATE utilisateur SET $champs WHERE id=?", $params);
            $this->db->executer('DELETE FROM etudiant_competence WHERE etudiant_id = ?', [$uid]);
            foreach ($proposees as $c) {
                $this->db->executer("INSERT INTO etudiant_competence VALUES (?, ?, 'PROPOSEE')", [$uid, $c]);
            }
            foreach ($recherchees as $c) {
                $this->db->executer("INSERT INTO etudiant_competence VALUES (?, ?, 'RECHERCHEE')", [$uid, $c]);
            }
        });
        (new ServiceBadges($this->db))->mettreAJour($uid);
    }

    public function changerMotDePasse(int $uid, ?string $actuel, ?string $nouveau, ?string $confirmation): void
    {
        $hash = $this->db->valeur('SELECT mot_de_passe_hash FROM utilisateur WHERE id = ?', [$uid]);
        $this->exiger(password_verify((string) $actuel, (string) $hash), 'Mot de passe actuel incorrect.');
        $this->validerMotDePasse($nouveau, $confirmation);
        $this->db->transaction(fn() => $this->db->executer('UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?',
            [password_hash((string) $nouveau, PASSWORD_DEFAULT), $uid]));
    }

    public function competencesDe(int $uid, string $sens): array
    {
        return $this->db->tous(
            'SELECT c.*, k.nom AS categorie, k.couleur FROM etudiant_competence ec
             JOIN competence c ON c.id = ec.competence_id JOIN categorie k ON k.id = c.categorie_id
             WHERE ec.etudiant_id = ? AND ec.sens = ? ORDER BY k.nom, c.nom', [$uid, $sens]);
    }

    /**
     * Lecture du portefeuille : les soldes sont recalculés depuis le livret,
     * le cache `portefeuille` ne sert qu'aux verrous et au drapeau de bienvenue.
     */
    public function portefeuille(int $uid): ?array
    {
        $p = $this->db->un(
            'SELECT p.etudiant_id, p.bienvenue_attribuee,
                    COALESCE(SUM(m.effet_disponible), 0) AS disponible,
                    COALESCE(SUM(m.effet_bloque), 0) AS bloque
             FROM portefeuille p LEFT JOIN mouvement m ON m.etudiant_id = p.etudiant_id
             WHERE p.etudiant_id = ? GROUP BY p.etudiant_id', [$uid]);
        if ($p === null) {
            return null;
        }
        $p['disponible'] = (int) $p['disponible'];
        $p['bloque'] = (int) $p['bloque'];
        return $p;
    }

    public function historique(int $uid): array
    {
        return $this->db->tous(
            'SELECT m.*, o.titre AS offre_titre, cr.debut AS seance_debut FROM mouvement m
             LEFT JOIN reservation r ON r.id = m.reservation_id LEFT JOIN creneau cr ON cr.id = r.creneau_id
             LEFT JOIN offre o ON o.id = cr.offre_id
             WHERE m.etudiant_id = ? ORDER BY m.cree_le DESC, m.id DESC', [$uid]);
    }

    /** @return array{0: ?float, 1: int} note moyenne et nombre d'avis */
    public function noteMoyenne(int $uid): array
    {
        $r = $this->db->un('SELECT ROUND(AVG(note), 1) AS moyenne, COUNT(*) AS nombre FROM evaluation WHERE cible_id = ?', [$uid]);
        return [$r['moyenne'] !== null ? (float) $r['moyenne'] : null, (int) $r['nombre']];
    }

    public function utilisateur(int $uid): ?array
    {
        return $this->db->un('SELECT * FROM utilisateur WHERE id = ?', [$uid]);
    }

    public function verificationEnAttente(int $uid): ?array
    {
        return $this->db->un("SELECT * FROM verification_demande
            WHERE etudiant_id = ? AND etat = 'EN_ATTENTE' ORDER BY id DESC LIMIT 1", [$uid]);
    }

    public function demanderVerification(int $uid, string $typePreuve, ?string $message,
                                            string $preuve, string $nomOriginal, string $typeMime): int
    {
        $u = $this->utilisateur($uid);
        $this->exiger($u !== null, 'Compte introuvable.');
        $this->exiger(!(int) $u['verifie'], 'Votre statut étudiant est déjà vérifié.');
        $this->exiger(in_array($typePreuve, ['CARTE_ETUDIANT', 'CERTIFICAT_SCOLARITE', 'AUTRE'], true),
            'Type de justificatif invalide.');
        $message = $this->texte($message, 'Message', 0, 400, false);
        $this->exiger(!$this->verificationEnAttente($uid), 'Une demande de vérification est déjà en attente.');
        return $this->db->transaction(function () use ($uid, $typePreuve, $message, $preuve, $nomOriginal, $typeMime) {
            $id = $this->db->inserer(
                'INSERT INTO verification_demande(etudiant_id, type_preuve, preuve, nom_original, type_mime, message, cree_le)
                 VALUES (?,?,?,?,?,?,?)',
                [$uid, $typePreuve, $preuve, $nomOriginal, $typeMime, $message, $this->maintenant()]);
            $this->notifier($uid, 'Votre demande de vérification a été envoyée. Un administrateur va l’examiner.',
                '/parametres#verification', 'VERIFICATION');
            return $id;
        });
    }

    public function deciderVerification(int $admin, int $demandeId, string $decision, ?string $motif): void
    {
        $this->exiger(in_array($decision, ['VERIFIEE', 'REJETEE'], true), 'Décision invalide.');
        $motif = $this->texte($motif, 'Motif', $decision === 'REJETEE' ? 5 : 0, 400, $decision === 'REJETEE');
        $this->db->transaction(function () use ($admin, $demandeId, $decision, $motif) {
            $d = $this->db->un('SELECT * FROM verification_demande WHERE id = ?', [$demandeId]);
            $this->exiger($d !== null, 'Demande introuvable.');
            $this->exiger($d['etat'] === 'EN_ATTENTE', 'Cette demande a déjà été traitée.');
            $this->db->executer('UPDATE verification_demande SET etat=?, admin_id=?, motif=?, traite_le=? WHERE id=?',
                [$decision, $admin, $motif, $this->maintenant(), $demandeId]);
            $uid = (int) $d['etudiant_id'];
            if ($decision === 'VERIFIEE') {
                $this->db->executer('UPDATE utilisateur SET verifie=1, verifie_le=? WHERE id=?',
                    [$this->maintenant(), $uid]);
                $bonus = $this->attribuerBienvenue($uid);
                $message = 'Votre statut étudiant est vérifié.';
                if ($bonus) {
                    $message .= ' Votre bonus de bienvenue est disponible !';
                }
                $this->notifier($uid, $message, '/portefeuille', 'VERIFICATION');
            } else {
                $this->notifier($uid, 'Votre demande de vérification est refusée : ' . ($motif ?: 'justificatif non conforme'),
                    '/parametres#verification', 'VERIFICATION');
            }
            (new ServiceBadges($this->db))->mettreAJour($uid);
        });
    }

    public function definirAvatar(int $uid, ?string $chemin): void
    {
        $this->db->executer('UPDATE utilisateur SET avatar = ? WHERE id = ?', [$chemin, $uid]);
    }

    public function modifierPreferences(int $uid, bool $emailNotifications): void
    {
        $this->db->executer('UPDATE utilisateur SET email_notifications = ? WHERE id = ?',
            [$emailNotifications ? 1 : 0, $uid]);
    }

    /** @return array{0: ?float, 1: int, 2: int, 3: int} note, avis reçus, séances réalisées, heures données */
    public function statistiquesEtudiant(int $uid): array
    {
        [$note, $avis] = $this->noteMoyenne($uid);
        $seances = (int) ($this->db->valeur(
            "SELECT COUNT(*) FROM reservation WHERE (beneficiaire_id = ? OR intervenant_id = ?) AND etat = 'REALISEE'",
            [$uid, $uid]) ?? 0);
        $heures = (int) ($this->db->valeur(
            "SELECT COALESCE(SUM(quantite),0) FROM mouvement WHERE etudiant_id = ? AND type = 'TRANSFERT_ENTRANT'",
            [$uid]) ?? 0);
        return [$note, $avis, $seances, $heures];
    }

    public function badgesDe(int $uid): array
    {
        return $this->db->tous(
            'SELECT b.*, ub.attribue_le FROM utilisateur_badge ub JOIN badge b ON b.id = ub.badge_id
             WHERE ub.utilisateur_id = ? ORDER BY ub.attribue_le, b.id', [$uid]);
    }
}
