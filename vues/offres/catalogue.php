<div class="entete">
  <div>
    <h1>Catalogue des séances</h1>
    <p>Offres publiées par les étudiants. Filtrez par compétence, catégorie, niveau, date, durée ou mode.</p>
  </div>
  <div class="actions">
    <a class="bouton second" href="<?= e(url('/apprentissage')) ?>"><?= icone('demandes', 17) ?> Demandes d’apprentissage</a>
    <a class="bouton second" href="<?= e(url('/suggestions')) ?>"><?= icone('etincelle', 17) ?> Séances pour moi</a>
  </div>
</div>

<form class="panneau" method="get" role="search" aria-labelledby="titre-filtres">
  <h2 id="titre-filtres" class="sr-only">Filtrer le catalogue</h2>
  <div class="ligne">
    <div class="champ champ-large">
      <label for="q">Compétence ou mot-clé</label>
      <input id="q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Python, anglais, prise de parole…">
    </div>
    <div class="champ">
      <label for="categorie">Catégorie</label>
      <select id="categorie" name="categorie">
        <option value="">Toutes</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $f['categorie'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="champ">
      <label for="niveau">Niveau</label>
      <select id="niveau" name="niveau">
        <option value="">Tous</option>
        <?php foreach (Libelles::NIVEAUX as $k => $l): ?><option value="<?= $k ?>" <?= $f['niveau'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="champ">
      <label for="mode">Mode</label>
      <select id="mode" name="mode">
        <option value="">Tous</option>
        <?php foreach (Libelles::MODES as $k => $l): ?><option value="<?= $k ?>" <?= $f['mode'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="champ">
      <label for="date">Date</label>
      <input id="date" type="date" name="date" value="<?= e($f['date']) ?>">
    </div>
    <div class="champ">
      <label for="duree">Durée</label>
      <select id="duree" name="duree">
        <option value="">Toutes</option>
        <option value="1" <?= (string) $f['duree'] === '1' ? 'selected' : '' ?>>1 heure</option>
        <option value="2" <?= (string) $f['duree'] === '2' ? 'selected' : '' ?>>2 heures</option>
      </select>
    </div>
    <div class="champ">
      <label for="tri">Trier par</label>
      <select id="tri" name="tri">
        <?php foreach (['pertinence' => 'Pertinence', 'disponible' => 'Prochaine disponibilité', 'note' => 'Meilleure note', 'recent' => 'Plus récentes'] as $k => $lib): ?>
          <option value="<?= e($k) ?>" <?= ($f['tri'] ?? 'pertinence') === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="actions">
    <button class="bouton" type="submit"><?= icone('recherche', 17) ?> Rechercher</button>
    <?php if ($rechercheActive): ?><a class="bouton second" href="<?= e(url('/catalogue')) ?>">Effacer les filtres</a><?php endif; ?>
    <span class="discret" role="status" aria-live="polite"><?= count($resultats) ?> offre(s)</span>
  </div>
</form>

<div class="marge-haut">
  <?php if ($resultats): ?>
    <div class="grille g-auto"><?php foreach ($resultats as $o) echo carte_offre($o, null, false,
        isset($favoris[(int) $o['id']]), '/catalogue'); ?></div>
  <?php elseif ($rechercheActive): ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('recherche', 32) ?></span>
      <h3>Aucune offre ne correspond à ces critères</h3>
      <p>Élargissez la recherche (autre date, autre niveau) ou proposez vous-même une séance sur ce sujet.</p>
      <div class="actions" style="justify-content:center">
        <a class="bouton second" href="<?= e(url('/catalogue')) ?>">Voir toutes les offres</a>
        <?php if (isset($utilisateur['role']) && $utilisateur['role'] === 'ETUDIANT'): ?>
          <a class="bouton" href="<?= e(url('/offres/nouvelle')) ?>">Proposer une séance</a>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif (!empty($brouillons)): ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('offre', 32) ?></span>
      <h3>Votre offre attend d’être publiée</h3>
      <p>« <?= e($brouillons[0]['titre']) ?> » est en brouillon. Ajoutez un créneau futur puis publiez-la
        pour qu’elle apparaisse dans le catalogue.</p>
      <div class="actions" style="justify-content:center">
        <a class="bouton" href="<?= e(url('/offres/' . (int) $brouillons[0]['id'])) ?>">Compléter et publier</a>
        <a class="bouton second" href="<?= e(url('/mes-offres')) ?>">Mes publications</a>
      </div>
    </div>
  <?php else: ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('offre', 32) ?></span>
      <h3>Aucune offre pour le moment</h3>
      <p>Le catalogue est encore vide. Publiez la première séance pour lancer les échanges.</p>
      <div class="actions" style="justify-content:center">
        <?php if (isset($utilisateur['role']) && $utilisateur['role'] === 'ETUDIANT'): ?>
          <a class="bouton" href="<?= e(url('/offres/nouvelle')) ?>">Proposer une séance</a>
        <?php elseif (!isset($utilisateur['id'])): ?>
          <a class="bouton" href="<?= e(url('/inscription')) ?>">Créer un compte</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
