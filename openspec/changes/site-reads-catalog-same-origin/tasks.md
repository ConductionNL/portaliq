# Tasks

- [ ] Add `GET /portal/api/site/subjects` and `GET /portal/api/site/publication-counts` in `appinfo/routes.php` and a controller and service behind them
- [ ] Point `SUBJECTS_ENDPOINT` and `SEARCH_ENDPOINT` in `src/site/lib/subjects.js` at the new routes
- [ ] PHPUnit tests for the service (featured filter, counts, absent, failed) and node tests for the changed endpoints
