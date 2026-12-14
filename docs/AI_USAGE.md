# How I used AI

I built this project with **Claude (Anthropic)** as a coding agent, working in its own Linux workspace with a shell, a browser and a MariaDB server.
The full conversation is in [AI_CHAT_LOG.md](AI_CHAT_LOG.md) (and the shared link to the original chat is at the top of that file).

## My workflow

1. **One clear brief.** I gave the agent the assignment PDF and my constraints: Symfony + MariaDB backend, React frontend, build everything end to end, I review and change it afterwards.
2. **Research before code.** The agent opened eneba.com in a real browser and measured colors, fonts and sizes from the live CSS (for example the page background `#4618AC`, cards `#1F0A4D`, yellow `#FAD318`, font Metropolis), instead of guessing.
3. **Design first.** It decided the data model, the API shape and the scope before writing code, and wrote the reasons down (see "Scope decisions" in the README).
4. **Build in layers.** Backend (entities → services → controllers → seed data → tests), then frontend (API client → state → pages → styles).
5. **Verify everything.** After each part the agent ran it for real:
   - `curl` against every endpoint (typo search, filters, auth errors, out of stock, double payment, expiry).
   - 30 PHPUnit tests against a real MariaDB test database.
   - A headless browser script that clicks through the whole purchase (search with a typo → product → cart → register → checkout → declined card → good card → reveal key), plus screenshots to check the Eneba look on desktop and mobile.
   - The production setup (Apache + mod_php + `APP_ENV=prod`) was run locally with the same config files as the Docker image.
6. **Fix what testing found.** Examples of real bugs found this way and fixed:
   - Dates: PHP used UTC but the database session used local time, so reservations did not expire at the right moment. Fixed by forcing UTC in both.
   - Search: "witchr" also matched every "(Nintendo **Switch**)" product. Fixed by indexing the product name separately from the platform/region words, which now count less.
   - React: an effect returned the Promise from `window.scrollTo()` (new browsers return one), which crashed the page.
   - Cover text was hidden behind the platform strip of the product card.

## My review checklist before submitting

- [ ] Read every file and make sure I can explain it. Key parts: `OrderService` (locks and transactions), `ProductSearch` + `FuzzyMatcher` (scoring), `CatalogQuery` (facets), the homepage providers, the React pages.
- [ ] Run the tests and the full purchase flow on my own Mac.
- [ ] Deploy to Render and add the live URL to the README.
- [ ] Add the shared chat link to `AI_CHAT_LOG.md`.

## What AI was good at, and where I stay careful

- **Good at:** boilerplate (entities, config), writing tests, consistent styling, finding edge cases when asked to test like a user.
- **Careful with:** security details (token storage, rate limiting, ownership checks on orders), concurrency (row locks and their order), and not copying protected things (no Eneba logo, no real game box art – covers are generated SVGs).
