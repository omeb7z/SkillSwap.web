<?php
/**
 * Assistant local de SkillSwap Campus.
 * Widget d'aide déterministe : aucune requête externe, aucune donnée envoyée.
 * Variables facultatives : $utilisateur.
 */
$assistantConnecte = isset($utilisateur) && is_array($utilisateur);
?>
<div class="assistant" data-assistant data-connecte="<?= $assistantConnecte ? '1' : '0' ?>">
  <button class="assistant-lanceur" type="button" data-assistant-ouvrir
          aria-expanded="false" aria-controls="assistant-panneau"
          aria-label="Ouvrir l’assistant SkillSwap">
    <span class="assistant-lanceur-avatar" aria-hidden="true">
      <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
        <path d="M12 3l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/>
        <path d="M19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/>
      </svg>
    </span>
    <span class="assistant-lanceur-texte">
      <strong>Assistant</strong>
      <small>Une question ?</small>
    </span>
    <span class="assistant-lanceur-point" aria-hidden="true"></span>
  </button>

  <section class="assistant-panneau" id="assistant-panneau"
           aria-label="Assistant SkillSwap" hidden>
    <header class="assistant-entete">
      <span class="assistant-entete-avatar" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
          <path d="M12 3l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/>
          <path d="M19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/>
        </svg>
      </span>
      <span class="assistant-entete-texte">
        <strong>Assistant SkillSwap</strong>
        <small>Aide locale · campus</small>
      </span>
      <button class="assistant-fermer" type="button" data-assistant-fermer
              aria-label="Fermer l’assistant">
        <?= icone('fermer', 18) ?>
      </button>
    </header>

    <div class="assistant-journal" data-assistant-journal aria-live="polite">
      <div class="assistant-message assistant-message--bot">
        Bonjour&nbsp;! Je suis l’assistant SkillSwap. Posez-moi une question sur les séances, les heures ou le fonctionnement du site.
      </div>
    </div>

    <div class="assistant-suggestions" aria-label="Questions fréquentes">
      <button type="button" data-assistant-question="Comment gagner des heures ?">Comment gagner des heures ?</button>
      <button type="button" data-assistant-question="Comment réserver une séance ?">Comment réserver une séance ?</button>
      <button type="button" data-assistant-question="Que puis-je enseigner ?">Que puis-je enseigner ?</button>
    </div>

    <form class="assistant-form" data-assistant-form>
      <label class="sr-only" for="assistant-question">Votre question</label>
      <input id="assistant-question" type="text" name="question" maxlength="300"
             placeholder="Écrivez votre question…" autocomplete="off"
             data-assistant-saisie>
      <button class="assistant-envoyer" type="submit" aria-label="Envoyer la question">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </button>
    </form>
    <p class="assistant-note">Réponses locales, sans service externe.</p>
  </section>
</div>
