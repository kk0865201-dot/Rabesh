# API

- [`rabesh.postman_collection.json`](rabesh.postman_collection.json): every endpoint, for Postman. Set the `baseUrl` variable and paste a login token as the bearer token.
- The same reference as web pages: run `php artisan scribe:generate` in `backend`, then open <http://localhost:8000/docs>.

Conventions (language header, error codes, amounts in dirhams) are in the [main README](../../README.md#api-reference).

After changing an endpoint, regenerate and copy the collection:

```powershell
cd backend
php artisan scribe:generate
Copy-Item storage\app\private\scribe\collection.json ..\docs\api\rabesh.postman_collection.json
```
