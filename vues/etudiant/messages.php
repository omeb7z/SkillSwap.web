<div class="entete">
  <div>
    <h1>Messages</h1>
    <p>Échangez directement avec les étudiants pour préciser une séance, un lieu ou un besoin.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/matching')) ?>"><?= icone('comptes', 17) ?> Trouver un étudiant</a>
</div>

<?php if ($conversations): ?>
  <div class="liste-conversations">
    <?php foreach ($conversations as $c): ?>
      <?php $autre = ['id' => (int) $c['autre_id'], 'prenom' => $c['autre'], 'nom' => '', 'avatar' => $c['autre_avatar']]; ?>
      <a class="conversation-ligne<?= (int) $c['non_lus'] ? ' non-lue' : '' ?>" href="<?= e(url('/messages/' . (int) $c['id'])) ?>">
        <?= avatar_utilisateur($autre) ?>
        <div class="conversation-texte">
          <div class="conversation-tete">
            <b><?= e($c['autre']) ?> <?= badge_verifie($c['autre_verifie'] ?? 0, true) ?></b>
            <small><?= $c['dernier_le'] ? e(date_courte($c['dernier_le'])) : e(date_courte($c['cree_le'])) ?></small>
          </div>
          <p><?= $c['dernier'] !== null && $c['dernier'] !== '' ? e(mb_strimwidth($c['dernier'], 0, 120, '…')) : 'Conversation démarrée, aucun message pour l’instant.' ?></p>
        </div>
        <?php if ((int) $c['non_lus']): ?><span class="pastille"><?= (int) $c['non_lus'] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="vide">
    <span aria-hidden="true"><?= icone('message', 32) ?></span>
    <h3>Aucune conversation</h3>
    <p>Écrivez à un étudiant depuis son profil ou démarrez depuis une correspondance pour préparer une séance.</p>
    <div class="actions" style="justify-content:center">
      <a class="bouton" href="<?= e(url('/matching')) ?>">Voir les correspondances</a>
      <a class="bouton second" href="<?= e(url('/catalogue')) ?>">Explorer le catalogue</a>
    </div>
  </div>
<?php endif;
