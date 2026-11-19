<?php
declare(strict_types=1);

/** Offres et profils favoris de l'étudiant connecté. */
final class FavorisControleur extends Controleur
{
    public function index(): never
    {
        $u = Securite::exigerEtudiant();
        $uid = (int) $u['id'];
        vue('etudiant/favoris', [
            'titre' => 'Mes favoris',
            'offres' => $this->svcFavoris()->offres($uid),
            'profils' => $this->svcFavoris()->profils($uid),
        ]);
    }

    public function offre(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $retour = chemin_interne($this->post('retour'), '/favoris');
        [$ok, $ajoute] = $this->tenter(fn() => $this->svcFavoris()->basculerOffre((int) $u['id'], (int) $id));
        if ($ok) {
            flash('succes', $ajoute ? 'Offre ajoutée à vos favoris.' : 'Offre retirée de vos favoris.');
        }
        rediriger($retour);
    }

    public function profil(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $retour = chemin_interne($this->post('retour'), '/favoris');
        [$ok, $ajoute] = $this->tenter(fn() => $this->svcFavoris()->basculerProfil((int) $u['id'], (int) $id));
        if ($ok) {
            flash('succes', $ajoute ? 'Profil ajouté à vos favoris.' : 'Profil retiré de vos favoris.');
        }
        rediriger($retour);
    }
}
