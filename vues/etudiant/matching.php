<div class="entete">
  <div>
    <h1>Mise en relation</h1>
    <p>Des correspondances réelles, calculées à partir des compétences de votre profil. Chaque suggestion affiche sa raison.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/profil')) ?>">Modifier mes compétences</a>
</div>

<div class="grille g2">
  <section class="panneau" aria-labelledby="titre-peuvent">
    <div class="entete-section">
      <h2 id="titre-peuvent"><?= icone('etincelle', 19) ?> Ils peuvent m’aider</h2>
      <span class="badge-doux"><?= count($peuventMaider) ?></span>
    </div>
    <p class="discret">Étudiants qui proposent une compétence que vous recherchez.</p>
    <?php if ($peuventMaider): ?>
      <div class="grille g-auto grille-une"><?php foreach ($peuventMaider as $p) echo carte_profil($p, $p['raison'], (bool) $p['favori'], '/matching'); ?></div>
    <?php else: ?>
      <div class="vide compact">
        <span aria-hidden="true"><?= icone('recherche', 28) ?></span>
        <p><?= $recherchees ? 'Aucun profil ne correspond encore à vos envies. Élargissez vos compétences recherchées ou explorez le catalogue.' : 'Dites d’abord ce que vous voulez apprendre.' ?></p>
        <a class="bouton second petit" href="<?= e(url($recherchees ? '/catalogue' : '/profil#recherchees')) ?>"><?= $recherchees ? 'Explorer le catalogue' : 'Choisir mes envies' ?></a>
      </div>
    <?php endif; ?>
  </section>

  <section class="panneau" aria-labelledby="titre-aider">
    <div class="entete-section">
      <h2 id="titre-aider"><?= icone('offre', 19) ?> Je peux aider</h2>
      <span class="badge-doux"><?= count($jePeuxAider) ?></span>
    </div>
    <p class="discret">Étudiants qui cherchent à apprendre ce que vous proposez.</p>
    <?php if ($jePeuxAider): ?>
      <div class="grille g-auto grille-une"><?php foreach ($jePeuxAider as $p) echo carte_profil($p, $p['raison'], (bool) $p['favori'], '/matching'); ?></div>
    <?php else: ?>
      <div class="vide compact">
        <span aria-hidden="true"><?= icone('offre', 28) ?></span>
        <p><?= $proposees ? 'Personne ne cherche encore vos compétences. Publiez une offre pour rendre votre disponibilité visible.' : 'Ajoutez ce que vous savez transmettre dans votre profil.' ?></p>
        <a class="bouton second petit" href="<?= e($proposees ? '/mes-offres' : '/profil#proposees') ?>"><?= $proposees ? 'Mes offres' : 'Choisir mes compétences' ?></a>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="marge-haut" aria-labelledby="titre-offres-matching">
  <div class="entete-section">
    <h2 id="titre-offres-matching">Séances qui correspondent à vos envies</h2>
    <a href="<?= e(url('/catalogue')) ?>">Tout le catalogue <?= icone('fleche', 15) ?></a>
  </div>
  <?php if ($offres): ?>
    <div class="grille g-auto"><?php foreach ($offres as $o) echo carte_offre($o, $o['raison'] ?? null,
        (bool) ($o['exacte'] ?? false), isset($o['favori']) ? (bool) $o['favori'] : null, '/matching'); ?></div>
  <?php else: ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('calendrier', 32) ?></span>
      <h3>Aucune séance disponible pour ces envies</h3>
      <p>Les offres publiées avec un créneau libre apparaîtront ici dès qu’elles correspondront à votre profil.</p>
      <a class="bouton" href="<?= e(url('/catalogue')) ?>">Explorer le catalogue</a>
    </div>
  <?php endif; ?>
</section>
