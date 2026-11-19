<?php
declare(strict_types=1);

/** Mise en relation par compétences : qui peut m'aider, qui puis-je aider. */
final class MatchingControleur extends Controleur
{
    public function index(): never
    {
        $u = Securite::exigerEtudiant();
        $uid = (int) $u['id'];
        $favoris = $this->svcFavoris()->idsProfils($uid);
        $peuvent = $this->svcMatching()->peuventMaider($uid, 20);
        $aider = $this->svcMatching()->jePeuxAider($uid, 20);
        foreach ($peuvent as &$p) {
            $p['favori'] = isset($favoris[(int) $p['id']]);
        }
        foreach ($aider as &$p) {
            $p['favori'] = isset($favoris[(int) $p['id']]);
        }
        unset($p);
        $offres = $this->svcMatching()->offresPourMoi($uid, 12);
        $favorisOffres = $this->svcFavoris()->idsOffres($uid);
        foreach ($offres as &$o) {
            $o['favori'] = isset($favorisOffres[(int) $o['id']]);
        }
        unset($o);
        vue('etudiant/matching', [
            'titre' => 'Mise en relation',
            'peuventMaider' => $peuvent,
            'jePeuxAider' => $aider,
            'offres' => $offres,
            'recherchees' => $this->svcComptes()->competencesDe($uid, 'RECHERCHEE'),
            'proposees' => $this->svcComptes()->competencesDe($uid, 'PROPOSEE'),
        ]);
    }
}
