<?php
declare(strict_types=1);

/**
 * Les fichiers sont stockés hors de la racine web. Chaque octet servi passe
 * donc par ici, avec un contrôle d'accès serveur.
 */
final class FichiersControleur extends Controleur
{
    public function avatar(string $id): never
    {
        Securite::exigerConnexion();
        $chemin = $this->db->valeur('SELECT avatar FROM utilisateur WHERE id = ?', [(int) $id]);
        if (!is_string($chemin) || $chemin === '') {
            throw new ErreurHttp(404);
        }
        Televersement::servir($chemin);
    }

    public function piece(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $piece = $this->svcMessagerie()->piece((int) $id, (int) $u['id']);
        if ($piece === null) {
            throw new ErreurHttp(404);
        }
        Televersement::servir($piece['chemin'], $this->get('telecharger') === '1' ? $piece['nom_original'] : null);
    }

    public function preuve(string $id): never
    {
        $u = Securite::exigerConnexion();
        $d = $this->db->un('SELECT * FROM verification_demande WHERE id = ?', [(int) $id]);
        if ($d === null) {
            throw new ErreurHttp(404);
        }
        if ($u['role'] !== 'ADMIN' && (int) $d['etudiant_id'] !== (int) $u['id']) {
            throw new ErreurHttp(403);
        }
        Televersement::servir($d['preuve'], $d['nom_original'] ?: null);
    }
}
