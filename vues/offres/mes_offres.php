<div class="entete">
  <div>
    <h1>Mes publications</h1>
    <p>Brouillon → publiée → archivée. Une offre ou une demande n’apparaît publiquement qu’une fois publiée.</p>
  </div>
  <div class="actions">
    <a class="bouton second" href="<?= e(url('/apprentissage/nouvelle')) ?>"><?= icone('etincelle', 17) ?> Demander à apprendre</a>
    <a class="bouton" href="<?= e(url('/offres/nouvelle')) ?>"><?= icone('plus', 17) ?> Proposer une séance</a>
  </div>
</div>

<?php if ($offres): ?>
  <div class="liste-cartes">
    <?php foreach ($offres as $o): ?>
      <article class="carte-ligne" style="border-left:5px solid <?= e($o['couleur'] ?: 'var(--primaire)') ?>">
        <div class="carte-principal">
          <div class="meta" style="margin-bottom:4px">
            <span class="categorie" style="--cat: <?= e($o['couleur'] ?: 'var(--primaire)') ?>"><?= e($o['categorie'] ?: 'Catégorie à choisir') ?><?= $o['competence'] ? ' · ' . e($o['competence']) : '' ?></span>
            <?php if (($o['type'] ?? 'PROPOSITION') === 'RECHERCHE'): ?><span class="badge-doux badge-recherche"><?= icone('etincelle', 12) ?> Demande</span><?php endif; ?>
            <?= etat_offre($o) ?>
          </div>
          <h3><a href="<?= e(url('/offres/' . $o['id'])) ?>"><?= e($o['titre']) ?></a></h3>
          <div class="meta">
            <?php if ($o['duree']): ?><?= jeton($o['duree']) ?><?php endif; ?>
            <?php if (($o['type'] ?? 'PROPOSITION') === 'RECHERCHE'): ?>
              <span><?= (int) $o['propositions'] ?> proposition(s) reçue(s)</span>
            <?php else: ?>
              <span><?= (int) $o['futurs'] ?> créneau(x) à venir</span>
              <?php if ($o['demandes']): ?><a class="etat attente" href="<?= e(url('/demandes')) ?>"><?= (int) $o['demandes'] ?> demande(s)</a><?php else: ?><span>Aucune demande en attente</span><?php endif; ?>
              <?php if (($o['etat'] ?? '') === 'BROUILLON' && (int) $o['futurs'] === 0): ?>
                <span class="discret">Ajoutez un créneau futur pour pouvoir publier.</span>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="actions">
          <a class="bouton petit second" href="<?= e(url('/offres/' . $o['id'])) ?>">Ouvrir</a>
          <a class="bouton petit" href="<?= e(url('/offres/' . $o['id'] . '/modifier')) ?>">Modifier</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="vide">
    <span aria-hidden="true"><?= icone('offre', 32) ?></span>
    <h3>Vous n’avez encore rien publié</h3>
    <p>Chaque heure animée vous rapporte une heure à dépenser. Vous pouvez aussi demander à apprendre une compétence.</p>
    <div class="actions" style="justify-content:center">
      <a class="bouton" href="<?= e(url('/offres/nouvelle')) ?>">Créer ma première offre</a>
      <a class="bouton second" href="<?= e(url('/apprentissage/nouvelle')) ?>">Demander à apprendre</a>
    </div>
  </div>
<?php endif;
