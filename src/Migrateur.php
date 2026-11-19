<?php
declare(strict_types=1);

/**
 * Migrations automatiques et idempotentes de la base SQLite.
 *
 * Le numéro de version est stocké dans PRAGMA user_version :
 *   0 = base ancienne ou vide ;
 *   1 = schéma de base (database/schema.sql) ;
 *   2 = table de limitation des tentatives de connexion ;
 *   3 = garde-fous de finalité des litiges et des réservations ;
 *   4 = profils vérifiés, messagerie, favoris, badges et portefeuille adossé
 *       au livret de mouvements.
 *
 * Aucune migration ne supprime de données. Une base ancienne est adoptée
 * telle quelle après vérification de ses tables, puis migrée.
 */
final class Migrateur
{
    public const VERSION = 4;

    /** Tables indispensables pour reconnaître une base SkillSwap existante. */
    private const TABLES_BASE = [
        'utilisateur', 'portefeuille', 'categorie', 'competence', 'etudiant_competence',
        'offre', 'creneau', 'reservation', 'confirmation', 'mouvement', 'litige',
        'element_litige', 'evaluation', 'notification', 'parametre',
    ];

    public static function migrer(Db $db, bool $ecrireIdentifiants = false): void
    {
        $db->transaction(function () use ($db, $ecrireIdentifiants): void {
            $version = self::version($db);
            $existe = self::tableExiste($db, 'utilisateur');

            if (!$existe) {
                self::creerSchemaDeBase($db);
                self::definirVersion($db, 1);
                $version = 1;
            } elseif ($version < 1) {
                self::adopterBaseExistante($db);
                self::definirVersion($db, 1);
                $version = 1;
            }

            if ($version < 2) {
                self::migration2LimitationConnexions($db);
                self::definirVersion($db, 2);
                $version = 2;
            }

            if ($version < 3) {
                self::migration3GardiensLitiges($db);
                self::definirVersion($db, 3);
                $version = 3;
            }

            if ($version < 4) {
                self::migration4ProfilsEtPortefeuille($db);
                self::definirVersion($db, 4);
                $version = 4;
            }

            if ($version > self::VERSION) {
                throw new RuntimeException(
                    'Cette base a été créée par une version plus récente de SkillSwap Campus (version '
                    . $version . '). Mettez l’application à jour avant de continuer.'
                );
            }

            self::creerPremierAdmin($db, $ecrireIdentifiants);
        });
    }

    public static function version(Db $db): int
    {
        return (int) $db->pdo->query('PRAGMA user_version')->fetchColumn();
    }

    private static function definirVersion(Db $db, int $version): void
    {
        $db->pdo->exec('PRAGMA user_version = ' . max(0, $version));
    }

    private static function tableExiste(Db $db, string $nom): bool
    {
        return (bool) $db->valeur(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?",
            [$nom]
        );
    }

    private static function creerSchemaDeBase(Db $db): void
    {
        $fichier = __DIR__ . '/../database/schema.sql';
        $sql = @file_get_contents($fichier);
        if ($sql === false) {
            throw new RuntimeException('Le schéma de base est introuvable : ' . $fichier);
        }
        $db->pdo->exec($sql);
    }

    /**
     * Base créée avant l'introduction des migrations : on vérifie qu'elle est
     * complète avant de la déclarer en version 1. On ne recrée jamais une
     * table existante et on ne supprime rien.
     */
    private static function adopterBaseExistante(Db $db): void
    {
        $manquantes = [];
        foreach (self::TABLES_BASE as $table) {
            if (!self::tableExiste($db, $table)) {
                $manquantes[] = $table;
            }
        }
        if ($manquantes !== []) {
            throw new RuntimeException(
                'La base existante est incomplète (tables manquantes : ' . implode(', ', $manquantes)
                . '). Sauvegardez-la puis contactez l’administrateur : aucune donnée n’a été supprimée.'
            );
        }
    }

