<?php
$labels = [
    'CARTE_ETUDIANT' => 'Carte étudiante',
    'CERTIFICAT_SCOLARITE' => 'Certificat de scolarité',
    'AUTRE' => 'Autre justificatif',
];
$etats = ['EN_ATTENTE' => 'En attente', 'VERIFIEE' => 'Vérifiées', 'REJETEE' => 'Rejetées', 'TOUTES' => 'Toutes'];
?>
<div class="entete">
  <div>
    <h1>Vérifications étudiantes</h1>
    <p>Contrôlez les justificatifs avant d’accorder le statut vérifié et le bonus de bienvenue. Chaque décision notifie l’étudiant.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/admin')) ?>">Tableau de bord</a>
</div>

<nav class="filtres" aria-label="Filtrer les demandes">
  <?php foreach ($etats as $k => $lib): ?>
    <a class="bouton <?= $etat === $k ? '' : 'second' ?>" href="?etat=<?= e($k) ?>"<?= $etat === $k ? ' aria-current="page"' : '' ?>><?= e($lib) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($demandes): ?>
  <div class="pile-large">
    <?php foreach ($demandes as $d): ?>
      <article class="panneau verification-carte">
        <div class="verification-entete">
          <div>
            <h2><?= e($d['etudiant']) ?> <?= badge_verifie($d['verifie'] ?? 0) ?></h2>
            <p class="discret"><?= e($d['email']) ?> · <?= e($d['filiere'] ?: 'Filière non renseignée') ?><?php if ($d['niveau_etude']): ?> · <?= e($d['niveau_etude']) ?><?php endif; ?></p>
          </div>
          <span class="etat <?= $d['etat'] === 'VERIFIEE' ? 'ok' : ($d['etat'] === 'REJETEE' ? 'refus' : 'attente') ?>">
            <?= e($etats[$d['etat']] ?? $d['etat']) ?>
          </span>
        </div>
        <div class="grille g2 verification-details">
          <div>
            <p><b>Justificatif :</b> <?= e($labels[$d['type_preuve']] ?? $d['type_preuve']) ?><br>
              <b>Déposé le :</b> <?= e(date_longue($d['cree_le'])) ?></p>
            <?php if ($d['message']): ?><p><b>Message :</b><br><?= nl2br(e($d['message'])) ?></p><?php endif; ?>
            <?php if ($d['etat'] !== 'EN_ATTENTE'): ?>
              <p class="discret">Traitée le <?= e(date_longue((string) $d['traite_le'])) ?><?= $d['admin'] ? ' par ' . e($d['admin']) : '' ?>.</p>
              <?php if ($d['motif']): ?><p><b>Motif :</b> <?= e($d['motif']) ?></p><?php endif; ?>
            <?php endif; ?>
            <a class="bouton petit second" href="<?= e(url('/fichiers/preuve/' . (int) $d['id'])) ?>" target="_blank" rel="noopener">
              <?= icone('telecharger', 15) ?> Ouvrir le justificatif
            </a>
          </div>
          <div>
            <?php if ($d['etat'] === 'EN_ATTENTE'): ?>
              <form method="post" action="<?= e(url('/admin/verifications/' . (int) $d['id'] . '/decider')) ?>" class="pile-serre">
                <?= csrf_champ() ?>
                <div class="champ">
                  <label for="motif-<?= (int) $d['id'] ?>">Motif (obligatoire en cas de rejet)</label>
                  <input id="motif-<?= (int) $d['id'] ?>" type="text" name="motif" maxlength="400" placeholder="Ex. : document illisible">
                </div>
                <div class="actions">
                  <button class="bouton petit" type="submit" name="decision" value="VERIFIEE"
                          data-confirmer="Valider ce justificatif et accorder le bonus de bienvenue ?">Valider</button>
                  <button class="bouton petit danger" type="submit" name="decision" value="REJETEE"
                          data-confirmer="Rejeter cette demande ? L’étudiant sera notifié.">Rejeter</button>
                </div>
              </form>
            <?php else: ?>
              <p class="discret" style="margin:0">Cette demande a déjà été traitée. Les décisions sont définitives et notifiées.</p>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="vide">
    <span aria-hidden="true"><?= icone('badge', 32) ?></span>
    <h3>Aucune demande dans cette liste</h3>
    <p><?= $etat === 'EN_ATTENTE' ? 'Toutes les demandes ont été traitées.' : 'Aucune demande ne correspond à ce filtre.' ?></p>
    <a class="bouton second" href="<?= e(url('/admin/verifications?etat=TOUTES')) ?>">Voir toutes les demandes</a>
  </div>
<?php endif;
