<?php
declare(strict_types=1);

final class AuthControleur extends Controleur
{
    public function accueil(): never
    {
        $u = Securite::utilisateur();
        if ($u) {
            rediriger($u['role'] === 'ADMIN' ? '/admin' : '/tableau-de-bord');
        }
        $this->afficherBienvenue();
    }

    /** Page d’accueil publique consultable même lorsqu’une session est ouverte. */
    public function bienvenue(): never
    {
        $this->afficherBienvenue();
    }

    private function afficherBienvenue(): never
    {
        vue('auth/bienvenue', ['titre' => 'Bienvenue', 'pleinEcran' => true,
            'stats' => $this->svcAdmin()->statistiquesPubliques(),
            'creditsBienvenue' => (int) App::config()['welcome_credits'],
            'vitrine' => array_slice($this->svcOffres()->rechercher(['tri' => 'recent']), 0, 3)]);
    }

    public function inscription(): never
    {
        if (Securite::utilisateur()) {
            rediriger('/');
        }
        $valeurs = [
            'prenom' => $this->post('prenom') ?? '',
            'nom' => $this->post('nom') ?? '',
            'email' => $this->post('email') ?? '',
            'filiere' => $this->post('filiere') ?? '',
            'mot_de_passe' => $this->post('mot_de_passe') ?? '',
            'confirmation' => $this->post('confirmation') ?? '',
        ];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = Validation::formulaire($valeurs, [
                'prenom' => ['libelle' => 'Prénom', 'min' => 2, 'max' => 50],
                'nom' => ['libelle' => 'Nom', 'min' => 2, 'max' => 50],
                'email' => ['libelle' => 'Adresse électronique', 'email' => true, 'max' => 190],
                'filiere' => ['libelle' => 'Filière', 'min' => 2, 'max' => 60],
                'mot_de_passe' => ['libelle' => 'Mot de passe', 'mot_de_passe' => true],
                'confirmation' => ['libelle' => 'Confirmation', 'egal_a' => 'mot_de_passe',
                    'message_egal' => 'Les deux mots de passe ne correspondent pas.'],
            ]);
            if ($erreurs === []) {
                [$ok, $uid] = $this->tenter(fn() => $this->svcComptes()->inscrire($this->post('nom'), $this->post('prenom'),
                    $this->post('email'), $this->post('mot_de_passe'), $this->post('confirmation'), $this->post('filiere')));
                if ($ok) {
                    $compte = $this->svcComptes()->utilisateur($uid);
                    Securite::connecter($compte);
                    $credits = max(0, (int) App::config()['welcome_credits']);
                    $heures = $credits . ' heure' . ($credits > 1 ? 's' : '');
                    if ($compte !== null && (int) $compte['verifie'] === 1) {
                        flash('succes', $credits > 0
                            ? "Compte créé et vérifié ! $heures de bienvenue ont été ajoutées à votre portefeuille."
                            : 'Compte créé et vérifié ! Suivez les étapes pour démarrer.');
                    } else {
                        flash('succes', $credits > 0
                            ? "Compte créé ! Faites vérifier votre statut étudiant depuis vos paramètres pour recevoir $heures de bienvenue."
                            : 'Compte créé ! Faites vérifier votre statut étudiant depuis vos paramètres.');
                    }
                    rediriger('/tableau-de-bord');
                }
            }
        }
        vue('auth/inscription', ['titre' => 'Inscription', 'f' => $valeurs, 'erreurs' => $erreurs]);
    }

    public function connexion(): never
    {
        if (Securite::utilisateur()) {
            rediriger('/');
        }
        $email = $this->post('email') ?? '';
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = Validation::formulaire(
                ['email' => $email, 'mot_de_passe' => $this->post('mot_de_passe') ?? ''],
                [
                    'email' => ['libelle' => 'Adresse électronique', 'email' => true, 'max' => 190],
                    'mot_de_passe' => ['libelle' => 'Mot de passe'],
                ]
            );
            if ($erreurs === []) {
                [$ok, $u] = $this->tenter(fn() => $this->svcComptes()->authentifier($this->post('email'), $this->post('mot_de_passe')));
                if ($ok) {
                    // Régularise les comptes vérifiés créés avant l'activation
                    // du bonus : ils reçoivent leurs 2 h à la première connexion.
                    $this->svcComptes()->attribuerBienvenue((int) $u['id']);
                    Securite::connecter($u);
                    flash('succes', "Bonjour {$u['prenom']} !");
                    $suivant = chemin_interne($this->get('suivant'), '/');
                    rediriger($suivant);
                }
            }
        }
        vue('auth/connexion', ['titre' => 'Connexion', 'email' => $email, 'erreurs' => $erreurs]);
    }

    public function deconnexion(): never
    {
        Securite::deconnecter();
        rediriger('/connexion?deconnecte=1');
    }
}
