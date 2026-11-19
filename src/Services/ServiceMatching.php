<?php
declare(strict_types=1);

/**
 * Mise en relation à partir des compétences déclarées dans les profils.
 * Aucun algorithme opaque : chaque suggestion est accompagnée de sa raison.
 */
final class ServiceMatching extends Service
{
    private function ids(int $uid, string $sens): array
    {
        return array_map('intval', array_column($this->db->tous(
            'SELECT competence_id FROM etudiant_competence WHERE etudiant_id = ? AND sens = ?',
            [$uid, $sens]), 'competence_id'));
    }

    private function profils(int $uid, array $ids, string $sens, int $limite): array
    {
        if ($ids === []) {
            return [];
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT u.id, u.prenom, u.nom, u.filiere, u.bio, u.avatar, u.verifie, u.derniere_activite,
                       GROUP_CONCAT(DISTINCT c.nom) AS competences,
                       COUNT(DISTINCT ec.competence_id) AS points,
                       (SELECT ROUND(AVG(e.note), 1) FROM evaluation e WHERE e.cible_id = u.id) AS note,
                       (SELECT COUNT(*) FROM evaluation e WHERE e.cible_id = u.id) AS avis,
                       (SELECT COUNT(*) FROM offre o WHERE o.intervenant_id = u.id AND o.etat = 'PUBLIEE'
                          AND o.masquee = 0 AND o.type = 'PROPOSITION') AS offres
                FROM utilisateur u JOIN etudiant_competence ec ON ec.etudiant_id = u.id
                JOIN competence c ON c.id = ec.competence_id
                WHERE u.actif = 1 AND u.role = 'ETUDIANT' AND u.id <> ? AND ec.sens = ?
                  AND ec.competence_id IN ($marques)
                GROUP BY u.id ORDER BY points DESC, (note IS NULL), note DESC, u.prenom LIMIT " . max(1, min(50, $limite));
        $params = array_merge([$uid, $sens], $ids);
        $lignes = $this->db->tous($sql, $params);
        foreach ($lignes as &$l) {
            $l['raison'] = $sens === 'PROPOSEE'
                ? 'Peut vous transmettre : ' . $l['competences']
                : 'Veut apprendre : ' . $l['competences'];
            $l['score'] = min(100, 30 + ((int) $l['points'] * 25) + ((float) ($l['note'] ?? 0) * 4));
        }
        unset($l);
        return $lignes;
    }

    /** Profils qui peuvent m'apprendre ce que je cherche. */
    public function peuventMaider(int $uid, int $limite = 12): array
    {
        return $this->profils($uid, $this->ids($uid, 'RECHERCHEE'), 'PROPOSEE', $limite);
    }

    /** Profils à qui je peux transmettre ce que je propose. */
    public function jePeuxAider(int $uid, int $limite = 12): array
    {
        return $this->profils($uid, $this->ids($uid, 'PROPOSEE'), 'RECHERCHEE', $limite);
    }

    public function offresPourMoi(int $uid, int $limite = 12): array
    {
        return (new ServiceOffres($this->db))->matching($uid, $limite);
    }
}
