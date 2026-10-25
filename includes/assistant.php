<button class="sm-advisor-launch" type="button" data-assistant-open aria-label="Open scholarship guidance" aria-controls="assistant-panel" aria-expanded="false">
    <span class="sm-launch-symbol"><i class="bi bi-stars" aria-hidden="true"></i></span>
    <span><strong>Find your next step</strong><small>Ask ScholarMatch</small></span>
    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
</button>
<section class="sm-advisor" id="assistant-panel" role="dialog" aria-modal="false" aria-labelledby="assistant-title" hidden>
    <header class="sm-advisor-header">
        <span class="sm-advisor-avatar"><i class="bi bi-mortarboard" aria-hidden="true"></i></span>
        <div class="sm-advisor-identity"><h2 id="assistant-title">ScholarMatch <span>Advisor</span></h2><p>Clear answers. A little direction.</p></div>
        <div class="sm-advisor-tools">
            <button type="button" id="assistant-expand" aria-label="Expand guidance" title="Expand guidance" aria-pressed="false"><i class="bi bi-arrows-angle-expand" aria-hidden="true"></i></button>
            <button type="button" data-assistant-close aria-label="Close guidance" title="Close guidance"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>
    </header>
    <div class="sm-advisor-toolbar">
        <span class="sm-guidance-mode" id="assistant-mode"><span aria-hidden="true"></span>Catalogue guidance</span>
        <div><label class="visually-hidden" for="assistant-language">Reply language</label><select id="assistant-language" aria-label="Reply language"><option value="auto">Auto language</option><option value="en">English</option><option value="ur-Latn">Roman Urdu</option></select><button type="button" id="assistant-new" aria-label="Start new chat" title="Start new chat" disabled><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button></div>
    </div>
    <div class="sm-reset-confirm" id="assistant-reset-confirm" role="group" aria-label="Clear conversation" hidden><span>Clear this conversation?</span><button type="button" id="assistant-reset-cancel">Keep chat</button><button type="button" id="assistant-reset-yes">Clear</button></div>
    <div class="sm-advisor-scroll" id="assistant-scroll">
        <section class="sm-advisor-welcome" id="assistant-welcome">
            <span class="sm-welcome-icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
            <p class="sm-welcome-eyebrow">YOUR AMBITION, WITH A LITTLE GUIDANCE</p>
            <h3>Big plans?<br><span>Let’s find a way forward.</span></h3>
            <p id="assistant-welcome-copy">Find funding to explore, make sense of requirements, and prepare your next step.</p>
            <div class="sm-starter-grid" id="assistant-starters">
                <button type="button" data-chat-prompt="Find need-based scholarships"><i class="bi bi-compass" aria-hidden="true"></i><span><strong>Explore my options</strong><small>Find a place to begin</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></button>
                <button type="button" data-chat-prompt="What documents should I prepare?"><i class="bi bi-file-earmark-check" aria-hidden="true"></i><span><strong>Get documents ready</strong><small>Build your checklist</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></button>
                <button type="button" data-chat-prompt="Which scholarships are open?"><i class="bi bi-calendar2-week" aria-hidden="true"></i><span><strong>Check deadlines</strong><small>Plan with recorded dates</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></button>
                <button type="button" data-chat-prompt="How does scholarship eligibility work?"><i class="bi bi-person-check" aria-hidden="true"></i><span><strong>Understand eligibility</strong><small>See what matters</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></button>
            </div>
            <div class="sm-welcome-note"><i class="bi bi-translate" aria-hidden="true"></i><span>English or Roman Urdu.<br>Ask in the language that feels natural.</span></div>
        </section>
        <div id="assistant-messages" class="sm-chat-log" role="log" aria-live="polite" aria-relevant="additions" aria-label="Scholarship conversation"></div>
    </div>
    <button class="sm-jump" id="assistant-jump" type="button" hidden>Latest reply <i class="bi bi-arrow-down" aria-hidden="true"></i></button>
    <div class="sm-followups" id="assistant-followups" aria-label="Suggested follow-up questions"></div>
    <div class="sm-advisor-compose">
        <form id="assistant-form">
            <label class="visually-hidden" for="assistant-question">Your question</label>
            <textarea id="assistant-question" name="question" rows="1" placeholder="Ask about a scholarship…" minlength="2" maxlength="1000" aria-describedby="assistant-input-help" required></textarea>
            <button class="sm-send" id="assistant-send" type="submit" aria-label="Send question" disabled><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
            <button class="sm-send sm-stop" id="assistant-stop" type="button" aria-label="Stop response" title="Stop response" hidden><i class="bi bi-stop-fill" aria-hidden="true"></i></button>
        </form>
        <div class="sm-compose-help" id="assistant-input-help"><span id="assistant-keyboard-hint">Enter to send · Shift + Enter for a new line</span><span id="assistant-count">0 / 1000</span></div>
        <p class="sm-advisor-disclosure"><i class="bi bi-shield-check" aria-hidden="true"></i>Don’t share private details. Verify dates with the provider.</p>
        <p class="sm-conversation-privacy">Chat clears on reload. <a href="<?= e(page_url('privacy')) ?>">How your chat is used</a></p>
    </div>
    <span class="visually-hidden" id="assistant-status" role="status"></span>
</section>
