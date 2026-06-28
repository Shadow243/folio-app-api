# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {YOUR_BEARER_TOKEN}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

Obtenez votre token via <code>POST /api/v1/auth/login</code>. Envoyez-le dans le header : <code>Authorization: Bearer {token}</code>.
