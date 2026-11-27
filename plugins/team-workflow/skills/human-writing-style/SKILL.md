---
name: human-writing-style
description: Write like a person, without the common tells of AI-generated text (em dashes, inflated vocabulary, chatbot phrases, forced patterns). Apply to every text meant to be read - commits, pull requests, issues, docs, messages, reports, and skills themselves. Use before writing or reviewing any such text, in English or French.
---

# Human writing style

Based on Wikipedia's [Signs of AI writing](https://en.wikipedia.org/wiki/Wikipedia:Signs_of_AI_writing),
an advice page of WikiProject AI Cleanup (not a policy). One sign alone proves nothing; it is the
pile-up that gives a text away. The goal is clear writing, not hiding anything.

## Checklist

**Punctuation and typography**
- No em dash, and no en dash used as a pause. Use a comma, colon, parentheses or a full stop.
- Straight quotes and apostrophes in code, commits and technical Markdown.
- No emoji in headings or lists. Bold at most once per paragraph.
- Sentence case headings ("Deploy the API", not "Deploy The API").
- A sentence instead of a "Label: text" list when a sentence is enough.
- No Markdown where it will not render (chat apps, one-line commit subjects).

**Overused words**
- English: delve, tapestry, testament, crucial, pivotal, robust, vibrant, showcase, underscore,
  highlight (verb), foster, leverage, seamless, landscape, intricate, meticulous, multifaceted,
  align with, "Additionally" to open a sentence.
- French: crucial, essentiel, incontournable, véritable, robuste, fluide, au cœur de,
  témoigne de, souligne, met en lumière, favoriser, tirer parti de, "De plus" at every turn.

**Patterns**
- Negative parallelisms: "it's not X, it's Y", "not only... but also", "rather than".
- Forced rule of three (three adjectives, three examples by reflex).
- "serves as", "stands as", "represents" instead of "is".
- Trailing "-ing" clauses that comment on importance ("highlighting...", "contributing to...").
- Vague attributions ("experts say"), "Despite these challenges..." endings, "In summary",
  "In conclusion", promotional tone.

**Chatbot phrases**
- "I hope this helps", "Certainly!", "Great question", "Feel free to...", "Here is a...",
  "It's important to note that", knowledge cutoff mentions.

**Do instead**
- Use "is", "has", "does"; plain words; sentences of varied length.
- Precise facts (number, file, PR, date) over formulas.
- Say the thing; don't announce that you are about to say it.

## Before and after

| Before | After |
|---|---|
| This PR introduces a robust solution that significantly improves reliability, while fostering maintainability. | This PR retries the payment once when the provider answers 503. |
| It's not just a fix, it's a complete overhaul of routing. | Quotes now go through the same router as payments. |
| `feat: ✨ Add Seamless Wallet Experience` | `feat(billing): add prepaid credit wallet` |
| Certainly! Here is a summary of the changes. Feel free to ask if you have questions. | Three changes: ... |
| The script serves as the single entry point, underscoring our commitment to consistency. | `scripts/deploy.sh` is the only deploy script, in production and staging. |
