<?php
$etats = ['NOUVEAU' => 'Nouveaux', 'TRAITE' => 'Traités', 'REJETE' => 'Rejetés'];
$types = ['UTILISATEUR' => 'Profil', 'OFFRE' => 'Offre', 'MESSAGE' => 'Message', 'RESERVATION' => 'Séance'];
?>
<div class="entete">
  <div>
    <h1>Signalements</h1>
    <p>Contenus et comportements signalés par les étudiants. Chaque décision est notifiée à l’auteur du signalement.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/admin')) ?>">Tableau de bord</a>
</div>

<nav class="filtres" aria-label="Filtrer les signalements">
  <?php foreach ($etats as $k => $lib): ?>
    <a class="bouton <?= $etat === $k ? '' : 'second' ?>" href="?etat=<?= e($k) ?>"<?= $etat === $k ? ' aria-current="page"' : '' ?>><?= e($lib) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($signalements): ?>
  <div class="pile-large">
    <?php foreach ($signalements as $s): ?>
      <article class="panneau signalement-carte">
        <div class="verification-entete">
          <div>
            <h2><?= e($types[$s['cible_type']] ?? $s['cible_type']) ?> signalé par <?= e($s['auteur']) ?></h2>
            <p class="discret">Le <?= e(date_longue($s['cree_le'])) ?> · motif : <b><?= e(ServiceSignalements::MOTIFS[$s['motif']] ?? $s['motif']) ?></b></p>
          </div>
          <span class="etat <?= $s['etat'] === 'TRAITE' ? 'ok' : ($s['etat'] === 'REJETE' ? 'refus' : 'attente') ?>"><?= e($etats[$s['etat']] ?? $s['etat']) ?></span>
        </div>
        <div class="signalement-cible">
          <b>Cible :</b>
          <?php if ($s['cible_type'] === 'UTILISATEUR'): ?>
            <a href="<?= e(url('/profil/' . (int) $s['cible_id'])) ?>"><?= e($s['cible'] ?: 'Profil #' . (int) $s['cible_id']) ?></a>
          <?php elseif ($s['cible_type'] === 'OFFRE'): ?>
            <a href="<?= e(url('/offres/' . (int) $s['cible_id'])) ?>"><?= e($s['cible'] ?: 'Offre #' . (int) $s['cible_id']) ?></a>
          <?php else: ?>
            <?= e($s['cible'] ?: $s['cible_type'] . ' #' . (int) $s['cible_id']) ?>
          <?php endif; ?>
        </div>
        <p><?= nl2br(e($s['description'])) ?></p>
        <?php if ($s['etat'] === 'NOUVEAU'): ?>
          <form method="post" action="<?= e(url('/admin/signalements/' . (int) $s['id'] . '/traiter')) ?>">
            <?= csrf_champ() ?>
            <div class="champ">
              <label for="decision-<?= (int) $s['id'] ?>">Décision et message à l’auteur</label>
              <textarea id="decision-<?= (int) $s['id'] ?>" name="motif" minlength="5" maxlength="500" rows="2" required
                        placeholder="Ex. : contenu vérifié et retiré, avertissement adressé…"></textarea>
            </div>
            <div class="actions">
              <button class="bouton petit" type="submit" name="decision" value="TRAITE"
                      data-confirmer="Marquer ce signalement comme traité ?">Marquer traité</button>
              <button class="bouton petit danger" type="submit" name="decision" value="REJETE"
                      data-confirmer="Rejeter ce signalement ? L’auteur sera notifié.">Rejeter</button>
            </div>
          </form>
        <?php else: ?>
          <p class="discret">Décision : <?= e($s['decision'] ?: '—') ?><?= $s['traite_le'] ? ' · le ' . e(date_longue($s['traite_le'])) : '' ?>.</p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="vide">
    <span aria-hidden="true"><?= icone('signalement', 32) ?></span>
    <h3>Aucun signalement dans cette liste</h3>
    <p>Les signalements des étudiants apparaîtront ici dès qu’ils seront déposés.</p>
  </div>
<?php endif;
