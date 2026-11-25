<?php
declare(strict_types=1);

final class OffresControleur extends Controleur
{
    public function catalogue(): never
    {
        $u = Securite::exigerConnexion();
        $f = ['q' => $this->get('q'), 'categorie' => (int) $this->get('categorie') ?: null,
            'niveau' => $this->get('niveau'), 'mode' => $this->get('mode'), 'date' => $this->get('date'),
            'duree' => $this->get('duree'), 'tri' => $this->get('tri') ?: 'pertinence'];
        $resultats = $this->svcOffres()->rechercher($f);
        $favoris = $u['role'] === 'ETUDIANT' ? $this->svcFavoris()->idsOffres((int) $u['id']) : [];
        // Détection explicite : un tableau filtré peut contenir des valeurs
        // considérées comme « vides » par array_filter et afficher à tort
        // l'état « aucun résultat » alors qu'aucun filtre n'est actif.
        // Le tri n'est pas un critère de recherche : le modifier seul ne doit
        // pas transformer un catalogue vide en « aucune correspondance ».
        $rechercheActive = $f['q'] !== ''
            || $f['categorie'] !== null
            || $f['niveau'] !== ''
            || $f['mode'] !== ''
            || $f['date'] !== ''
            || $f['duree'] !== '';
        $brouillons = [];
        if ($u['role'] === 'ETUDIANT') {
            foreach ($this->svcOffres()->offresDe((int) $u['id']) as $offre) {
                if (($offre['etat'] ?? '') === 'BROUILLON') {
                    $brouillons[] = $offre;
                }
            }
        }
        vue('offres/catalogue', ['titre' => 'Catalogue', 'resultats' => $resultats, 'f' => $f,
            'favoris' => $favoris, 'brouillons' => $brouillons,
            'categories' => $this->svcCatalogue()->categories(true), 'rechercheActive' => $rechercheActive]);
    }

    public function suggestions(): never
    {
        $u = Securite::exigerEtudiant();
        $suggestions = $this->svcOffres()->suggestions((int) $u['id'], 30);
        $favoris = $this->svcFavoris()->idsOffres((int) $u['id']);
        vue('offres/suggestions', ['titre' => 'Pour moi', 'suggestions' => $suggestions,
            'favoris' => $favoris,
            'recherchees' => $this->svcComptes()->competencesDe((int) $u['id'], 'RECHERCHEE')]);
    }

