<?php
declare(strict_types=1);

/** Favoris d'offres et de profils, strictement rattachés à l'étudiant connecté. */
final class ServiceFavoris extends Service
{
    public function basculerOffre(int $uid, int $oid): bool
    {
        return $this->db->transaction(function () use ($uid, $oid): bool {
            $visible = $this->db->valeur(
                "SELECT 1 FROM offre o JOIN utilisateur u ON u.id = o.intervenant_id
                 WHERE o.id = ? AND o.etat = 'PUBLIEE' AND o.masquee = 0 AND u.actif = 1", [$oid]);
            $this->exiger($visible, 'Cette offre n’est pas disponible.');
            $deja = (bool) $this->db->valeur(
                'SELECT 1 FROM favori_offre WHERE etudiant_id = ? AND offre_id = ?', [$uid, $oid]);
            if ($deja) {
                $this->db->executer('DELETE FROM favori_offre WHERE etudiant_id = ? AND offre_id = ?', [$uid, $oid]);
                return false;
            }
            $this->db->executer('INSERT INTO favori_offre(etudiant_id, offre_id, cree_le) VALUES (?,?,?)',
                [$uid, $oid, $this->maintenant()]);
            return true;
        });
    }

    public function basculerProfil(int $uid, int $profil): bool
    {
        $this->exiger($uid !== $profil, 'Vous ne pouvez pas vous ajouter vous-même.');
        return $this->db->transaction(function () use ($uid, $profil): bool {
            $this->exiger((bool) $this->db->valeur(
                "SELECT 1 FROM utilisateur WHERE id = ? AND role = 'ETUDIANT' AND actif = 1", [$profil]),
                'Profil introuvable.');
            $deja = (bool) $this->db->valeur(
                'SELECT 1 FROM favori_profil WHERE etudiant_id = ? AND profil_id = ?', [$uid, $profil]);
            if ($deja) {
                $this->db->executer('DELETE FROM favori_profil WHERE etudiant_id = ? AND profil_id = ?', [$uid, $profil]);
                return false;
            }
            $this->db->executer('INSERT INTO favori_profil(etudiant_id, profil_id, cree_le) VALUES (?,?,?)',
                [$uid, $profil, $this->maintenant()]);
            return true;
        });
    }

    public function offres(int $uid): array
    {
        return $this->db->tous(
            "SELECT o.*, c.nom AS competence, k.nom AS categorie, k.couleur,
                    u.prenom || ' ' || u.nom AS intervenant, u.verifie AS intervenant_verifie,
                    (SELECT MIN(cr.debut) FROM creneau cr WHERE cr.offre_id = o.id AND cr.supprime = 0
                       AND cr.debut > :now AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.creneau_id = cr.id
                         AND r.etat IN ('ACCEPTEE','EN_LITIGE','REALISEE'))) AS prochain,
                    (SELECT ROUND(AVG(e.note), 1) FROM evaluation e WHERE e.cible_id = o.intervenant_id) AS note
             FROM favori_offre f JOIN offre o ON o.id = f.offre_id
             JOIN utilisateur u ON u.id = o.intervenant_id
             LEFT JOIN competence c ON c.id = o.competence_id LEFT JOIN categorie k ON k.id = c.categorie_id
             WHERE f.etudiant_id = :uid AND o.etat = 'PUBLIEE' AND o.masquee = 0 AND u.actif = 1
             ORDER BY f.cree_le DESC", ['uid' => $uid, 'now' => $this->maintenant()]);
    }

    public function profils(int $uid): array
    {
        return $this->db->tous(
            "SELECT u.id, u.prenom, u.nom, u.filiere, u.bio, u.avatar, u.verifie, u.derniere_activite,
                    (SELECT ROUND(AVG(e.note), 1) FROM evaluation e WHERE e.cible_id = u.id) AS note,
                    (SELECT COUNT(*) FROM evaluation e WHERE e.cible_id = u.id) AS avis,
                    (SELECT COUNT(*) FROM offre o WHERE o.intervenant_id = u.id AND o.etat = 'PUBLIEE' AND o.masquee = 0) AS offres
             FROM favori_profil f JOIN utilisateur u ON u.id = f.profil_id
             WHERE f.etudiant_id = ? AND u.actif = 1 AND u.role = 'ETUDIANT'
             ORDER BY f.cree_le DESC", [$uid]);
    }

    /** @return array<int, bool> */
    public function idsOffres(int $uid): array
    {
        $r = [];
        foreach ($this->db->tous('SELECT offre_id FROM favori_offre WHERE etudiant_id = ?', [$uid]) as $l) {
            $r[(int) $l['offre_id']] = true;
        }
        return $r;
    }

    /** @return array<int, bool> */
    public function idsProfils(int $uid): array
    {
        $r = [];
        foreach ($this->db->tous('SELECT profil_id FROM favori_profil WHERE etudiant_id = ?', [$uid]) as $l) {
            $r[(int) $l['profil_id']] = true;
        }
        return $r;
    }
}
