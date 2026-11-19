<?php
$verifie = (int) ($compte['verifie'] ?? 0);
$badges = $badges ?? [];
$stats = array_pad($stats ?? [], 4, 0);
$labelsPreuve = [
    'CARTE_ETUDIANT' => 'Carte étudiante',
    'CERTIFICAT_SCOLARITE' => 'Certificat de scolarité',
    'AUTRE' => 'Autre justificatif',
];
$etatsVerification = [
    'EN_ATTENTE' => 'En attente',
    'VERIFIEE' => 'Vérifiée',
    'REJETEE' => 'Rejetée',
];
?>
<div class="entete">
  <div>
    <h1>Paramètres du compte</h1>
    <p>Photo, vérification étudiante, notifications et confidentialité. Vos données restent sur le serveur du campus.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/profil/' . (int) $compte['id'])) ?>">Voir mon profil public <?= icone('fleche', 16) ?></a>
</div>

<div class="cote">
  <div class="pile-large">
    <section class="panneau" id="avatar" aria-labelledby="titre-avatar">
      <h2 id="titre-avatar"><?= icone('profil', 19) ?> Photo de profil</h2>
      <div class="avatar-editeur">
        <?= avatar_utilisateur($compte, 'avatar grand') ?>
        <div>
          <p class="discret" style="margin-top:0">Une photo réelle aide les autres étudiants à vous reconnaître. Les images sont vérifiées côté serveur (type et taille).</p>
          <form method="post" action="<?= e(url('/parametres/avatar')) ?>" enctype="multipart/form-data" class="pile-serre">
            <?= csrf_champ() ?>
            <label class="champ">
              <span>Choisir une image</span>
              <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required>
            </label>
            <div class="actions">
              <button class="bouton petit" type="submit">Mettre à jour la photo</button>
            </div>
          </form>
          <?php if (!empty($compte['avatar'])): ?>
            <form method="post" action="<?= e(url('/parametres/avatar/supprimer')) ?>">
              <?= csrf_champ() ?>
              <button class="bouton petit ghost danger" type="submit" data-confirmer="Supprimer votre photo de profil ?">Supprimer la photo</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="panneau" id="verification" aria-labelledby="titre-verification">
      <h2 id="titre-verification"><?= icone('badge', 19) ?> Vérification étudiante</h2>
      <?php if ($verifie): ?>
        <div class="message succes">
          <span class="message-icone"><?= icone('check', 20) ?></span>
          <span><b>Compte vérifié.</b> Votre statut a été validé le <?= e(date_longue((string) ($compte['verifie_le'] ?? $compte['cree_le']))) ?>.</span>
        </div>
        <?= badge_verifie(1) ?>
      <?php elseif ($verification !== null): ?>
        <div class="message info">
          <span class="message-icone"><?= icone('horloge', 20) ?></span>
          <span><b>Demande en cours d’examen.</b> Justificatif : <?= e($labelsPreuve[$verification['type_preuve']] ?? $verification['type_preuve']) ?>,
            envoyé le <?= e(date_longue($verification['cree_le'])) ?>. Vous recevrez une notification dès la décision.</span>
        </div>
        <a class="bouton petit second" href="<?= e(url('/fichiers/preuve/' . (int) $verification['id'])) ?>" target="_blank" rel="noopener">Consulter mon justificatif</a>
      <?php else: ?>
        <p>Le statut vérifié débloque le bonus de bienvenue de <b><?= (int) $creditsBienvenue ?> h</b>, le badge « Vérifié » et renforce la confiance dans les échanges.</p>
        <?php if (($derniereVerification['etat'] ?? '') === 'REJETEE'): ?>
          <div class="message erreur">
            <span class="message-icone"><?= icone('alerte', 20) ?></span>
            <span><b>Demande précédente rejetée :</b> <?= e($derniereVerification['motif'] ?: 'justificatif non conforme') ?>. Vous pouvez envoyer un nouveau justificatif.</span>
          </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/parametres/verification')) ?>" enctype="multipart/form-data">
          <?= csrf_champ() ?>
          <div class="champ">
            <label for="type_preuve">Type de justificatif</label>
            <select id="type_preuve" name="type_preuve" required>
              <?php foreach ($labelsPreuve as $k => $lib): ?><option value="<?= e($k) ?>"><?= e($lib) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="champ">
            <label for="preuve">Justificatif (image ou PDF)</label>
            <input id="preuve" type="file" name="preuve" accept="image/jpeg,image/png,image/webp,application/pdf" required>
            <div class="aide">Document lisible, 5 Mo maximum. Il n’est visible que par vous et l’administration.</div>
          </div>
          <div class="champ">
            <label for="message-verification">Message à l’administration <span class="discret">(facultatif)</span></label>
            <textarea id="message-verification" name="message" maxlength="400" rows="3"
                      placeholder="Précisez votre filière ou toute information utile…"></textarea>
          </div>
          <button class="bouton" type="submit">Envoyer ma demande de vérification</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="panneau" id="notifications" aria-labelledby="titre-notifications-param">
      <h2 id="titre-notifications-param"><?= icone('cloche', 19) ?> Notifications</h2>
      <form method="post" action="<?= e(url('/parametres/preferences')) ?>">
        <?= csrf_champ() ?>
        <input type="hidden" name="email_notifications" value="0">
        <label class="case">
          <input type="checkbox" name="email_notifications" value="1" <?= (int) ($compte['email_notifications'] ?? 1) ? 'checked' : '' ?>>
          <span>Recevoir aussi les notifications importantes par courriel</span>
        </label>
        <p class="aide">Les notifications dans l’application restent toujours actives. L’envoi de courriels dépend de la configuration du serveur.</p>
        <button class="bouton petit second" type="submit">Enregistrer la préférence</button>
      </form>
    </section>

    <section class="panneau" id="confidentialite" aria-labelledby="titre-confidentialite">
      <h2 id="titre-confidentialite"><?= icone('verrou', 19) ?> Confidentialité</h2>
      <p class="discret">Les étudiants que vous avez bloqués ne peuvent plus vous écrire ni vous contacter. Les signalements sont examinés par l’administration.</p>
      <?php if ($bloques): ?>
        <div class="liste-blocages">
          <?php foreach ($bloques as $b): ?>
            <div class="blocage-ligne">
              <?= avatar_utilisateur($b) ?>
              <div><b><?= e($b['prenom'] . ' ' . $b['nom']) ?></b><small class="discret"><?= e($b['filiere'] ?: 'Filière non renseignée') ?> · bloqué le <?= e(date_courte($b['cree_le'])) ?></small></div>
              <form method="post" action="<?= e(url('/parametres/debloquer/' . (int) $b['id'])) ?>">
                <?= csrf_champ() ?>
                <button class="bouton petit second" type="submit">Débloquer</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="discret">Vous n’avez bloqué personne.</p>
      <?php endif; ?>
    </section>

    <section class="panneau" id="badges" aria-labelledby="titre-badges-param">
      <h2 id="titre-badges-param"><?= icone('badge', 19) ?> Mes badges</h2>
      <?php if ($badges): ?>
        <div class="badges-liste">
          <?php foreach ($badges as $b): ?>
            <div class="badge-item">
              <span aria-hidden="true"><?= icone('badge', 18) ?></span>
              <div><b><?= e($b['nom']) ?></b><small><?= e($b['description']) ?></small>
                <small class="discret">Obtenu le <?= e(date_courte($b['attribue_le'])) ?></small></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="vide"><span aria-hidden="true"><?= icone('badge', 30) ?></span>
          <p>Les badges sont attribués automatiquement à partir de votre activité réelle : premières séances, heures transmises, avis reçus.</p>
          <a class="bouton petit" href="<?= e(url('/catalogue')) ?>">Trouver une première séance</a></div>
      <?php endif; ?>
    </section>
  </div>

  <aside class="pile-large">
    <section class="panneau douce" aria-labelledby="titre-compte">
      <h2 id="titre-compte">Mon compte</h2>
      <p><b><?= e($compte['prenom'] . ' ' . $compte['nom']) ?></b><br><span class="discret"><?= e($compte['email']) ?></span></p>
      <div class="etiquettes">
        <span class="etiquette"><?= e($compte['filiere'] ?: 'Filière non renseignée') ?></span>
        <?php if (!empty($compte['niveau_etude'])): ?><span class="etiquette"><?= e($compte['niveau_etude']) ?></span><?php endif; ?>
      </div>
      <?php if (!$verifie): ?><p class="discret" style="margin-bottom:0">Compte non vérifié. Le bonus de <?= (int) $creditsBienvenue ?> h sera attribué après validation.</p><?php endif; ?>
      <p style="margin-bottom:0"><a href="<?= e(url('/profil')) ?>">Modifier ma présentation et mes compétences <?= icone('fleche', 15) ?></a></p>
    </section>
    <section class="panneau" aria-labelledby="titre-stats-param">
      <h2 id="titre-stats-param">Mon activité</h2>
      <div class="mini-stats">
        <div><b><?= (int) $stats[2] ?></b><span>séances</span></div>
        <div><b><?= (int) $stats[3] ?> h</b><span>transmises</span></div>
        <div><b><?= (int) $stats[1] ?></b><span>avis</span></div>
        <div><b><?= count($badges) ?></b><span>badges</span></div>
      </div>
    </section>
    <section class="panneau">
      <h2>Sécurité</h2>
      <p class="discret">Changez votre mot de passe depuis votre profil. Votre session est renouvelée après chaque modification.</p>
      <a class="bouton petit second" href="<?= e(url('/profil')) ?>#securite">Changer mon mot de passe</a>
    </section>
  </aside>
</div>
