# HeadFord Ops

The home of the HeadFord Sourcing AI teams: their **brain** (Jiten's rules, playbooks, learnings),
their **work** (factories, US brands, guides waiting for Jiten's decision) and their **daily log**.
It is its own app with its own database, separate from the website (headfordsourcing.com).

- Claude is only a tool: scheduled Claude tasks read and write here through `/api/teams/*`
  (secret `OPS_TEAM_TOKEN`). Nothing is stored inside Claude.
- Connected to the website over HTTPS with the website's `TEAM_REPORT_TOKEN` (`WEBSITE_TOKEN` here):
  Ops reads the website's daily numbers and can hand over a guide as a blog **draft**. Nothing else.
- Private: login + forced password change + 2-step login, never indexed by search engines.
- Every push runs **Ops checks**; green versions go to the test copy by themselves (**Deploy**);
  live only when Jiten presses Run workflow > live.

Settings (`.env`, never in git): APP_KEY, APP_URL, DB_*, OPS_TEAM_TOKEN, WEBSITE_URL, WEBSITE_TOKEN,
STAGING_PASSWORD (test copy only), OPS_ADMIN_EMAIL.
