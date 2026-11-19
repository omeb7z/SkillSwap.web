<div class="entete">
  <div>
    <h1>Mes favoris</h1>
    <p>Les séances et les profils que vous souhaitez retrouver rapidement. Les favoris sont privés.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/catalogue')) ?>"><?= icone('recherche', 17) ?> Explorer le catalogue</a>
</div>

<section class="marge-haut" aria-labelledby="titre-favoris-offres">
  <div class="entete-section">
    <h2 id="titre-favoris-offres"><?= icone('coeur', 19) ?> Offres enregistrées</h2>
    <span class="discret"><?= count($offres) ?> offre(s)</span>
  </div>
  <?php if ($offres): ?>
    <div class="grille g-auto"><?php foreach ($offres as $o) echo carte_offre($o, null, false, true, '/favoris'); ?></div>
  <?php else: ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('coeur', 32) ?></span>
      <h3>Aucune offre en favori</h3>
      <p>Cliquez sur le cœur d’une offre pour la garder sous la main et comparer les créneaux plus tard.</p>
      <a class="bouton" href="<?= e(url('/catalogue')) ?>">Parcourir le catalogue</a>
    </div>
  <?php endif; ?>
</section>

<section class="marge-haut" aria-labelledby="titre-favoris-profils">
  <div class="entete-section">
    <h2 id="titre-favoris-profils"><?= icone('comptes', 19) ?> Profils suivis</h2>
    <span class="discret"><?= count($profils) ?> profil(s)</span>
  </div>
  <?php if ($profils): ?>
    <div class="grille g-auto"><?php foreach ($profils as $p) echo carte_profil($p, null, true, '/favoris'); ?></div>
  <?php else: ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('comptes', 32) ?></span>
      <h3>Aucun profil suivi</h3>
      <p>Suivez les étudiants dont les compétences vous intéressent pour les retrouver ici.</p>
      <a class="bouton second" href="<?= e(url('/matching')) ?>">Voir les correspondances</a>
    </div>
  <?php endif; ?>
</section>
