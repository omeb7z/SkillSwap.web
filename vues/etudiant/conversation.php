<div class="entete">
  <div>
    <p class="fil"><a class="retour" href="<?= e(url('/messages')) ?>"><?= icone('fleche', 15) ?> Messages</a></p>
    <h1>Conversation avec <?= e($autre['prenom'] . ' ' . $autre['nom']) ?> <?= badge_verifie($autre['verifie'] ?? 0) ?></h1>
    <p class="discret"><?= e($autre['filiere'] ?: 'Filière non renseignée') ?> · messages privés</p>
  </div>
  <div class="actions">
    <a class="bouton petit second" href="<?= e(url('/profil/' . (int) $autre['id'])) ?>">Voir le profil</a>
    <?php if (!empty($bloqueParMoi)): ?>
      <form class="enligne" method="post" action="<?= e(url('/utilisateurs/' . (int) $autre['id'] . '/bloquer')) ?>">
        <?= csrf_champ() ?>
        <button class="bouton petit second" type="submit"><?= icone('verrou', 15) ?> Débloquer</button>
      </form>
    <?php elseif (!empty($bloqueParAutre)): ?>
      <span class="badge-doux"><?= icone('verrou', 14) ?> Cet étudiant vous a bloqué</span>
    <?php else: ?>
      <form class="enligne" method="post" action="<?= e(url('/utilisateurs/' . (int) $autre['id'] . '/bloquer')) ?>">
        <?= csrf_champ() ?>
        <button class="bouton petit second" type="submit"><?= icone('verrou', 15) ?> Bloquer</button>
      </form>
    <?php endif; ?>
    <details class="tiroir tiroir-signalement">
      <summary class="bouton petit ghost"><?= icone('signalement', 15) ?> Signaler</summary>
      <form method="post" action="<?= e(url('/signalements')) ?>" class="form-signalement">
        <?= csrf_champ() ?>
        <input type="hidden" name="cible_type" value="UTILISATEUR">
        <input type="hidden" name="cible_id" value="<?= (int) $autre['id'] ?>">
        <input type="hidden" name="retour" value="<?= e('/messages/' . (int) $conversation['id']) ?>">
        <div class="champ">
          <label for="motif-conversation">Motif</label>
          <select id="motif-conversation" name="motif" required>
            <?php foreach (ServiceSignalements::MOTIFS as $k => $lib): ?><option value="<?= e($k) ?>"><?= e($lib) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="champ">
          <label for="description-conversation">Description</label>
          <textarea id="description-conversation" name="description" minlength="5" maxlength="1000" required></textarea>
        </div>
        <button class="bouton petit danger" type="submit">Envoyer le signalement</button>
      </form>
    </details>
  </div>
</div>

<?php if ($bloque): ?>
  <div class="message info"><span class="message-icone"><?= icone('verrou', 20) ?></span>
    <?= !empty($bloqueParMoi)
      ? 'Vous avez bloqué cet étudiant. Débloquez-le pour reprendre la conversation.'
      : 'Cet étudiant a bloqué la messagerie. Vous ne pouvez pas lui écrire pour le moment.' ?></div>
<?php endif; ?>

<section class="panneau conversation" aria-label="Messages de la conversation">
  <div class="conversation-fil">
    <?php $jour = ''; foreach ($messages as $m): ?>
      <?php if ($jour !== substr($m['cree_le'], 0, 10)): $jour = substr($m['cree_le'], 0, 10); ?>
        <div class="conversation-jour"><span><?= e(date_longue($jour)) ?></span></div>
      <?php endif; ?>
      <?php $moi = (int) $m['auteur_id'] === (int) $utilisateur['id']; ?>
      <article class="bulle <?= $moi ? 'moi' : 'autre' ?>">
        <div class="bulle-meta"><b><?= e($moi ? 'Vous' : $m['auteur']) ?></b>
          <time datetime="<?= e($m['cree_le']) ?>"><?= e(heure($m['cree_le'])) ?></time></div>
        <?php if ($m['contenu'] !== ''): ?><p><?= nl2br(e($m['contenu'])) ?></p><?php endif; ?>
        <?php if ($m['piece_id']): ?>
          <a class="piece-jointe" href="<?= e(url('/fichiers/' . (int) $m['piece_id'])) ?>" target="_blank" rel="noopener">
            <?= icone('telecharger', 16) ?>
            <span><?= e($m['piece_nom'] ?: 'Pièce jointe') ?><small><?= e($m['piece_mime']) ?> · <?= number_format((int) $m['piece_taille'] / 1024, 0, ',', ' ') ?> Ko</small></span>
          </a>
        <?php endif; ?>
        <?php if (!$moi): ?>
          <details class="tiroir tiroir-message">
            <summary>Signaler ce message</summary>
            <form method="post" action="<?= e(url('/signalements')) ?>" class="form-signalement">
              <?= csrf_champ() ?>
              <input type="hidden" name="cible_type" value="MESSAGE">
              <input type="hidden" name="cible_id" value="<?= (int) $m['id'] ?>">
              <input type="hidden" name="retour" value="<?= e('/messages/' . (int) $conversation['id']) ?>">
              <div class="champ">
                <label for="motif-message-<?= (int) $m['id'] ?>">Motif</label>
                <select id="motif-message-<?= (int) $m['id'] ?>" name="motif" required>
                  <?php foreach (ServiceSignalements::MOTIFS as $k => $lib): ?><option value="<?= e($k) ?>"><?= e($lib) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="champ">
                <label for="description-message-<?= (int) $m['id'] ?>">Description</label>
                <textarea id="description-message-<?= (int) $m['id'] ?>" name="description" minlength="5" maxlength="1000" required></textarea>
              </div>
              <button class="bouton petit danger" type="submit">Signaler</button>
            </form>
          </details>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (!$messages): ?>
      <div class="vide compact"><span aria-hidden="true"><?= icone('message', 28) ?></span>
        <p>Cette conversation est vide. Écrivez le premier message pour préparer votre échange.</p></div>
    <?php endif; ?>
  </div>

  <?php if (!$bloque): ?>
    <form class="conversation-form" method="post" action="<?= e(url('/messages/' . (int) $conversation['id'] . '/envoyer')) ?>" enctype="multipart/form-data">
      <?= csrf_champ() ?>
      <div class="champ">
        <label for="contenu-message" class="sr-only">Votre message</label>
        <textarea id="contenu-message" name="contenu" maxlength="2000" rows="3" placeholder="Écrivez votre message…"></textarea>
      </div>
      <div class="conversation-form-pied">
        <label class="bouton petit second fichier-bouton">
          <?= icone('telecharger', 15) ?> Joindre un fichier
          <input type="file" name="piece" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,text/plain">
        </label>
        <button class="bouton" type="submit"><?= icone('message', 16) ?> Envoyer</button>
      </div>
      <p class="aide" style="margin:6px 0 0">Image, PDF ou texte, 5 Mo maximum. Les pièces jointes ne sont visibles que par les deux participants.</p>
    </form>
  <?php endif; ?>
</section>
