<?php
$retour = '/profil/' . (int) $p['id'];
$stats = array_pad($stats ?? [], 4, 0);
?>
<p><a class="retour" href="<?= e(url('/matching')) ?>"><?= icone('fleche', 15) ?> Mise en relation</a></p>

<section class="panneau profil-entete" aria-labelledby="titre-profil-public">
  <?= avatar_utilisateur($p, 'avatar grand') ?>
  <div class="profil-entete-texte">
    <h1 id="titre-profil-public"><?= e($p['prenom'] . ' ' . $p['nom']) ?> <?= badge_verifie($p['verifie'] ?? 0) ?></h1>
    <p class="discret"><?= e($p['filiere'] ?: 'Filière non renseignée') ?><?php if (!empty($p['niveau_etude'])): ?>
      · <?= e($p['niveau_etude']) ?><?php endif; ?> · membre depuis le <?= e(date_longue($p['cree_le'])) ?></p>
    <div class="profil-note"><?= etoiles($note[0]) ?> <span class="discret"><?= $note[1] ? 'sur ' . (int) $note[1] . ' avis' : 'aucun avis pour l’instant' ?></span></div>
    <?php if (!empty($p['derniere_activite'])): ?><small class="discret">Dernière activité · <?= e(date_courte($p['derniere_activite'])) ?></small><?php endif; ?>
  </div>
  <?php if (!$estMoi && (int) $p['actif'] === 1): ?>
    <div class="profil-actions">
      <?= bouton_favori_profil((int) $p['id'], $favori, $retour) ?>
      <?php if (!$bloque): ?>
        <a class="bouton petit" href="<?= e(url('/messages/nouveau?destinataire=' . (int) $p['id'])) ?>"><?= icone('message', 16) ?> Écrire</a>
      <?php endif; ?>
      <?php if (!empty($bloqueParMoi)): ?>
        <form class="enligne" method="post" action="<?= e(url('/utilisateurs/' . (int) $p['id'] . '/bloquer')) ?>">
          <?= csrf_champ() ?>
          <button class="bouton petit second" type="submit"><?= icone('verrou', 15) ?> Débloquer</button>
        </form>
      <?php elseif (!empty($bloqueParAutre)): ?>
        <span class="badge-doux"><?= icone('verrou', 14) ?> Vous a bloqué</span>
      <?php else: ?>
        <form class="enligne" method="post" action="<?= e(url('/utilisateurs/' . (int) $p['id'] . '/bloquer')) ?>">
          <?= csrf_champ() ?>
          <button class="bouton petit second" type="submit"><?= icone('verrou', 15) ?> Bloquer</button>
        </form>
      <?php endif; ?>
      <details class="tiroir tiroir-signalement">
        <summary class="bouton petit ghost"><?= icone('signalement', 15) ?> Signaler</summary>
        <form method="post" action="<?= e(url('/signalements')) ?>" class="form-signalement">
          <?= csrf_champ() ?>
          <input type="hidden" name="cible_type" value="UTILISATEUR">
          <input type="hidden" name="cible_id" value="<?= (int) $p['id'] ?>">
          <input type="hidden" name="retour" value="<?= e($retour) ?>">
          <div class="champ">
            <label for="motif-profil">Motif</label>
            <select id="motif-profil" name="motif" required>
              <?php foreach (ServiceSignalements::MOTIFS as $k => $lib): ?><option value="<?= e($k) ?>"><?= e($lib) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="champ">
            <label for="description-profil">Que s’est-il passé ?</label>
            <textarea id="description-profil" name="description" minlength="5" maxlength="1000" required></textarea>
          </div>
          <button class="bouton petit danger" type="submit">Envoyer le signalement</button>
        </form>
      </details>
    </div>
  <?php elseif ($estMoi): ?>
    <a class="bouton petit second" href="<?= e(url('/parametres')) ?>"><?= icone('reglages', 16) ?> Modifier mon profil</a>
  <?php endif; ?>
</section>

<?php if (!(int) $p['actif']): ?>
  <div class="message erreur"><span class="message-icone"><?= icone('alerte', 20) ?></span>Ce compte est désactivé : les échanges sont suspendus.</div>
<?php elseif ($bloque): ?>
  <div class="message info"><span class="message-icone"><?= icone('verrou', 20) ?></span><?= !empty($bloqueParMoi)
    ? 'Vous avez bloqué cet étudiant. Vous pouvez le débloquer à tout moment.'
    : 'Cet étudiant a bloqué la messagerie. Vous ne pouvez pas lui écrire pour le moment.' ?></div>
<?php endif; ?>

<div class="kpis profil-kpis">
  <div class="kpi"><span>Séances réalisées</span><b><?= (int) $stats[2] ?></b></div>
  <div class="kpi"><span>Heures transmises</span><b class="valeur-accent"><?= (int) $stats[3] ?> h</b></div>
  <div class="kpi"><span>Avis reçus</span><b><?= (int) $stats[1] ?></b></div>
  <div class="kpi"><span>Offres publiées</span><b><?= count($offres) ?></b></div>
