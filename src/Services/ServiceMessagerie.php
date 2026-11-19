<?php
declare(strict_types=1);

/** Messagerie directe, pièces jointes, blocage et signalement de contenu. */
final class ServiceMessagerie extends Service
{
    private function paire(int $a, int $b): array
    {
        return $a < $b ? [$a, $b] : [$b, $a];
    }

    public function estBloque(int $a, int $b): bool
    {
        $etat = $this->blocage($a, $b);
        return $etat['par_moi'] || $etat['par_autre'];
    }

    /**
     * @return array{par_moi: bool, par_autre: bool} qui a bloqué qui
     */
    public function blocage(int $uid, int $autre): array
    {
        return [
            'par_moi' => (bool) $this->db->valeur(
                'SELECT 1 FROM blocage WHERE bloqueur_id = ? AND bloque_id = ?', [$uid, $autre]),
            'par_autre' => (bool) $this->db->valeur(
                'SELECT 1 FROM blocage WHERE bloqueur_id = ? AND bloque_id = ?', [$autre, $uid]),
        ];
    }

    /** Ajoute ou retire uniquement le blocage décidé par l'utilisateur courant. */
    public function basculerBlocage(int $uid, int $autre): bool
    {
        $this->exiger($uid !== $autre, 'Vous ne pouvez pas vous bloquer vous-même.');
        $this->exiger((bool) $this->db->valeur(
            "SELECT 1 FROM utilisateur WHERE id = ? AND role = 'ETUDIANT'", [$autre]), 'Étudiant introuvable.');
        return $this->db->transaction(function () use ($uid, $autre): bool {
            if ((bool) $this->db->valeur(
                'SELECT 1 FROM blocage WHERE bloqueur_id = ? AND bloque_id = ?', [$uid, $autre])) {
                $this->db->executer('DELETE FROM blocage WHERE bloqueur_id = ? AND bloque_id = ?', [$uid, $autre]);
                return false;
            }
            $this->db->executer('INSERT OR IGNORE INTO blocage(bloqueur_id, bloque_id, cree_le) VALUES (?,?,?)',
                [$uid, $autre, $this->maintenant()]);
            return true;
        });
    }

    /** Retire le blocage de l'utilisateur courant ; ne touche jamais au blocage inverse. */
    public function debloquer(int $uid, int $autre): void
    {
        $this->exiger($uid !== $autre, 'Vous ne pouvez pas vous débloquer vous-même.');
        $this->db->executer('DELETE FROM blocage WHERE bloqueur_id = ? AND bloque_id = ?', [$uid, $autre]);
    }

