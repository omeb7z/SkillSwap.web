<?php
declare(strict_types=1);

/** Signalements de contenus et de comportements, traités par l'administration. */
final class ServiceSignalements extends Service
{
    public const MOTIFS = [
        'HARCELEMENT' => 'Harcèlement ou propos déplacés',
        'FAUSSE_INFORMATION' => 'Fausse information / usurpation',
        'CONTENU_ILLICITE' => 'Contenu illicite',
        'NO_SHOW' => 'Absence répétée à une séance',
        'AUTRE' => 'Autre problème',
    ];

    public function signaler(int $auteur, string $type, int $cible, ?string $motif, ?string $description): int
    {
        $this->exiger(isset(self::MOTIFS[$motif]), 'Choisissez un motif de signalement.');
        $description = $this->texte($description, 'Description', 5, 1000);
        $this->exiger(in_array($type, ['UTILISATEUR', 'OFFRE', 'MESSAGE', 'RESERVATION'], true),
            'Type de signalement invalide.');
        $this->verifierCible($auteur, $type, $cible);
        return $this->db->transaction(function () use ($auteur, $type, $cible, $motif, $description): int {
            $deja = (bool) $this->db->valeur(
                "SELECT 1 FROM signalement WHERE auteur_id = ? AND cible_type = ? AND cible_id = ? AND etat = 'NOUVEAU'",
                [$auteur, $type, $cible]);
            $this->exiger(!$deja, 'Vous avez déjà signalé ce contenu ; il est en cours d’examen.');
            return $this->db->inserer(
                'INSERT INTO signalement(auteur_id, cible_type, cible_id, motif, description, cree_le)
                 VALUES (?,?,?,?,?,?)',
                [$auteur, $type, $cible, $motif, $description, $this->maintenant()]);
        });
    }

    private function verifierCible(int $auteur, string $type, int $cible): void
    {
        switch ($type) {
            case 'UTILISATEUR':
                $this->exiger($cible !== $auteur, 'Vous ne pouvez pas vous signaler vous-même.');
                $this->exiger((bool) $this->db->valeur(
                    "SELECT 1 FROM utilisateur WHERE id = ? AND role = 'ETUDIANT'", [$cible]), 'Étudiant introuvable.');
                break;
            case 'OFFRE':
                $this->exiger((bool) $this->db->valeur('SELECT 1 FROM offre WHERE id = ?', [$cible]), 'Offre introuvable.');
                break;
            case 'MESSAGE':
                $ok = $this->db->valeur(
                    'SELECT 1 FROM message m JOIN conversation c ON c.id = m.conversation_id
                     WHERE m.id = ? AND (c.utilisateur_a = ? OR c.utilisateur_b = ?)', [$cible, $auteur, $auteur]);
                $this->exiger((bool) $ok, 'Message introuvable.');
                break;
            case 'RESERVATION':
                $ok = $this->db->valeur(
                    'SELECT 1 FROM reservation WHERE id = ? AND (beneficiaire_id = ? OR intervenant_id = ?)',
                    [$cible, $auteur, $auteur]);
                $this->exiger((bool) $ok, 'Réservation introuvable.');
                break;
        }
    }

    public function tous(string $etat = ''): array
    {
        $sql = "SELECT s.*, u.prenom || ' ' || u.nom AS auteur,
                    CASE s.cible_type
                      WHEN 'UTILISATEUR' THEN (SELECT prenom || ' ' || nom FROM utilisateur WHERE id = s.cible_id)
                      WHEN 'OFFRE' THEN (SELECT titre FROM offre WHERE id = s.cible_id)
                      WHEN 'MESSAGE' THEN (SELECT substr(contenu, 1, 80) FROM message WHERE id = s.cible_id)
                      WHEN 'RESERVATION' THEN 'Séance #' || s.cible_id
                      ELSE NULL END AS cible
                FROM signalement s JOIN utilisateur u ON u.id = s.auteur_id";
        $p = [];
        if (in_array($etat, ['NOUVEAU', 'TRAITE', 'REJETE'], true)) {
            $sql .= ' WHERE s.etat = ?';
            $p[] = $etat;
        }
        return $this->db->tous($sql . ' ORDER BY CASE s.etat WHEN \'NOUVEAU\' THEN 0 ELSE 1 END, s.cree_le DESC', $p);
    }

    public function traiter(int $admin, int $id, ?string $decision, ?string $motif): void
    {
        $this->exiger(in_array($decision, ['TRAITE', 'REJETE'], true), 'Décision invalide.');
        $motif = $this->texte($motif, 'Motif', 5, 500);
        $this->db->transaction(function () use ($admin, $id, $decision, $motif): void {
            $s = $this->db->un('SELECT * FROM signalement WHERE id = ?', [$id]);
            $this->exiger($s !== null, 'Signalement introuvable.');
            $this->exiger($s['etat'] === 'NOUVEAU', 'Ce signalement a déjà été traité.');
            $this->db->executer('UPDATE signalement SET etat = ?, admin_id = ?, decision = ?, traite_le = ? WHERE id = ?',
                [$decision, $admin, $motif, $this->maintenant(), $id]);
            $this->notifier((int) $s['auteur_id'], 'Votre signalement a été examiné : ' . $motif,
                '/notifications', 'SIGNALEMENT');
        });
    }
}
