<?php
$totalDispo = array_sum(array_map(fn($p) => (int) $p['disponible'], $portefeuilles));
$totalBloque = array_sum(array_map(fn($p) => (int) $p['bloque'], $portefeuilles));
?>
<div class="entete">
  <div>
    <h1>Portefeuilles de temps</h1>
    <p>Contrôle des soldes dérivés du grand livre append-only. Chaque ligne compare le cache du portefeuille à la somme réelle des mouvements.</p>
  </div>
  <a class="bouton second" href="<?= e(url('/admin')) ?>">Tableau de bord</a>
</div>

<div class="kpis">
  <div class="kpi"><span>Heures disponibles</span><b class="valeur-accent"><?= $totalDispo ?> h</b><small>somme des soldes calculés</small></div>
  <div class="kpi"><span>Heures bloquées</span><b><?= $totalBloque ?> h</b><small>séances acceptées en cours</small></div>
  <div class="kpi"><span>En circulation</span><b><?= $totalDispo + $totalBloque ?> h</b><small>aucune création hors bonus</small></div>
  <div class="kpi <?= $incoherences ? 'alerte' : '' ?>"><span>Incohérences</span><b><?= count($incoherences) ?></b><small><?= $incoherences ? 'action requise' : 'portefeuilles cohérents' ?></small></div>
</div>

<?php if ($incoherences): ?>
  <div class="message erreur marge-haut">
    <span class="message-icone"><?= icone('alerte', 20) ?></span>
    <span><b>Écart détecté entre le cache et le grand livre.</b> <?= count($incoherences) ?> portefeuille(s) à vérifier avant toute nouvelle opération.</span>
  </div>
  <div class="panneau tableau-wrap">
    <table>
      <caption class="sr-only">Portefeuilles incohérents</caption>
      <thead><tr><th>Étudiant</th><th>Cache disponible</th><th>Somme disponible</th><th>Cache bloqué</th><th>Somme bloquée</th></tr></thead>
      <tbody>
      <?php foreach ($incoherences as $i): ?>
        <tr>
          <td><?= e($i['etudiant']) ?></td>
          <td><?= (int) $i['disponible'] ?> h</td>
          <td class="texte-danger"><b><?= (int) $i['somme_dispo'] ?> h</b></td>
          <td><?= (int) $i['bloque'] ?> h</td>
          <td class="texte-danger"><b><?= (int) $i['somme_bloque'] ?> h</b></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <div class="message succes marge-haut"><span class="message-icone"><?= icone('check', 20) ?></span>
    Tous les portefeuilles correspondent exactement à leur historique de mouvements.</div>
<?php endif; ?>

<div class="panneau tableau-wrap marge-haut">
  <table>
    <caption class="sr-only">Soldes de tous les étudiants</caption>
    <thead><tr><th>Étudiant</th><th>Disponible</th><th>Bloqué</th><th>Total</th><th>Mouvements</th><th>Dernier mouvement</th><th>État</th></tr></thead>
    <tbody>
    <?php foreach ($portefeuilles as $p): ?>
      <tr>
        <td><b><?= e($p['etudiant']) ?></b><br><small class="discret"><?= e($p['email']) ?></small></td>
        <td><b class="plus"><?= (int) $p['disponible'] ?> h</b></td>
        <td><?= (int) $p['bloque'] ?> h</td>
        <td><?= (int) $p['disponible'] + (int) $p['bloque'] ?> h</td>
        <td><?= (int) $p['mouvements'] ?></td>
        <td><?= $p['dernier_mouvement'] ? e(date_courte($p['dernier_mouvement'])) : '—' ?></td>
        <td><span class="etat <?= (int) $p['actif'] ? 'ok' : 'refus' ?>"><?= (int) $p['actif'] ? 'Actif' : 'Désactivé' ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$portefeuilles): ?><tr><td colspan="7" class="discret">Aucun portefeuille étudiant pour le moment.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