    public function fiche(string $id): never
    {
        $u = Securite::exigerConnexion();
        $o = $this->svcOffres()->offre((int) $id);
        if ($o === null) {
            throw new ErreurHttp(404);
        }
        $proprietaire = (int) $o['intervenant_id'] === (int) $u['id'];
        $visible = $o['etat'] === 'PUBLIEE' && !(int) $o['masquee'] && (int) $o['intervenant_actif'];
        if (!($visible || $proprietaire || $u['role'] === 'ADMIN')) {
            throw new ErreurHttp(404);
        }
        $mesDemandes = [];
        if ($u['role'] === 'ETUDIANT' && !$proprietaire) {
            foreach ($this->svcReservations()->demandesEnvoyees((int) $u['id']) as $r) {
                if (in_array($r['etat'], ['EN_ATTENTE', 'ACCEPTEE'], true)) {
                    $mesDemandes[(int) $r['creneau_id']] = $r;
                }
            }
        }
        $favori = false;
        $bloque = false;
        if ($u['role'] === 'ETUDIANT' && !$proprietaire) {
            $favori = isset($this->svcFavoris()->idsOffres((int) $u['id'])[(int) $id]);
            $bloque = $this->svcMessagerie()->estBloque((int) $u['id'], (int) $o['intervenant_id']);
        }
        $propositions = [];
        if (($o['type'] ?? 'PROPOSITION') === 'RECHERCHE') {
            $propositions = $this->db->tous(
                "SELECT p.id, p.titre, p.duree, p.niveau, p.mode, p.cree_le, u.prenom || ' ' || u.nom AS intervenant,
                        u.verifie AS intervenant_verifie
                 FROM offre p JOIN utilisateur u ON u.id = p.intervenant_id
                 WHERE p.reponse_a = ? AND p.etat = 'PUBLIEE' AND p.masquee = 0 AND u.actif = 1
                 ORDER BY p.cree_le DESC", [(int) $id]);
        }
        vue('offres/fiche', [
            'titre' => $o['titre'], 'o' => $o, 'proprietaire' => $proprietaire, 'visible' => $visible,
            'creneaux' => ($o['type'] ?? 'PROPOSITION') === 'RECHERCHE' ? [] : $this->svcOffres()->creneauxOffre((int) $id),
            'propositions' => $propositions,
            'mesDemandes' => $mesDemandes, 'favori' => $favori, 'bloque' => $bloque,
            'note' => $this->svcComptes()->noteMoyenne((int) $o['intervenant_id']),
            'avis' => array_slice($this->svcEvaluations()->recues((int) $o['intervenant_id']), 0, 3),
            'manque' => ServiceOffres::champsManquants($o, $this->svcOffres()->creneauxFutursLibres((int) $id), (string) $o['type']),
            'maintenant' => Horloge::maintenantTxt($this->db),
            'solde' => $u['role'] === 'ETUDIANT' ? $this->svcComptes()->portefeuille((int) $u['id']) : null,
        ]);
    }

    public function mesOffres(): never
    {
        $u = Securite::exigerEtudiant();
        vue('offres/mes_offres', ['titre' => 'Mes offres', 'offres' => $this->svcOffres()->offresDe((int) $u['id'])]);
    }

    public function nouvelle(): never
    {
        $this->formulaire(null);
    }

    public function modifier(string $id): never
    {
        $this->formulaire((int) $id);
    }

    private function formulaire(?int $id): never
    {
        $u = Securite::exigerEtudiant();
        $o = $id ? $this->svcOffres()->offre($id) : [];
        if ($id && ($o === null || (int) $o['intervenant_id'] !== (int) $u['id'])) {
            throw new ErreurHttp(404);
        }
        if (!$id) {
            $type = $this->get('type') === 'RECHERCHE' ? 'RECHERCHE' : 'PROPOSITION';
            $o = ['type' => $type];
            $reponse = (int) $this->get('reponse_a');
            if ($reponse > 0) {
                $demande = $this->svcOffres()->demandeOuverte($reponse, (int) $u['id']);
                if ($demande !== null) {
                    $o = array_merge($o, [
                        'type' => 'PROPOSITION', 'reponse_a' => $reponse,
                        'titre' => 'Séance pour ' . $demande['titre'],
                        'competence_id' => $demande['competence_id'],
                        'niveau' => $demande['niveau'], 'duree' => $demande['duree'], 'mode' => $demande['mode'],
                        'description' => '',
                    ]);
                }
            }
        }
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $valeurs = [];
            foreach (['titre', 'competence_id', 'description', 'niveau', 'duree', 'mode', 'type', 'reponse_a'] as $cle) {
                $valeur = $_POST[$cle] ?? '';
                $valeurs[$cle] = is_scalar($valeur) ? (string) $valeur : '';
            }
            if (!in_array($valeurs['type'], ['PROPOSITION', 'RECHERCHE'], true)) {
                $valeurs['type'] = 'PROPOSITION';
            }
            if ($valeurs['reponse_a'] !== '' && !ctype_digit($valeurs['reponse_a'])) {
                $valeurs['reponse_a'] = '';
            }
            $erreurs = Validation::formulaire($valeurs, [
                'titre' => ['libelle' => $valeurs['type'] === 'RECHERCHE' ? 'Ce que vous voulez apprendre' : 'Titre', 'min' => 3, 'max' => 80],
                'description' => ['libelle' => 'Description', 'obligatoire' => false, 'max' => 1500],
            ]);
            if (array_key_exists('competence_id', $_POST) && $valeurs['competence_id'] !== ''
                && !ctype_digit($valeurs['competence_id'])) {
                $erreurs['competence_id'] = 'Choisissez une compétence dans la liste.';
            }
            if ($valeurs['niveau'] !== '' && !isset(Libelles::NIVEAUX[$valeurs['niveau']])) {
                $erreurs['niveau'] = 'Choisissez un niveau valide.';
            }
            if ($valeurs['duree'] !== '' && !in_array($valeurs['duree'], ['1', '2'], true)) {
                $erreurs['duree'] = 'Choisissez une durée d’une ou deux heures.';
            }
            if ($valeurs['mode'] !== '' && !isset(Libelles::MODES[$valeurs['mode']])) {
                $erreurs['mode'] = 'Choisissez un mode de déroulement valide.';
            }
            if ($erreurs === []) {
                [$ok, $nid] = $this->tenter(fn() => $this->svcOffres()->enregistrerOffre((int) $u['id'], $_POST, $id),
                    $valeurs['type'] === 'RECHERCHE' ? 'Demande d’apprentissage enregistrée.' : 'Offre enregistrée.');
                if ($ok) {
                    rediriger("/offres/$nid");
                }
            }
            $o = array_merge($o ?: [], $valeurs);
        }
        vue('offres/formulaire', [
            'titre' => $id ? "Modifier l'offre" : (($o['type'] ?? 'PROPOSITION') === 'RECHERCHE'
                ? 'Demander à apprendre' : 'Nouvelle offre'),
            'o' => $o, 'id' => $id,
            'groupes' => $this->svcCatalogue()->competencesParCategorie(), 'erreurs' => $erreurs,
        ]);
    }

    /** Réponse à une demande d'apprentissage : ouvre le formulaire prérempli. */
    public function proposer(string $id): never
    {
        $u = Securite::exigerEtudiant();
        if ($this->svcOffres()->demandeOuverte((int) $id, (int) $u['id']) === null) {
            throw new ErreurHttp(404);
        }
        rediriger('/offres/nouvelle?reponse_a=' . (int) $id);
    }

    public function publier(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $offre = $this->svcOffres()->offre((int) $id);
        $this->tenter(fn() => $this->svcOffres()->publierOffre((int) $u['id'], (int) $id),
            ($offre['type'] ?? 'PROPOSITION') === 'RECHERCHE'
                ? 'Demande publiée : les étudiants qui peuvent vous aider peuvent maintenant proposer une séance.'
                : 'Offre publiée : elle apparaît maintenant dans le catalogue.');
        rediriger("/offres/$id");
    }

    public function archiver(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $this->tenter(fn() => $this->svcOffres()->archiverOffre((int) $u['id'], (int) $id),
            'Offre archivée. Les demandes en attente ont été annulées ; les séances acceptées sont maintenues.');
        rediriger("/offres/$id");
    }

    public function ajouterCreneau(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $this->tenter(fn() => $this->svcOffres()->ajouterCreneau((int) $u['id'], (int) $id, $this->post('debut'), $this->post('fin'),
            $this->post('lieu'), $this->post('lien')), 'Créneau ajouté.');
        rediriger("/offres/$id#creneaux");
    }

    public function supprimerCreneau(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $offre = $this->db->valeur('SELECT offre_id FROM creneau WHERE id = ?', [(int) $id]);
        $this->tenter(fn() => $this->svcOffres()->supprimerCreneau((int) $u['id'], (int) $id), 'Créneau retiré.');
        rediriger($offre ? "/offres/$offre#creneaux" : '/mes-offres');
    }
}
