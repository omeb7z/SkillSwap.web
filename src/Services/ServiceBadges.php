<?php
declare(strict_types=1);

/**
 * Badges calculés à partir de l'activité réelle. Aucun badge n'est attribué
 * manuellement : les conditions sont toutes relues en base.
 */
final class ServiceBadges extends Service
{
    public function mettreAJour(int $uid): array
    {
        $u = $this->db->un('SELECT verifie, bio, filiere FROM utilisateur WHERE id = ?', [$uid]);
        if ($u === null) {
            return [];
        }
        $proposees = (int) ($this->db->valeur(
            "SELECT COUNT(*) FROM etudiant_competence WHERE etudiant_id = ? AND sens = 'PROPOSEE'", [$uid]) ?? 0);
        $recherchees = (int) ($this->db->valeur(
            "SELECT COUNT(*) FROM etudiant_competence WHERE etudiant_id = ? AND sens = 'RECHERCHEE'", [$uid]) ?? 0);
        $seances = (int) ($this->db->valeur(
            "SELECT COUNT(*) FROM reservation WHERE (beneficiaire_id = ? OR intervenant_id = ?) AND etat = 'REALISEE'",
            [$uid, $uid]) ?? 0);
        $heures = (int) ($this->db->valeur(
            "SELECT COALESCE(SUM(quantite),0) FROM mouvement WHERE etudiant_id = ? AND type = 'TRANSFERT_ENTRANT'",
            [$uid]) ?? 0);
        $avis = (int) ($this->db->valeur('SELECT COUNT(*) FROM evaluation WHERE cible_id = ?', [$uid]) ?? 0);

        $conditions = [
            'PREMIER_PAS' => (int) $u['verifie'] === 1 && trim((string) $u['filiere']) !== ''
                && mb_strlen(trim((string) $u['bio'])) >= 20 && $proposees > 0 && $recherchees > 0,
            'VERIFIE' => (int) $u['verifie'] === 1,
            'PREMIERE_SEANCE' => $seances >= 1,
            'CINQ_SEANCES' => $seances >= 5,
            'DIX_HEURES' => $heures >= 10,
            'CINQ_AVIS' => $avis >= 5,
        ];

        $attribues = [];
        $this->db->transaction(function () use ($uid, $conditions, &$attribues): void {
            foreach ($conditions as $code => $ok) {
                if (!$ok) {
                    continue;
                }
                $badge = $this->db->un('SELECT * FROM badge WHERE code = ?', [$code]);
                if ($badge === null) {
                    continue;
                }
                $existe = (bool) $this->db->valeur(
                    'SELECT 1 FROM utilisateur_badge WHERE utilisateur_id = ? AND badge_id = ?',
                    [$uid, $badge['id']]);
                if ($existe) {
                    continue;
                }
                $this->db->executer('INSERT INTO utilisateur_badge(utilisateur_id, badge_id, attribue_le) VALUES (?,?,?)',
                    [$uid, $badge['id'], $this->maintenant()]);
                $this->notifier($uid, 'Nouveau badge débloqué : « ' . $badge['nom'] . ' ».', '/profil#badges', 'BADGE');
                $attribues[] = $badge;
            }
        });
        return $attribues;
    }

    public function tous(): array
    {
        return $this->db->tous('SELECT b.*,
                (SELECT COUNT(*) FROM utilisateur_badge ub WHERE ub.badge_id = b.id) AS nombre
            FROM badge b ORDER BY b.id');
    }
}
