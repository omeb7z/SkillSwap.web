<div class="entete">
  <div>
    <h1>Demandes d’apprentissage</h1>
    <p>Ce que les autres étudiants cherchent à apprendre. Si vous savez transmettre cette compétence, proposez-leur une séance adaptée.</p>
  </div>
  <a class="bouton" href="<?= e(url('/apprentissage/nouvelle')) ?>"><?= icone('plus', 17) ?> Demander à apprendre</a>
</div>

<form class="panneau" method="get" role="search" aria-labelledby="titre-filtres-demandes">
  <h2 id="titre-filtres-demandes" class="sr-only">Filtrer les demandes d’apprentissage</h2>
  <div class="ligne">
    <div class="champ champ-large">
      <label for="q">Compétence ou mot-clé</label>
      <input id="q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Anglais, statistiques, couture…">
    </div>
    <div class="champ">
      <label for="categorie">Catégorie</label>
      <select id="categorie" name="categorie">
        <option value="">Toutes</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $f['categorie'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="actions">
    <button class="bouton" type="submit"><?= icone('recherche', 17) ?> Rechercher</button>
    <?php if ($rechercheActive): ?><a class="bouton second" href="<?= e(url('/apprentissage')) ?>">Effacer les filtres</a><?php endif; ?>
    <span class="discret" role="status" aria-live="polite"><?= count($demandes) ?> demande(s)</span>
  </div>
</form>

<div class="marge-haut">
  <?php if ($demandes): ?>
    <div class="grille g-auto">
      <?php foreach ($demandes as $d): ?>
        <article class="offre offre-recherche" style="--cat: <?= e($d['couleur'] ?: 'var(--primaire)') ?>">
          <div class="carte-tete"><div class="categorie"><?= e($d['categorie'] ?: 'Sans catégorie') ?> · <?= e($d['competence'] ?: '') ?></div></div>
          <span class="badge-doux badge-recherche"><?= icone('etincelle', 13) ?> Demande d’apprentissage</span>
          <h3><a href="<?= e(url('/offres/' . (int) $d['id'])) ?>"><?= e($d['titre']) ?></a></h3>
          <?php if ($d['description']): ?><p class="discret"><?= e(mb_strimwidth($d['description'], 0, 150, '…')) ?></p><?php endif; ?>
          <div class="etiquettes">
            <?php if ($d['niveau']): ?><span class="etiquette"><?= e(Libelles::NIVEAUX[$d['niveau']] ?? '') ?></span><?php endif; ?>
            <?php if ($d['duree']): ?><span class="etiquette"><?= (int) $d['duree'] ?> h</span><?php endif; ?>
            <?php if ($d['mode']): ?><span class="etiquette"><?= e(Libelles::MODES[$d['mode']] ?? '') ?></span><?php endif; ?>
          </div>
          <div class="discret">par <?= e($d['intervenant']) ?> <?= badge_verifie($d['intervenant_verifie'] ?? 0, true) ?>
            · <?= (int) ($d['propositions'] ?? 0) ?> proposition(s)</div>
          <div class="bas">
            <span class="discret">Publiée le <?= e(date_courte($d['cree_le'])) ?></span>
            <?php if ((int) $d['intervenant_id'] !== (int) $utilisateur['id']): ?>
              <a class="bouton petit" href="<?= e(url('/offres/' . (int) $d['id'] . '/proposer')) ?>">Proposer une séance</a>
            <?php else: ?><span class="etat neutre">Ma demande</span><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="vide">
      <span aria-hidden="true"><?= icone('etincelle', 32) ?></span>
      <h3><?= $rechercheActive ? 'Aucune demande ne correspond à ces critères' : 'Aucune demande d’apprentissage publiée' ?></h3>
      <p><?= $rechercheActive
        ? 'Élargissez la recherche ou publiez votre propre demande pour trouver un étudiant qui peut vous aider.'
        : 'Soyez le premier à dire ce que vous voulez apprendre : les étudiants qui maîtrisent cette compétence pourront vous proposer une séance.' ?></p>
      <div class="actions" style="justify-content:center">
        <?php if ($rechercheActive): ?><a class="bouton second" href="<?= e(url('/apprentissage')) ?>">Voir toutes les demandes</a><?php endif; ?>
        <a class="bouton" href="<?= e(url('/apprentissage/nouvelle')) ?>">Publier une demande</a>
      </div>
    </div>
  <?php endif; ?>
</div>
