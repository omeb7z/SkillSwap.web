<?php
declare(strict_types=1);

/** Messagerie directe, pièces jointes et blocage. */
final class MessagerieControleur extends Controleur
{
    public function index(): never
    {
        $u = Securite::exigerEtudiant();
        vue('etudiant/messages', [
            'titre' => 'Messages',
            'conversations' => $this->svcMessagerie()->conversations((int) $u['id']),
        ]);
    }

    public function conversation(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $uid = (int) $u['id'];
        $conv = $this->svcMessagerie()->ouvrir((int) $id, $uid);
        $autre = $this->svcMessagerie()->autre((int) $id, $uid);
        if ($autre === null) {
            throw new ErreurHttp(404);
        }
        $blocage = $this->svcMessagerie()->blocage($uid, (int) $autre['id']);
        vue('etudiant/conversation', [
            'titre' => 'Conversation avec ' . $autre['prenom'],
            'conversation' => $conv,
            'autre' => $autre,
            'messages' => $this->svcMessagerie()->messages((int) $id, $uid),
            'bloque' => $blocage['par_moi'] || $blocage['par_autre'],
            'bloqueParMoi' => $blocage['par_moi'],
            'bloqueParAutre' => $blocage['par_autre'],
        ]);
    }

    public function envoyer(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $piece = null;
        $fichier = $_FILES['piece'] ?? null;
        if (is_array($fichier) && (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $piece = Televersement::enregistrer($fichier, 'messages');
            } catch (ErreurMetier $e) {
                flash('erreur', $e->getMessage());
                rediriger('/messages/' . (int) $id);
            }
        }
        [$ok] = $this->tenter(fn() => $this->svcMessagerie()->envoyer((int) $u['id'], (int) $id,
            $this->post('contenu'), $piece), 'Message envoyé.');
        if (!$ok && $piece !== null) {
            Televersement::supprimer($piece['chemin']);
        }
        rediriger('/messages/' . (int) $id);
    }

    public function nouveau(): never
    {
        $u = Securite::exigerEtudiant();
        $uid = (int) $u['id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $destinataire = (int) $this->post('destinataire');
            $message = trim((string) $this->post('message'));
            if ($message === '') {
                flash('erreur', 'Écrivez un premier message.');
                rediriger('/messages/nouveau?destinataire=' . $destinataire);
            }
            [$ok, $conv] = $this->tenter(fn() => $this->svcMessagerie()->contacter($uid, $destinataire, $message),
                'Conversation démarrée.');
            rediriger($ok ? '/messages/' . (int) $conv : '/messages');
        }
        $destinataire = (int) $this->get('destinataire');
        $p = $this->db->un(
            "SELECT id, prenom, nom, filiere, avatar, verifie FROM utilisateur
             WHERE id = ? AND role = 'ETUDIANT' AND actif = 1", [$destinataire]);
        if ($p === null || $destinataire === $uid) {
            throw new ErreurHttp(404);
        }
        $blocage = $this->svcMessagerie()->blocage($uid, $destinataire);
        vue('etudiant/message_nouveau', [
            'titre' => 'Nouveau message',
            'destinataire' => $p,
            'bloque' => $blocage['par_moi'] || $blocage['par_autre'],
            'bloqueParMoi' => $blocage['par_moi'],
            'bloqueParAutre' => $blocage['par_autre'],
        ]);
    }

    public function bloquer(string $id): never
    {
        $u = Securite::exigerEtudiant();
        [$ok, $bloque] = $this->tenter(fn() => $this->svcMessagerie()->basculerBlocage((int) $u['id'], (int) $id));
        if ($ok) {
            flash('succes', $bloque ? 'Étudiant bloqué : vous ne pouvez plus échanger de messages.'
                : 'Étudiant débloqué.');
        }
        $this->retour('/profil/' . (int) $id);
    }
}
