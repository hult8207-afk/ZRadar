# Data Sources

ZRadar follows the project data architecture:

External source
↓
Importer
↓
Cached JSON
↓
Frontend

## Arbetsförmedlingen JobTech

- Source: Arbetsförmedlingen JobTech JobSearch API
- API: https://jobsearch.api.jobtechdev.se/search
- Documentation: https://gitlab.com/arbetsformedlingen/job-ads/getting-started-code-examples
- Region filter: `region=23` for Jämtlands län
- Importer: `tools/import_jobs.php`
- Generated cache: `data/jobtech/generated/jobs_23.json`

JobTech is fetched server-side only. The browser reads ZRadar's generated JSON cache and does not call the official API directly.