    public function contacter(int $uid, int $destinataire, ?string $contenu = null, ?int $reservation = null): int
    {
        $this->exiger($uid !== $destinataire, 'Vous ne pouvez pas vous envoyer un message.');
        $this->exiger(!$this->estBloque($uid, $destinataire),
            'La messagerie est bloquée entre vous et cet étudiant.', 'RG19');
        $this->exiger((bool) $this->db->valeur(
            "SELECT 1 FROM utilisateur WHERE id = ? AND actif = 1 AND role = 'ETUDIANT'", [$destinataire]),
            'Étudiant introuvable.');
        $contenu = $this->texte($contenu, 'Message', 1, 2000);
        $this->exiger($contenu !== null, 'Écrivez un premier message.');
        return $this->db->transaction(function () use ($uid, $destinataire, $contenu, $reservation): int {
            [$a, $b] = $this->paire($uid, $destinataire);
            $conv = $this->db->un(
                'SELECT * FROM conversation WHERE utilisateur_a = ? AND utilisateur_b = ?', [$a, $b]);
            if ($conv === null) {
                $id = $this->db->inserer(
                    'INSERT INTO conversation(utilisateur_a, utilisateur_b, reservation_id, cree_le, modifie_le)
                     VALUES (?,?,?,?,?)', [$a, $b, $reservation, $this->maintenant(), $this->maintenant()]);
            } else {
                $id = (int) $conv['id'];
            }
            if ($contenu !== null && $contenu !== '') {
                $this->enregistrerMessage($id, $uid, $contenu, null);
            }
            return $id;
        });
    }

    public function envoyer(int $uid, int $conversation, ?string $contenu, ?array $piece = null): int
    {
        $conv = $this->db->un('SELECT * FROM conversation WHERE id = ?', [$conversation]);
        $this->exiger($conv !== null, 'Conversation introuvable.');
        if (!in_array($uid, [(int) $conv['utilisateur_a'], (int) $conv['utilisateur_b']], true)) {
            throw new AccesRefuse('Cette conversation ne vous appartient pas.');
        }
        $autre = (int) $conv['utilisateur_a'] === $uid ? (int) $conv['utilisateur_b'] : (int) $conv['utilisateur_a'];
        $this->exiger(!$this->estBloque($uid, $autre), 'La messagerie est bloquée avec cet étudiant.', 'RG19');
        $contenu = $this->texte($contenu, 'Message', 0, 2000, false);
        $this->exiger($contenu !== null || $piece !== null, 'Écrivez un message ou joignez un fichier.');
        return $this->db->transaction(function () use ($uid, $conversation, $contenu, $piece, $autre): int {
            $id = $this->enregistrerMessage($conversation, $uid, $contenu ?? '', $piece);
            $this->db->executer('UPDATE conversation SET modifie_le = ? WHERE id = ?',
                [$this->maintenant(), $conversation]);
            $prenom = $this->db->valeur('SELECT prenom FROM utilisateur WHERE id = ?', [$uid]);
            $this->notifier($autre, "$prenom vous a envoyé un message.", "/messages/$conversation", 'MESSAGE');
            return $id;
        });
    }

    private function enregistrerMessage(int $conversation, int $auteur, string $contenu, ?array $piece): int
    {
        $id = $this->db->inserer(
            'INSERT INTO message(conversation_id, auteur_id, contenu, lu, cree_le) VALUES (?,?,?,0,?)',
            [$conversation, $auteur, $contenu, $this->maintenant()]);
        if ($piece !== null) {
            $this->db->executer(
                'INSERT INTO message_piece_jointe(message_id, chemin, nom_original, type_mime, taille, cree_le)
                 VALUES (?,?,?,?,?,?)',
                [$id, $piece['chemin'], $piece['nom_original'], $piece['type_mime'], $piece['taille'], $this->maintenant()]);
        }
        return $id;
    }

    public function conversations(int $uid): array
    {
        return $this->db->tous(
            "SELECT c.*,
                    CASE WHEN c.utilisateur_a = :uid THEN c.utilisateur_b ELSE c.utilisateur_a END AS autre_id,
                    u.prenom || ' ' || u.nom AS autre, u.avatar AS autre_avatar, u.verifie AS autre_verifie,
                    (SELECT m.contenu FROM message m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS dernier,
                    (SELECT m.cree_le FROM message m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS dernier_le,
                    (SELECT COUNT(*) FROM message m WHERE m.conversation_id = c.id
                       AND m.lu = 0 AND m.auteur_id <> :uid) AS non_lus
             FROM conversation c
             JOIN utilisateur u ON u.id = CASE WHEN c.utilisateur_a = :uid THEN c.utilisateur_b ELSE c.utilisateur_a END
             WHERE c.utilisateur_a = :uid OR c.utilisateur_b = :uid
             ORDER BY c.modifie_le DESC, c.id DESC", ['uid' => $uid]);
    }

    /** Ouvre une conversation, vérifie l'appartenance et marque les messages reçus comme lus. */
    public function ouvrir(int $id, int $uid): array
    {
        $conv = $this->db->un('SELECT * FROM conversation WHERE id = ?', [$id]);
        $this->exiger($conv !== null, 'Conversation introuvable.');
        if (!in_array($uid, [(int) $conv['utilisateur_a'], (int) $conv['utilisateur_b']], true)) {
            throw new AccesRefuse('Cette conversation ne vous appartient pas.');
        }
        $this->db->transaction(function () use ($id, $uid): void {
            $this->db->executer('UPDATE message SET lu = 1 WHERE conversation_id = ? AND auteur_id <> ? AND lu = 0',
                [$id, $uid]);
        });
        return $conv;
    }

    public function messages(int $id, int $uid): array
    {
        $conv = $this->db->un('SELECT * FROM conversation WHERE id = ?', [$id]);
        $this->exiger($conv !== null, 'Conversation introuvable.');
        if (!in_array($uid, [(int) $conv['utilisateur_a'], (int) $conv['utilisateur_b']], true)) {
            throw new AccesRefuse('Cette conversation ne vous appartient pas.');
        }
        return $this->db->tous(
            "SELECT m.*, u.prenom || ' ' || u.nom AS auteur, u.avatar AS auteur_avatar,
                    pj.id AS piece_id, pj.nom_original AS piece_nom, pj.type_mime AS piece_mime,
                    pj.taille AS piece_taille
             FROM message m JOIN utilisateur u ON u.id = m.auteur_id
             LEFT JOIN message_piece_jointe pj ON pj.message_id = m.id
             WHERE m.conversation_id = ? ORDER BY m.id", [$id]);
    }

    /** Vérifie qu'un utilisateur peut lire une pièce jointe. */
    public function piece(int $pieceId, int $uid): ?array
    {
        $p = $this->db->un(
            'SELECT pj.*, m.conversation_id, c.utilisateur_a, c.utilisateur_b
             FROM message_piece_jointe pj JOIN message m ON m.id = pj.message_id
             JOIN conversation c ON c.id = m.conversation_id WHERE pj.id = ?', [$pieceId]);
        if ($p === null || !in_array($uid, [(int) $p['utilisateur_a'], (int) $p['utilisateur_b']], true)) {
            return null;
        }
        return $p;
    }

    public function nonLus(int $uid): int
    {
        return (int) ($this->db->valeur(
            'SELECT COUNT(*) FROM message m JOIN conversation c ON c.id = m.conversation_id
             WHERE (c.utilisateur_a = ? OR c.utilisateur_b = ?) AND m.lu = 0 AND m.auteur_id <> ?',
            [$uid, $uid, $uid]) ?? 0);
    }

    public function autre(int $conversationId, int $uid): ?array
    {
        return $this->db->un(
            "SELECT u.id, u.prenom, u.nom, u.filiere, u.avatar, u.verifie, u.derniere_activite
             FROM conversation c JOIN utilisateur u
               ON u.id = CASE WHEN c.utilisateur_a = ? THEN c.utilisateur_b ELSE c.utilisateur_a END
             WHERE c.id = ? AND (c.utilisateur_a = ? OR c.utilisateur_b = ?)",
            [$uid, $conversationId, $uid, $uid]);
    }
}
