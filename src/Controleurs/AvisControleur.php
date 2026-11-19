<?php
declare(strict_types=1);

/** Avis reçus et donnés par l'étudiant. */
final class AvisControleur extends Controleur
{
    public function index(): never
    {
        $u = Securite::exigerEtudiant();
        $uid = (int) $u['id'];
        vue('etudiant/avis', [
            'titre' => 'Mes avis',
            'recues' => $this->svcEvaluations()->recues($uid),
            'envoyees' => $this->svcEvaluations()->envoyees($uid),
            'note' => $this->svcComptes()->noteMoyenne($uid),
            'stats' => $this->svcComptes()->statistiquesEtudiant($uid),
        ]);
    }
}
