<div class="entete">
  <div>
    <h1>Mes avis</h1>
    <p>Les évaluations reçues après une séance réalisée et confirmée. Elles construisent votre réputation sur le campus.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/demandes')) ?>"><?= icone('demandes', 17) ?> Mes séances</a>
</div>

<section class="panneau resume-avis" aria-label="Résumé de mes évaluations">
  <div class="resume-note">
    <b><?= $note[0] !== null ? e(number_format((float) $note[0], 1, ',', ' ')) : '—' ?></b>
    <div><?= etoiles($note[0]) ?><small class="discret"><?= (int) $note[1] ?> avis reçu(s)</small></div>
  </div>
  <div class="mini-stats">
    <div><b><?= (int) ($stats[2] ?? 0) ?></b><span>séances réalisées</span></div>
    <div><b><?= (int) ($stats[3] ?? 0) ?> h</b><span>heures transmises</span></div>
    <div><b><?= count($envoyees) ?></b><span>avis donnés</span></div>
  </div>
</section>

<div class="grille g2 marge-haut">
  <section aria-labelledby="titre-avis-recus">
    <h2 id="titre-avis-recus">Avis reçus</h2>
    <?php if ($recues): ?>
      <div class="pile-avis">
        <?php foreach ($recues as $a): ?>
          <article class="panneau avis">
            <div class="avis-tete">
              <div><?= etoiles($a['note']) ?> <b><?= e($a['auteur']) ?></b></div>
              <small class="discret"><?= e(date_longue($a['cree_le'])) ?></small>
            </div>
            <p class="discret" style="margin:2px 0 8px">Pour « <?= e($a['titre']) ?> », en tant que <?= e($a['role']) ?>.</p>
            <?php if ($a['commentaire']): ?><p style="margin:0"><?= nl2br(e($a['commentaire'])) ?></p><?php else: ?><p class="discret" style="margin:0">Aucun commentaire.</p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="vide">
        <span aria-hidden="true"><?= icone('etoile', 32) ?></span>
        <h3>Aucun avis reçu</h3>
        <p>Réalisez une séance puis confirmez-la avec votre partenaire : vous pourrez ensuite vous évaluer mutuellement.</p>
        <a class="bouton" href="<?= e(url('/catalogue')) ?>">Trouver une séance</a>
      </div>
    <?php endif; ?>
  </section>

  <section aria-labelledby="titre-avis-envoyes">
    <h2 id="titre-avis-envoyes">Avis donnés</h2>
    <?php if ($envoyees): ?>
      <div class="pile-avis">
        <?php foreach ($envoyees as $a): ?>
          <article class="panneau avis">
            <div class="avis-tete">
              <div><?= etoiles($a['note']) ?> <b><?= e($a['cible']) ?></b></div>
              <small class="discret"><?= e(date_longue($a['cree_le'])) ?></small>
            </div>
            <p class="discret" style="margin:2px 0 8px">Pour « <?= e($a['titre']) ?> ».</p>
            <?php if ($a['commentaire']): ?><p style="margin:0"><?= nl2br(e($a['commentaire'])) ?></p><?php else: ?><p class="discret" style="margin:0">Aucun commentaire.</p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="vide">
        <span aria-hidden="true"><?= icone('message', 32) ?></span>
        <h3>Vous n’avez pas encore laissé d’avis</h3>
        <p>Après une séance réalisée, chaque participant peut évaluer l’autre depuis le détail de la séance.</p>
        <a class="bouton second" href="<?= e(url('/demandes')) ?>">Voir mes séances</a>
      </div>
    <?php endif; ?>
  </section>
</div>
