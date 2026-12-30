---
title: Speed of the objects API
---

# Speed of the objects API

Portaliq stores its records in OpenRegister. Listing, searching, reading and creating them goes through OpenRegister's objects API. The speed budget (hydra ADR-124) asks for 100 ms of server time per API request, warm.

## Measured on 26 December 2026

The reference stack: Nextcloud 35 behind nginx, php-fpm 8.4 with 8 static workers and opcache, MariaDB, APCu and Redis (`bin/refstack.sh` on the pool's state branch). Portaliq from `feature/performance` with its register imported. The schema `glossaryTerm` with 30 objects and more. Every figure is the median of 5 rounds, warm, as wall time on the same machine.

| Operation | 1 user | 10 users at once |
|---|---|---|
| list, 20 objects | 39 ms | 74 ms |
| search | 40 ms | 86 ms |
| read one object | 39 ms | 85 ms |
| create one object | 63 ms | 129 ms |

The core capabilities endpoint, an empty Nextcloud request, takes 54 ms in the same run. Switching portaliq off changes that endpoint by 1 to 7 ms, so portaliq's boot adds almost nothing to a request.

Every operation is within the budget at one user. At ten users the wall time includes waiting for a free worker: ten requests share eight php-fpm workers. A create stays around 63 ms of server time, so it is within the budget too. The time goes to OpenRegister's shared object path, not to portaliq code.

## How to measure again

1. Sign in with an app token, not the login password. Basic auth with the password checks a deliberately slow password hash on every request, which adds about 190 ms (`occ user:auth-tokens:add admin` gives a token).
2. Switch off Nextcloud's rate limiter for the run (`occ config:system:set ratelimit.protection.enabled --type=boolean --value=false`). With it on, ten users get `429` answers, and those fast refusals make the medians look better than they are.
3. Do not measure on the sandbox's `php -S` server. It runs with Xdebug and pcov loaded and one worker, which puts the floor at 360 ms (ConductionNL/.github#1265).
4. Send each operation at 1 and at 10 users, 5 rounds, and take the median of the round medians. Count only answers that succeeded.
