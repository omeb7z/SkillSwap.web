<?php
/** Navigation du héros public, partagée avec le reste de l’interface publique. */
$lienEspace = $utilisateur
    ? url($utilisateur['role'] === 'ADMIN' ? '/admin' : '/tableau-de-bord')
    : null;
?>
<nav class="bienvenue-nav" aria-label="Navigation publique">
  <a class="actif" href="#accueil-bienvenue" aria-current="page">Accueil</a>
  <a href="<?= e(url('/catalogue')) ?>">Catalogue</a>
  <a class="bienvenue-nav-methode" href="#titre-methode">Comment ça marche</a>
  <button type="button" class="bienvenue-nav-assistant" data-assistant-ouvrir
          aria-expanded="false" aria-controls="assistant-panneau">
    <?= icone('etincelle', 15) ?> Assistant
  </button>
  <?php if ($lienEspace): ?>
    <a href="<?= e($lienEspace) ?>">Mon espace</a>
  <?php else: ?>
    <a class="bienvenue-nav-connexion" href="<?= e(url('/connexion')) ?>">Se connecter</a>
  <?php endif; ?>
</nav>
