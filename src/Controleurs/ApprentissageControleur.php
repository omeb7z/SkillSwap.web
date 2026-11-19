<?php
declare(strict_types=1);

/** Demandes d'apprentissage publiées par les étudiants. */
final class ApprentissageControleur extends Controleur
{
    public function index(): never
    {
        $u = Securite::exigerEtudiant();
        $f = [
            'q' => $this->get('q'),
            'categorie' => (int) $this->get('categorie') ?: null,
        ];
        $demandes = $this->svcOffres()->demandesApprentissage($f);
        $favoris = $this->svcFavoris()->idsOffres((int) $u['id']);
        foreach ($demandes as &$d) {
            $d['favori'] = isset($favoris[(int) $d['id']]);
        }
        unset($d);
        vue('offres/apprentissage', [
            'titre' => 'Demandes d’apprentissage',
            'demandes' => $demandes,
            'f' => $f,
            'categories' => $this->svcCatalogue()->categories(true),
            'rechercheActive' => (bool) array_filter($f),
        ]);
    }

    public function nouvelle(): never
    {
        Securite::exigerEtudiant();
        rediriger('/offres/nouvelle?type=RECHERCHE');
    }
}