</div>

<?php if (!empty($p['bio'])): ?>
  <section class="panneau profil-bio"><h2>Présentation</h2><p style="margin:0"><?= nl2br(e($p['bio'])) ?></p></section>
<?php endif; ?>

<?php if (!empty($badges)): ?>
  <section class="panneau" aria-labelledby="titre-badges-public">
    <h2 id="titre-badges-public"><?= icone('badge', 18) ?> Badges obtenus</h2>
    <div class="badges-liste">
      <?php foreach ($badges as $b): ?>
        <div class="badge-item" title="<?= e($b['description']) ?>">
          <span aria-hidden="true"><?= icone('badge', 18) ?></span>
          <div><b><?= e($b['nom']) ?></b><small><?= e($b['description']) ?></small></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<div class="grille g2" style="margin-top:18px">
  <?php foreach ([['Peut transmettre', $proposees, 'offre'], ['Souhaite apprendre', $recherchees, 'etincelle']] as [$t, $liste, $nomIcone]): ?>
    <section class="panneau">
      <h2><?= icone($nomIcone, 18) ?> <?= $t ?></h2>
      <div class="etiquettes">
        <?php foreach ($liste as $c): ?><span class="etiquette"><?= e($c['nom']) ?></span><?php endforeach; ?>
        <?php if (!$liste): ?><span class="discret">Non renseigné</span><?php endif; ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>

<?php if (!empty($demandes)): ?>
  <section class="marge-haut" aria-labelledby="titre-demandes-public">
    <h2 id="titre-demandes-public">Demandes d’apprentissage en cours</h2>
    <div class="grille g-auto">
      <?php foreach ($demandes as $d): ?>
        <article class="offre offre-recherche" style="--cat: <?= e($d['couleur'] ?: 'var(--primaire)') ?>">
          <div class="carte-tete"><div class="categorie"><?= e($d['categorie'] ?: 'Sans catégorie') ?> · <?= e($d['competence'] ?: '') ?></div></div>
          <span class="badge-doux badge-recherche"><?= icone('etincelle', 13) ?> Cherche à apprendre</span>
          <h3><a href="<?= e(url('/offres/' . (int) $d['id'])) ?>"><?= e($d['titre']) ?></a></h3>
          <div class="etiquettes">
            <?php if ($d['niveau']): ?><span class="etiquette"><?= e(Libelles::NIVEAUX[$d['niveau']] ?? '') ?></span><?php endif; ?>
            <?php if ($d['mode']): ?><span class="etiquette"><?= e(Libelles::MODES[$d['mode']] ?? '') ?></span><?php endif; ?>
          </div>
          <?php if (!$estMoi): ?>
            <div class="actions"><a class="bouton petit" href="<?= e(url('/offres/' . (int) $d['id'] . '/proposer')) ?>">Proposer une séance</a></div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($offres): ?>
  <h2 style="margin-top:26px">Ses offres de séances</h2>
  <div class="grille g-auto"><?php foreach ($offres as $o) echo carte_offre($o, null, false,
      isset($favorisOffres[(int) $o['id']]), $retour); ?></div>
<?php elseif (!$estMoi && (int) $p['actif'] === 1): ?>
  <section class="vide marge-haut">
    <span aria-hidden="true"><?= icone('offre', 32) ?></span>
    <h3>Aucune offre publiée pour le moment</h3>
    <p>Vous pouvez lui écrire pour proposer un échange ou découvrir d’autres profils compatibles.</p>
    <div class="actions" style="justify-content:center">
      <a class="bouton" href="<?= e(url('/messages/nouveau?destinataire=' . (int) $p['id'])) ?>">Envoyer un message</a>
      <a class="bouton second" href="<?= e(url('/matching')) ?>">Voir les correspondances</a>
    </div>
  </section>
<?php endif; ?>

<h2 style="margin-top:26px">Évaluations reçues</h2>
<section class="panneau fil" aria-label="Évaluations reçues">
  <?php foreach ($evaluations as $ev): ?>
    <div class="element <?= $ev['role'] === 'intervenant' ? 'int' : 'ben' ?>">
      <div><?= etoiles($ev['note']) ?> <span class="discret">— <?= e($ev['auteur']) ?>, en tant que <?= e($ev['role']) ?> pour « <?= e($ev['titre']) ?> », le <?= e(date_longue($ev['cree_le'])) ?></span></div>
      <?php if ($ev['commentaire']): ?><p style="margin:6px 0 0"><?= e($ev['commentaire']) ?></p><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$evaluations): ?><p class="discret" style="margin:0">Aucune évaluation pour l’instant. Les avis apparaissent après une séance confirmée.</p><?php endif; ?>
</section>
