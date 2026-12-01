# Deployment

- Gulp Zone is an Android app, never deployed to a web server: build it with `php artisan native:run android`, and package a release with `php artisan native:package android` (the signing keystore stays out of git).
- Only the optional sync server in docs/ONLINE.md is a web app. It can go on any Laravel host, Laravel Cloud among them.
