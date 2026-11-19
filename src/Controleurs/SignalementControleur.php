<?php
declare(strict_types=1);

/** Signalement générique d'un profil, d'une offre, d'un message ou d'une séance. */
final class SignalementControleur extends Controleur
{
    public function creer(): never
    {
        $u = Securite::exigerEtudiant();
        $retour = chemin_interne($this->post('retour'), '/notifications');
        [$ok] = $this->tenter(fn() => $this->svcSignalements()->signaler(
            (int) $u['id'],
            (string) $this->post('cible_type'),
            (int) $this->post('cible_id'),
            $this->post('motif'),
            $this->post('description')
        ), 'Signalement transmis à l’administration. Merci de contribuer à la sécurité du campus.');
        rediriger($ok ? '/notifications' : $retour);
    }
}
