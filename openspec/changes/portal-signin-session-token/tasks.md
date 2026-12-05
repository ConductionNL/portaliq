# Tasks
- [x] requestTokenFromPage reads the token from the platform sign-in page
- [x] PasswordSignIn takes its token from that page first, /csrftoken as fallback; sends timezone_offset
- [x] tests/password-sign-in.spec.mjs
- [x] templates/site.php sets a same-origin referrer policy, so the post carries Origin (invalidOrigin otherwise)
- [ ] Proven on a runner: Fenna signs in on the Mijn KVK sign-in page and lands in Mijn KVK