    /** Version 2 : historisation des échecs de connexion pour le anti-bruteforce. */
    private static function migration2LimitationConnexions(Db $db): void
    {
        $db->pdo->exec(
            "CREATE TABLE IF NOT EXISTS tentative_connexion (
                id      INTEGER PRIMARY KEY,
                email   TEXT    NOT NULL COLLATE NOCASE,
                ip      TEXT    NOT NULL,
                reussi  INTEGER NOT NULL DEFAULT 0 CHECK (reussi IN (0,1)),
                cree_le TEXT    NOT NULL
            );
            CREATE INDEX IF NOT EXISTS ix_tentative_email ON tentative_connexion(email, cree_le);
            CREATE INDEX IF NOT EXISTS ix_tentative_ip    ON tentative_connexion(ip, cree_le);"
        );
    }

    /**
     * Version 3 : la machine d'état des litiges est également protégée dans
     * SQLite. Les services restent la première barrière ; ces déclencheurs
     * empêchent une écriture directe de rouvrir un dossier réglé, de modifier
     * sa décision, d'ajouter une pièce après clôture ou de finaliser une
     * réservation alors que son litige est encore ouvert.
     */
    private static function migration3GardiensLitiges(Db $db): void
    {
        $sql = <<<'SQL'
DROP TRIGGER IF EXISTS trg_litige_insertion_ouverte;
DROP TRIGGER IF EXISTS trg_litige_transition_finale;
DROP TRIGGER IF EXISTS trg_litige_finalisation_complete;
DROP TRIGGER IF EXISTS trg_litige_decision_figee;
DROP TRIGGER IF EXISTS trg_element_litige_ouvert;
DROP TRIGGER IF EXISTS trg_reservation_finalisation_litige;
DROP TRIGGER IF EXISTS trg_reservation_etat_final;

CREATE INDEX IF NOT EXISTS ix_litige_etat     ON litige(etat, ouvert_le);
CREATE INDEX IF NOT EXISTS ix_element_litige  ON element_litige(litige_id, cree_le);

CREATE TRIGGER trg_litige_insertion_ouverte
BEFORE INSERT ON litige
FOR EACH ROW
WHEN NEW.etat <> 'OUVERT'
  OR (SELECT etat FROM reservation WHERE id = NEW.reservation_id) <> 'EN_LITIGE'
BEGIN
    SELECT RAISE(ABORT, 'Un litige doit être ouvert sur une séance en litige.');
END;

CREATE TRIGGER trg_litige_transition_finale
BEFORE UPDATE OF etat ON litige
FOR EACH ROW
WHEN NEW.etat <> OLD.etat
  AND NOT (OLD.etat = 'OUVERT' AND NEW.etat = 'REGLE')
BEGIN
    SELECT RAISE(ABORT, 'Transition de litige invalide.');
END;

CREATE TRIGGER trg_litige_finalisation_complete
BEFORE UPDATE OF etat ON litige
FOR EACH ROW
WHEN NEW.etat = 'REGLE'
  AND (NEW.decision IS NULL OR NEW.justification IS NULL
       OR NEW.admin_id IS NULL OR NEW.regle_le IS NULL)
BEGIN
    SELECT RAISE(ABORT, 'Finalisation de litige incomplète.');
END;

CREATE TRIGGER trg_litige_decision_figee
BEFORE UPDATE OF decision, justification, admin_id, regle_le ON litige
FOR EACH ROW
WHEN OLD.etat = 'REGLE'
BEGIN
    SELECT RAISE(ABORT, 'La décision d''un litige réglé est définitive.');
END;

CREATE TRIGGER trg_element_litige_ouvert
BEFORE INSERT ON element_litige
FOR EACH ROW
WHEN (SELECT etat FROM litige WHERE id = NEW.litige_id) <> 'OUVERT'
BEGIN
    SELECT RAISE(ABORT, 'Ce litige est clos : aucun nouvel élément ne peut être ajouté.');
END;

CREATE TRIGGER trg_reservation_finalisation_litige
BEFORE UPDATE OF etat ON reservation
FOR EACH ROW
WHEN OLD.etat = 'EN_LITIGE'
  AND NEW.etat IN ('REALISEE', 'ANNULEE')
  AND EXISTS (SELECT 1 FROM litige WHERE reservation_id = OLD.id AND etat = 'OUVERT')
BEGIN
    SELECT RAISE(ABORT, 'Le litige doit être réglé avant de clôturer la séance.');
END;

CREATE TRIGGER trg_reservation_etat_final
BEFORE UPDATE OF etat ON reservation
FOR EACH ROW
WHEN OLD.etat IN ('REALISEE', 'ANNULEE') AND NEW.etat <> OLD.etat
BEGIN
    SELECT RAISE(ABORT, 'Une réservation clôturée est définitive.');
END;
SQL;
        $db->pdo->exec($sql);
    }

    private static function colonneExiste(Db $db, string $table, string $colonne): bool
    {
        foreach ($db->tous('PRAGMA table_info(' . $table . ')') as $c) {
            if (($c['name'] ?? '') === $colonne) {
                return true;
            }
        }
        return false;
    }

    private static function ajouterColonne(Db $db, string $table, string $colonne, string $definition): void
    {
        if (!self::colonneExiste($db, $table, $colonne)) {
            $db->pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $colonne . ' ' . $definition);
        }
    }

    /**
     * Version 4 : identité vérifiée, demandes d'apprentissage, favoris,
     * messagerie directe, signalements, badges et portefeuille strictement
     * adossé au livret de mouvements.
     */
    private static function migration4ProfilsEtPortefeuille(Db $db): void
    {
        self::ajouterColonne($db, 'utilisateur', 'niveau_etude', 'TEXT');
        self::ajouterColonne($db, 'utilisateur', 'avatar', 'TEXT');
        self::ajouterColonne($db, 'utilisateur', 'verifie', 'INTEGER NOT NULL DEFAULT 0 CHECK (verifie IN (0,1))');
        self::ajouterColonne($db, 'utilisateur', 'verifie_le', 'TEXT');
        self::ajouterColonne($db, 'utilisateur', 'derniere_activite', 'TEXT');
        self::ajouterColonne($db, 'utilisateur', 'email_notifications', 'INTEGER NOT NULL DEFAULT 1 CHECK (email_notifications IN (0,1))');
        self::ajouterColonne($db, 'offre', 'type', "TEXT NOT NULL DEFAULT 'PROPOSITION' CHECK (type IN ('PROPOSITION','RECHERCHE'))");
        self::ajouterColonne($db, 'offre', 'reponse_a', 'INTEGER REFERENCES offre(id)');
        self::ajouterColonne($db, 'notification', 'type', "TEXT NOT NULL DEFAULT 'SYSTEME' CHECK (type IN ('SYSTEME','BIENVENUE','VERIFICATION','RESERVATION','RAPPEL_SEANCE','RAPPEL_CONFIRMATION','MESSAGE','EVALUATION','BADGE','SIGNALEMENT','ADMIN'))");
        self::ajouterColonne($db, 'notification', 'reservation_id', 'INTEGER REFERENCES reservation(id)');
        self::ajouterColonne($db, 'notification', 'lue_le', 'TEXT');
        self::ajouterColonne($db, 'notification', 'email_a_envoyer', 'INTEGER NOT NULL DEFAULT 0 CHECK (email_a_envoyer IN (0,1))');
        self::ajouterColonne($db, 'notification', 'email_envoye_le', 'TEXT');

        // Les comptes existants étaient déjà admis et ont reçu leurs crédits
        // de bienvenue : on ne les rétrograde pas. Les nouveaux comptes, eux,
        // passent par la vérification ou par un domaine institutionnel.
        $db->pdo->exec("UPDATE utilisateur
            SET verifie = 1, verifie_le = COALESCE(verifie_le, cree_le)
            WHERE role = 'ETUDIANT' AND verifie = 0");
        $db->pdo->exec("UPDATE utilisateur SET verifie = 1 WHERE role = 'ADMIN'");

        $db->pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS verification_demande (
    id            INTEGER PRIMARY KEY,
    etudiant_id   INTEGER NOT NULL REFERENCES utilisateur(id),
    type_preuve   TEXT    NOT NULL,
    preuve        TEXT    NOT NULL,
    nom_original  TEXT,
    type_mime     TEXT,
    message       TEXT,
    etat          TEXT    NOT NULL DEFAULT 'EN_ATTENTE'
                  CHECK (etat IN ('EN_ATTENTE','VERIFIEE','REJETEE')),
    admin_id      INTEGER REFERENCES utilisateur(id),
    motif         TEXT,
    cree_le       TEXT    NOT NULL,
    traite_le     TEXT
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_verification_attente
    ON verification_demande(etudiant_id) WHERE etat = 'EN_ATTENTE';
CREATE INDEX IF NOT EXISTS ix_verification_etu ON verification_demande(etudiant_id, cree_le);

CREATE TABLE IF NOT EXISTS favori_offre (
    etudiant_id INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    offre_id    INTEGER NOT NULL REFERENCES offre(id) ON DELETE CASCADE,
    cree_le     TEXT NOT NULL,
    PRIMARY KEY (etudiant_id, offre_id)
);
CREATE TABLE IF NOT EXISTS favori_profil (
    etudiant_id  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    profil_id    INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    cree_le      TEXT NOT NULL,
    PRIMARY KEY (etudiant_id, profil_id),
    CHECK (etudiant_id <> profil_id)
);
CREATE INDEX IF NOT EXISTS ix_favori_offre_etu ON favori_offre(etudiant_id, cree_le);
CREATE INDEX IF NOT EXISTS ix_favori_profil_etu ON favori_profil(etudiant_id, cree_le);

CREATE TABLE IF NOT EXISTS conversation (
    id            INTEGER PRIMARY KEY,
    utilisateur_a INTEGER NOT NULL REFERENCES utilisateur(id),
    utilisateur_b INTEGER NOT NULL REFERENCES utilisateur(id),
    reservation_id INTEGER REFERENCES reservation(id),
    cree_le       TEXT NOT NULL,
    modifie_le    TEXT NOT NULL,
    CHECK (utilisateur_a < utilisateur_b)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_conversation_directe ON conversation(utilisateur_a, utilisateur_b);
CREATE INDEX IF NOT EXISTS ix_conversation_a ON conversation(utilisateur_a, modifie_le);
CREATE INDEX IF NOT EXISTS ix_conversation_b ON conversation(utilisateur_b, modifie_le);

CREATE TABLE IF NOT EXISTS message (
    id              INTEGER PRIMARY KEY,
    conversation_id INTEGER NOT NULL REFERENCES conversation(id) ON DELETE CASCADE,
    auteur_id       INTEGER NOT NULL REFERENCES utilisateur(id),
    contenu         TEXT    NOT NULL,
    lu              INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0,1)),
    cree_le         TEXT    NOT NULL
);
CREATE TABLE IF NOT EXISTS message_piece_jointe (
    id           INTEGER PRIMARY KEY,
    message_id   INTEGER NOT NULL REFERENCES message(id) ON DELETE CASCADE,
    chemin       TEXT    NOT NULL,
    nom_original TEXT    NOT NULL,
    type_mime    TEXT    NOT NULL,
    taille       INTEGER NOT NULL CHECK (taille >= 0),
    cree_le      TEXT    NOT NULL
);
CREATE INDEX IF NOT EXISTS ix_message_conv ON message(conversation_id, cree_le);
CREATE INDEX IF NOT EXISTS ix_message_non_lu ON message(conversation_id, lu, auteur_id);
CREATE INDEX IF NOT EXISTS ix_pj_message ON message_piece_jointe(message_id);

CREATE TABLE IF NOT EXISTS blocage (
    bloqueur_id INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    bloque_id   INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    cree_le     TEXT NOT NULL,
    PRIMARY KEY (bloqueur_id, bloque_id),
    CHECK (bloqueur_id <> bloque_id)
);
CREATE INDEX IF NOT EXISTS ix_blocage_bloque ON blocage(bloque_id);

CREATE TABLE IF NOT EXISTS signalement (
    id          INTEGER PRIMARY KEY,
    auteur_id   INTEGER NOT NULL REFERENCES utilisateur(id),
    cible_type  TEXT    NOT NULL CHECK (cible_type IN ('UTILISATEUR','OFFRE','MESSAGE','RESERVATION')),
    cible_id    INTEGER NOT NULL,
    motif       TEXT    NOT NULL,
    description TEXT,
    etat        TEXT    NOT NULL DEFAULT 'NOUVEAU' CHECK (etat IN ('NOUVEAU','TRAITE','REJETE')),
    admin_id    INTEGER REFERENCES utilisateur(id),
    decision    TEXT,
    cree_le     TEXT    NOT NULL,
    traite_le   TEXT
);
CREATE INDEX IF NOT EXISTS ix_signalement_etat ON signalement(etat, cree_le);

CREATE TABLE IF NOT EXISTS badge (
    id          INTEGER PRIMARY KEY,
    code        TEXT NOT NULL UNIQUE,
    nom         TEXT NOT NULL,
    description TEXT NOT NULL,
    icone       TEXT NOT NULL DEFAULT 'etoile',
    couleur     TEXT NOT NULL DEFAULT '#4a3fc4'
);
CREATE TABLE IF NOT EXISTS utilisateur_badge (
    utilisateur_id INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    badge_id       INTEGER NOT NULL REFERENCES badge(id) ON DELETE CASCADE,
    attribue_le    TEXT NOT NULL,
    PRIMARY KEY (utilisateur_id, badge_id)
);

CREATE INDEX IF NOT EXISTS ix_offre_type ON offre(type, etat, competence_id);
CREATE INDEX IF NOT EXISTS ix_offre_reponse ON offre(reponse_a);
CREATE INDEX IF NOT EXISTS ix_creneau_debut ON creneau(debut);
CREATE INDEX IF NOT EXISTS ix_mouvement_res ON mouvement(reservation_id, type);
CREATE INDEX IF NOT EXISTS ix_notification_type ON notification(destinataire_id, type, cree_le);
CREATE UNIQUE INDEX IF NOT EXISTS ux_notification_rappel
    ON notification(destinataire_id, reservation_id, type)
    WHERE type IN ('RAPPEL_SEANCE','RAPPEL_CONFIRMATION');
SQL);

        // Les éventuels portefeuilles manquants sont créés, puis tous les
        // caches sont recalculés depuis le livret avant l'installation des
        // garde-fous.
        $db->pdo->exec("INSERT OR IGNORE INTO portefeuille(etudiant_id)
            SELECT id FROM utilisateur WHERE role = 'ETUDIANT'");
        $db->pdo->exec("UPDATE portefeuille
            SET disponible = COALESCE((SELECT SUM(effet_disponible) FROM mouvement m
                                       WHERE m.etudiant_id = portefeuille.etudiant_id), 0),
                bloque = COALESCE((SELECT SUM(effet_bloque) FROM mouvement m
                                   WHERE m.etudiant_id = portefeuille.etudiant_id), 0)");

        self::installerGardiensPortefeuille($db);
        self::seedCatalogueEtBadges($db);
    }

    private static function installerGardiensPortefeuille(Db $db): void
    {
        $db->pdo->exec(<<<'SQL'
DROP TRIGGER IF EXISTS trg_mouvement_avant_insertion;
DROP TRIGGER IF EXISTS trg_mouvement_apres_insertion;
DROP TRIGGER IF EXISTS trg_mouvement_immuable_maj;
DROP TRIGGER IF EXISTS trg_mouvement_immuable_suppression;
DROP TRIGGER IF EXISTS trg_portefeuille_coherence;

CREATE TRIGGER trg_mouvement_avant_insertion
BEFORE INSERT ON mouvement
FOR EACH ROW
WHEN NOT EXISTS (SELECT 1 FROM portefeuille WHERE etudiant_id = NEW.etudiant_id)
  OR (SELECT disponible FROM portefeuille WHERE etudiant_id = NEW.etudiant_id) + NEW.effet_disponible < 0
  OR (SELECT bloque FROM portefeuille WHERE etudiant_id = NEW.etudiant_id) + NEW.effet_bloque < 0
BEGIN
    SELECT RAISE(ABORT, 'Solde insuffisant pour cette opération.');
END;

CREATE TRIGGER trg_mouvement_apres_insertion
AFTER INSERT ON mouvement
FOR EACH ROW
BEGIN
    UPDATE portefeuille
       SET disponible = disponible + NEW.effet_disponible,
           bloque     = bloque + NEW.effet_bloque
     WHERE etudiant_id = NEW.etudiant_id;
END;

CREATE TRIGGER trg_mouvement_immuable_maj
BEFORE UPDATE ON mouvement
FOR EACH ROW
BEGIN
    SELECT RAISE(ABORT, 'Un mouvement de crédits est définitif.');
END;

CREATE TRIGGER trg_mouvement_immuable_suppression
BEFORE DELETE ON mouvement
FOR EACH ROW
BEGIN
    SELECT RAISE(ABORT, 'Un mouvement de crédits ne peut pas être supprimé.');
END;

CREATE TRIGGER trg_portefeuille_coherence
BEFORE UPDATE OF disponible, bloque ON portefeuille
FOR EACH ROW
WHEN NEW.disponible <> (SELECT COALESCE(SUM(effet_disponible), 0) FROM mouvement WHERE etudiant_id = NEW.etudiant_id)
  OR NEW.bloque <> (SELECT COALESCE(SUM(effet_bloque), 0) FROM mouvement WHERE etudiant_id = NEW.etudiant_id)
BEGIN
    SELECT RAISE(ABORT, 'Le portefeuille doit rester cohérent avec son livret de mouvements.');
END;
SQL);
    }

    private static function seedCatalogueEtBadges(Db $db): void
    {
        $categories = [
            ['Programmation', 'Langages, algorithmique et outils du développeur', '#2a6fdb',
                ['Python', 'Java', 'Développement web', 'Git', 'SQL']],
            ['Langues', 'Pratique orale et écrite des langues étrangères', '#d1495b',
                ['Anglais oral', 'Anglais écrit', 'Espagnol', 'Allemand']],
            ['Communication orale', "S'exprimer avec aisance devant un public", '#e07a1f',
                ['Prise de parole', 'Préparation de soutenance', "Entretien d'embauche"]],
            ['Maths & sciences', 'Comprendre plutôt que réciter', '#1f8a6e',
                ['Algèbre linéaire', 'Probabilités', 'Analyse']],
            ['Méthodes & outils', 'Organisation, bureautique et productivité', '#6b5bd6',
                ['Excel', 'Prise de notes', 'Gestion du temps', 'Recherche documentaire']],
            ['Création & design', 'Donner forme à ses idées', '#b34c8b',
                ['Photoshop', 'Figma', 'Dessin', 'Montage vidéo']],
        ];
        foreach ($categories as [$nom, $description, $couleur, $competences]) {
            $db->executer('INSERT OR IGNORE INTO categorie(nom, description, couleur) VALUES (?,?,?)',
                [$nom, $description, $couleur]);
            $id = (int) $db->valeur('SELECT id FROM categorie WHERE nom = ?', [$nom]);
            foreach ($competences as $competence) {
                $db->executer('INSERT OR IGNORE INTO competence(nom, categorie_id) VALUES (?,?)',
                    [$competence, $id]);
            }
        }

        $badges = [
            ['PREMIER_PAS', 'Premier pas', 'Créer son compte et compléter son profil.', 'profil', '#4a3fc4'],
            ['VERIFIE', 'Étudiant vérifié', 'Statut étudiant confirmé par le campus.', 'check', '#1f8a6e'],
            ['PREMIERE_SEANCE', 'Première séance', 'Première séance réalisée sur SkillSwap.', 'etincelle', '#e8a92c'],
            ['CINQ_SEANCES', 'Cinq séances', 'Cinq séances réalisées, un vrai rythme.', 'horloge', '#2a6fdb'],
            ['DIX_HEURES', 'Dix heures données', 'Dix heures de savoir transmises.', 'sablier', '#b34c8b'],
            ['CINQ_AVIS', 'Cinq avis reçus', 'La communauté recommande votre pédagogie.', 'etoile', '#e07a1f'],
        ];
        foreach ($badges as [$code, $nom, $description, $icone, $couleur]) {
            $db->executer('INSERT OR IGNORE INTO badge(code, nom, description, icone, couleur) VALUES (?,?,?,?,?)',
                [$code, $nom, $description, $icone, $couleur]);
        }
    }

    /**
     * Crée un administrateur si aucun n'existe. Le mot de passe est aléatoire
     * et n'est écrit que dans data/PREMIER_ACCES.txt (hors dépôt, protégé par
     * .htaccess). Il n'y a donc aucun mot de passe administrateur en source.
     */
    private static function creerPremierAdmin(Db $db, bool $ecrireIdentifiants): void
    {
        $admin = (int) ($db->valeur("SELECT COUNT(*) FROM utilisateur WHERE role = 'ADMIN'") ?? 0);
        if ($admin > 0) {
            return;
        }

        $motDePasse = self::motDePasseAleatoire();
        $service = new ServiceComptes($db);
        $service->inscrire('Admin', 'Système', 'admin@skillswap.ma', $motDePasse, $motDePasse, null, 'ADMIN');

        if ($ecrireIdentifiants) {
            self::ecrirePremierAcces($motDePasse);
        }
    }

    private static function motDePasseAleatoire(): string
    {
        // 20 caractères, avec au moins une lettre et un chiffre.
        return 'Sk' . bin2hex(random_bytes(9)) . '9a';
    }

    private static function ecrirePremierAcces(string $motDePasse): void
    {
        $dossier = dirname(__DIR__) . '/data';
        if (!is_dir($dossier) && !@mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException('Le dossier data/ est introuvable et ne peut pas être créé.');
        }
        $fichier = $dossier . '/PREMIER_ACCES.txt';
        $contenu = "SkillSwap Campus — accès administrateur initial\n"
            . "Créé le : " . date('Y-m-d H:i:s') . "\n\n"
            . "Adresse électronique : admin@skillswap.ma\n"
            . "Mot de passe : " . $motDePasse . "\n\n"
            . "Conservez ce mot de passe dans un gestionnaire de mots de passe.\n"
            . "Connectez-vous, changez-le immédiatement depuis Administration → Mot de passe,\n"
            . "puis supprimez ce fichier du serveur.\n";
        if (@file_put_contents($fichier, $contenu, LOCK_EX) === false) {
            throw new RuntimeException(
                'Impossible d’écrire data/PREMIER_ACCES.txt. Vérifiez les droits du dossier data/.'
            );
        }
        @chmod($fichier, 0600);
    }
}
