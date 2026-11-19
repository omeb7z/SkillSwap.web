<?php
declare(strict_types=1);

/** Notifications en base, rappels idempotents et envoi de courriels configurable. */
final class ServiceNotifications extends Service
{
    public function pour(int $uid, int $limite = 100): array
    {
        return $this->db->tous(
            'SELECT * FROM notification WHERE destinataire_id = ? ORDER BY id DESC LIMIT ' . max(1, min(200, $limite)),
            [$uid]);
    }

    public function marquerToutesLues(int $uid): void
    {
        $this->db->executer('UPDATE notification SET lue = 1, lue_le = ? WHERE destinataire_id = ? AND lue = 0',
            [$this->maintenant(), $uid]);
    }

    public function marquerLue(int $uid, int $id): ?array
    {
        $n = $this->db->un('SELECT * FROM notification WHERE id = ? AND destinataire_id = ?', [$id, $uid]);
        if ($n === null) {
            return null;
        }
        $this->db->executer('UPDATE notification SET lue = 1, lue_le = ? WHERE id = ? AND lue = 0',
            [$this->maintenant(), $id]);
        return $n;
    }

    public function nonLues(int $uid): int
    {
        return (int) ($this->db->valeur(
            'SELECT COUNT(*) FROM notification WHERE destinataire_id = ? AND lue = 0', [$uid]) ?? 0);
    }

    /**
     * Rappels 24 h avant une séance et rappels de confirmation après la fin.
     * Ils sont idempotents grâce à un index unique (destinataire, séance, type).
     */
    public function envoyerRappels(): void
    {
        $config = App::config()['reminders'];
        if (!(bool) ($config['enabled'] ?? true)) {
            return;
        }
        $dernier = (int) ($this->db->valeur("SELECT valeur FROM parametre WHERE cle = 'rappels_derniere_execution'") ?? 0);
        if (time() - $dernier < 300) {
            return;
        }
        $this->db->executer("INSERT INTO parametre(cle, valeur) VALUES ('rappels_derniere_execution', ?)
            ON CONFLICT(cle) DO UPDATE SET valeur = excluded.valeur", [(string) time()]);
        $moment = Horloge::maintenant($this->db);
        $maintenant = Horloge::texte($moment);
        $limite = $moment->modify('+' . (int) $config['hours_before'] . ' hours');
        $aVenir = $this->db->tous(
            "SELECT r.id, r.beneficiaire_id, r.intervenant_id, o.titre, c.debut, c.fin
             FROM reservation r JOIN creneau c ON c.id = r.creneau_id JOIN offre o ON o.id = c.offre_id
             WHERE r.etat = 'ACCEPTEE' AND c.debut > ? AND c.debut <= ?", [$maintenant, Horloge::texte($limite)]);
        foreach ($aVenir as $r) {
            foreach ([(int) $r['beneficiaire_id'], (int) $r['intervenant_id']] as $uid) {
                $this->notifier($uid, "Rappel : « {$r['titre']} » commence le " . date_courte($r['debut'])
                    . '. Vérifiez le lieu ou le lien de la séance.', "/reservations/{$r['id']}", 'RAPPEL_SEANCE', (int) $r['id']);
            }
        }

        $terminees = $this->db->tous(
            "SELECT r.id, r.beneficiaire_id, r.intervenant_id, o.titre
             FROM reservation r JOIN creneau c ON c.id = r.creneau_id JOIN offre o ON o.id = c.offre_id
             WHERE r.etat = 'ACCEPTEE' AND c.fin <= ? AND c.fin > ?", [
                $maintenant, Horloge::texte($moment->modify('-7 days')),
            ]);
        foreach ($terminees as $r) {
            foreach ([(int) $r['beneficiaire_id'], (int) $r['intervenant_id']] as $uid) {
                $deja = (bool) $this->db->valeur(
                    'SELECT 1 FROM confirmation WHERE reservation_id = ? AND etudiant_id = ?', [$r['id'], $uid]);
                if (!$deja) {
                    $this->notifier($uid, "La séance « {$r['titre']} » est terminée. Confirmez-la pour transférer les heures.",
                        "/reservations/{$r['id']}", 'RAPPEL_CONFIRMATION', (int) $r['id']);
                }
            }
        }
    }

    /** Envoi par lots, après la réponse, pour ne jamais bloquer une transaction métier. */
    public function envoyerEmailsEnAttente(): void
    {
        $mail = App::config()['mail'];
        if (!(bool) ($mail['enabled'] ?? false)) {
            return;
        }
        $lignes = $this->db->tous(
            "SELECT n.id, n.message, n.lien, u.email, u.prenom
             FROM notification n JOIN utilisateur u ON u.id = n.destinataire_id
             WHERE n.email_a_envoyer = 1 AND n.email_envoye_le IS NULL AND u.actif = 1 AND u.email_notifications = 1
             ORDER BY n.id LIMIT 20");
        $expediteur = (string) $mail['from'];
        $nom = (string) $mail['from_name'];
        foreach ($lignes as $n) {
            $sujet = 'SkillSwap Campus — nouvelle notification';
            $corps = "Bonjour {$n['prenom']},\n\n{$n['message']}\n\n"
                . 'Retrouvez la notification sur ' . trim((string) $n['lien']) . "\n\n— SkillSwap Campus";
            $entetes = [
                'From: ' . $nom . ' <' . $expediteur . '>',
                'Content-Type: text/plain; charset=UTF-8',
                'MIME-Version: 1.0',
            ];
            if (!empty($mail['reply_to'])) {
                $entetes[] = 'Reply-To: ' . $mail['reply_to'];
            }
            $ok = @mail((string) $n['email'], $sujet, $corps, implode("\r\n", $entetes));
            $this->db->executer('UPDATE notification SET email_envoye_le = ? WHERE id = ?',
                [$ok ? $this->maintenant() : null, $n['id']]);
            if (!$ok) {
                // On évite une boucle d'envoi en marquant l'échec ; l'admin
                // peut activer un vrai transport SMTP en production.
                $this->db->executer('UPDATE notification SET email_a_envoyer = 0 WHERE id = ?', [$n['id']]);
            }
        }
    }
}
