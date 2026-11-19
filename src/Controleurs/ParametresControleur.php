<?php
declare(strict_types=1);

/** Paramètres du compte étudiant : avatar, préférences, vérification, blocages. */
final class ParametresControleur extends Controleur
{
    public function index(): never
    {
        $u = Securite::exigerEtudiant();
        $uid = (int) $u['id'];
        $compte = $this->svcComptes()->utilisateur($uid) ?? $u;
        $derniere = $this->db->un(
            'SELECT * FROM verification_demande WHERE etudiant_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
        vue('etudiant/parametres', [
            'titre' => 'Paramètres',
            'compte' => $compte,
            'verification' => $this->svcComptes()->verificationEnAttente($uid),
            'derniereVerification' => $derniere,
            'badges' => $this->svcComptes()->badgesDe($uid),
            'stats' => $this->svcComptes()->statistiquesEtudiant($uid),
            'bloques' => $this->db->tous(
                "SELECT u.id, u.prenom, u.nom, u.filiere, u.avatar, b.cree_le
                 FROM blocage b JOIN utilisateur u ON u.id = b.bloque_id
                 WHERE b.bloqueur_id = ? ORDER BY b.cree_le DESC", [$uid]),
            'creditsBienvenue' => (int) App::config()['welcome_credits'],
        ]);
    }

    public function preferences(): never
    {
        $u = Securite::exigerEtudiant();
        $this->tenter(fn() => $this->svcComptes()->modifierPreferences((int) $u['id'],
            $this->post('email_notifications') === '1'), 'Préférences enregistrées.');
        rediriger('/parametres#notifications');
    }

    public function avatar(): never
    {
        $u = Securite::exigerEtudiant();
        $fichier = $_FILES['avatar'] ?? null;
        try {
            $meta = Televersement::enregistrer(is_array($fichier) ? $fichier : null, 'avatars', true);
        } catch (ErreurMetier $e) {
            flash('erreur', $e->getMessage());
            rediriger('/parametres#avatar');
        }
        $ancien = (string) ($u['avatar'] ?? '');
        try {
            $this->svcComptes()->definirAvatar((int) $u['id'], $meta['chemin']);
        } catch (Throwable $e) {
            Televersement::supprimer($meta['chemin']);
            throw $e;
        }
        if ($ancien !== '') {
            Televersement::supprimer($ancien);
        }
        flash('succes', 'Photo de profil mise à jour.');
        rediriger('/parametres#avatar');
    }

    public function supprimerAvatar(): never
    {
        $u = Securite::exigerEtudiant();
        $ancien = (string) ($u['avatar'] ?? '');
        $this->svcComptes()->definirAvatar((int) $u['id'], null);
        Televersement::supprimer($ancien);
        flash('succes', 'Photo de profil supprimée.');
        rediriger('/parametres#avatar');
    }

    public function verification(): never
    {
        $u = Securite::exigerEtudiant();
        $type = $this->post('type_preuve') ?? '';
        $message = $this->post('message');
        $fichier = $_FILES['preuve'] ?? null;
        try {
            $meta = Televersement::enregistrer(is_array($fichier) ? $fichier : null, 'preuves');
        } catch (ErreurMetier $e) {
            flash('erreur', $e->getMessage());
            rediriger('/parametres#verification');
        }
        [$ok] = $this->tenter(fn() => $this->svcComptes()->demanderVerification((int) $u['id'], $type, $message,
            $meta['chemin'], $meta['nom_original'], $meta['type_mime']),
            'Demande de vérification envoyée. Un administrateur va l’examiner.');
        if (!$ok) {
            Televersement::supprimer($meta['chemin']);
        }
        rediriger('/parametres#verification');
    }

    public function debloquer(string $id): never
    {
        $u = Securite::exigerEtudiant();
        $this->tenter(fn() => $this->svcMessagerie()->debloquer((int) $u['id'], (int) $id),
            'Étudiant débloqué.');
        rediriger('/parametres#confidentialite');
    }
}
