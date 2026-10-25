# Optional AI guidance

The website works without an external AI account. By default `AI_PROVIDER=off`, no key is set, and the database setting `ai_enabled` is `0`. The assistant uses built-in guidance for navigation, documents, stored programme information and explanation of matching statuses.

## Enable Groq or Gemini

1. Create your own API key in the provider's official console. Do not paste it into frontend JavaScript, screenshots, Git or chat.
2. Choose a currently available text model in that account. Model availability, free-tier quotas and terms can change; no fixed model ID is assumed by the project.
3. Edit the server-only `.env` file:

   ```dotenv
   AI_PROVIDER=groq
   AI_MODEL=your-available-model-id
   AI_API_KEY=your-private-key
   ```

   For Gemini use `AI_PROVIDER=gemini` and its model ID without a `models/` prefix.
4. Open **Admin → Settings**, check **Enable configured online AI**, and save. Only configured/not-configured status is displayed for the key.
5. Open the guidance assistant and ask a programme or document question. A successful remote reply is labelled **AI guidance**. If the service fails, it explains that built-in guidance is being used.

Implementation references: [Groq text chat](https://console.groq.com/docs/text-chat) and [Gemini generateContent](https://ai.google.dev/api/generate-content). The backend uses PHP cURL and HTTPS: Groq's `/openai/v1/chat/completions` or Gemini's `/v1beta/models/{model}:generateContent`. No SDK or paid service is required for the local application.

## ScholarMatch Advisor

The responsive advisor includes starter questions, programme cards, official sources, contextual follow-up prompts, copy reply, expand/restore, stop and a confirmed new-chat control. Choose Auto language, English or Roman Urdu. Auto follows the user's wording and keeps the previous language for short follow-ups such as “Documents?”. Official programme names and stored factual text remain unchanged; built-in Roman Urdu replies explain when recorded details are quoted in English.

Built-in guidance resolves provider names and programme acronyms, uses recorded requirements, and explicitly says when dates or conditions are unknown. The panel supports Enter to send, Shift+Enter for a new line, Escape to close and keyboard focus handling on mobile/expanded views.

## Controls and privacy

- The browser sends the current question, selected language, CSRF token and up to three recent question/reply pairs to `public/api.php?action=assistant`.
- Conversation text stays in page memory and clears on reload or New chat. It is not saved in browser storage, the database or the PHP session. The visible log is bounded to 20 turns.
- Question length: 2–1,000 characters; ten requests per IP per ten minutes. History is limited to six alternating user/assistant messages, with 1,000 characters per question and 1,800 per previous reply. Client-supplied system roles are rejected.
- Common CNIC, Pakistan phone and email patterns are rejected in both the question and history before a third-party call. This is not perfect personal-data detection; do not send private identifiers or documents.
- The server provides public database records as grounding context. Matcher profiles, inquiry records, login credentials and internal settings are not included.
- The model is instructed to use recorded information, disclose unknowns, avoid award guarantees and direct students to the official provider.
- There are no model tools or database mutation abilities. Assistant output is inserted as text, never executable HTML.
- Fixed HTTPS endpoints, no HTTP redirects, TLS validation, a five-second connection timeout and twenty-second overall timeout.
- Database AI logs record provider/outcome/time, not prompt or answer text. Maintenance removes records older than 30 days.
- Missing/disabled keys, missing cURL, provider errors, invalid responses and timeouts all retain built-in guidance.

## Verification and limits

Built-in guidance and input protections are covered by integration tests. A live third-party response has not been tested with your private key; configure it and run the smoke check above. Do not disable certificate verification to work around a TLS error—configure PHP's CA bundle correctly.

For large catalogues, the remote context is limited to 40 active records, with locally matched programme records first. It is not a live web search. The guidance assistant is separate from the deterministic eligibility engine: the AI does not assign match percentages or make scholarship decisions.
