<?php
/**
 * includes/chatbot.php
 * Floating website assistant for public pages.
 *
 * Markup only — the behaviour lives in assets/js/chatbot.js and the answers
 * come from the read-only api/chatbot.php endpoint. Included from
 * includes/footer.php so every public page gets the widget, but the admin
 * panel (which uses admin_footer.php) does not.
 */
if (!function_exists('url')) {
    return;
}
?>
<div class="chatbot" id="khs-chatbot" data-endpoint="<?= e(url('/api/chatbot.php')) ?>">
  <button type="button" class="chatbot-launcher" id="chatbot-launcher"
          aria-expanded="false" aria-controls="chatbot-panel" aria-label="Open the school website assistant">
    <span class="chatbot-launcher-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
      </svg>
    </span>
    <span class="chatbot-launcher-text">Ask us</span>
  </button>

  <section class="chatbot-panel" id="chatbot-panel" role="dialog" aria-modal="false"
           aria-labelledby="chatbot-title" hidden>
    <header class="chatbot-head">
      <div class="chatbot-head-text">
        <h2 id="chatbot-title">School Assistant</h2>
        <p>For parents, students &amp; visitors</p>
      </div>
      <button type="button" class="chatbot-close" id="chatbot-close" aria-label="Close the assistant">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
          <path d="M6 6l12 12M18 6L6 18"/>
        </svg>
      </button>
    </header>

    <div class="chatbot-log" id="chatbot-log" role="log" aria-live="polite" aria-relevant="additions">
      <div class="chatbot-msg chatbot-msg-bot">
        <p>Hello! I can help you find pages for admissions, school fees, KCSE results, documents, events, contact details and more. What would you like to know?</p>
      </div>
    </div>

    <div class="chatbot-suggestions" id="chatbot-suggestions" aria-label="Suggested questions">
      <button type="button" class="chatbot-chip" data-message="Admissions">Admissions</button>
      <button type="button" class="chatbot-chip" data-message="School fees">School fees</button>
      <button type="button" class="chatbot-chip" data-message="KCSE results">KCSE results</button>
      <button type="button" class="chatbot-chip" data-message="Contact the school">Contact the school</button>
    </div>

    <form class="chatbot-form" id="chatbot-form" autocomplete="off">
      <label class="chatbot-sr-only" for="chatbot-input">Your message</label>
      <input id="chatbot-input" name="message" type="text" maxlength="500"
             placeholder="Ask about admissions, fees, results&hellip;" required>
      <button type="submit" class="chatbot-send" aria-label="Send message">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/>
        </svg>
      </button>
    </form>

    <p class="chatbot-foot">Answers come from this website. For personal or confidential matters, please contact the school office.</p>
  </section>
</div>
<script src="<?= e(url('/assets/js/chatbot.js')) ?>" defer></script>
