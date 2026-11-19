<p><a class="retour" href="<?= e(url('/profil/' . (int) $destinataire['id'])) ?>"><?= icone('fleche', 15) ?> Profil de <?= e($destinataire['prenom']) ?></a></p>

<div class="cote">
  <section class="panneau" aria-labelledby="titre-nouveau-message">
    <h1 id="titre-nouveau-message">Écrire à <?= e($destinataire['prenom'] . ' ' . $destinataire['nom']) ?></h1>
    <p class="discret">Présentez-vous brièvement et précisez ce que vous cherchez ou proposez. Restez courtois : vous pourrez ensuite convenir d’une séance.</p>
    <?php if ($bloque): ?>
      <div class="message info"><span class="message-icone"><?= icone('verrou', 20) ?></span>
        <?= !empty($bloqueParMoi)
          ? 'Vous avez bloqué cet étudiant. Débloquez-le depuis son profil pour démarrer une conversation.'
          : 'Cet étudiant a bloqué la messagerie. Vous ne pouvez pas démarrer cette conversation.' ?></div>
    <?php else: ?>
      <form method="post" action="<?= e(url('/messages/nouveau')) ?>">
        <?= csrf_champ() ?>
        <input type="hidden" name="destinataire" value="<?= (int) $destinataire['id'] ?>">
        <div class="champ">
          <label for="message">Votre premier message</label>
          <textarea id="message" name="message" rows="6" maxlength="2000" required
                    placeholder="Bonjour <?= e($destinataire['prenom']) ?>, je souhaiterais…"></textarea>
        </div>
        <div class="actions">
          <button class="bouton" type="submit"><?= icone('message', 17) ?> Démarrer la conversation</button>
          <a class="bouton second" href="<?= e(url('/profil/' . (int) $destinataire['id'])) ?>">Annuler</a>
        </div>
      </form>
    <?php endif; ?>
  </section>
  <aside class="panneau douce">
    <?= avatar_utilisateur($destinataire, 'avatar grand') ?>
    <h2 style="margin-top:12px"><?= e($destinataire['prenom'] . ' ' . $destinataire['nom']) ?> <?= badge_verifie($destinataire['verifie'] ?? 0) ?></h2>
    <p class="discret"><?= e($destinataire['filiere'] ?: 'Filière non renseignée') ?></p>
    <a class="bouton petit second" href="<?= e(url('/profil/' . (int) $destinataire['id'])) ?>">Consulter son profil</a>
  </aside>
</div>
