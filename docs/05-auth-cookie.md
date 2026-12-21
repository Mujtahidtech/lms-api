# Web sign-in with an httpOnly cookie

Every role (supervisor, center, teacher, assistant, student, guardian) can use the API from a browser without the frontend ever holding the token.

## How it works

- Sign-up (`auth/center/register`, `auth/teacher/register`, `auth/mujtahid-admin/register`) and `auth/login` **never return the token in the body**. The body has `"auth": "cookie"`, and the token comes only in a cookie:
  `mujtahid_token`, `HttpOnly`, `Path=/`, `SameSite=Lax` (configurable), `Secure` in production, 30 days.
- The browser sends the cookie on every next request. The API reads it as the Bearer token, so device limits, view-only pending accounts, suspend and delete all work the same way.
- Login and sign-up ignore any old cookie, so signing in again always works.
- `POST auth/logout` revokes the token and clears the cookie. A request whose cookie token was revoked (suspended or deleted account, logout elsewhere) returns 401 and clears the cookie.
- **Native mobile apps** that cannot keep cookies send the header `X-Auth-Mode: token`. They then get `data.token` in the body and send `Authorization: Bearer <token>`. A Bearer header always wins over the cookie.

## CSRF protection

A request signed in by cookie that changes data (POST, PUT, PATCH, DELETE) and carries an `Origin` (or `Referer`) header must come from `FRONTEND_URLS` or `APP_URL`; otherwise it returns 403 `CSRF_ORIGIN_MISMATCH`. Browsers always send `Origin` on such requests, so a page on another site is refused. Clients that send neither header (Postman, curl, mobile apps) are not browsers and pass. `SameSite=Lax` is a second layer. CORS allows credentials only for the listed origins.

## Postman

Postman keeps the cookie in its cookie jar, so after a login the next requests are signed in without any token. The collection also copies each role's token from the cookie (`pm.cookies.get('mujtahid_token')`) into `supervisorToken`, `teacherToken` and so on, and sends it as Bearer, so one run can switch between roles.

## Frontend

```js
// fetch
fetch(`${API}/api/v1/auth/login`, {
  method: 'POST',
  credentials: 'include',
  headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'Accept-Language': 'ar' },
  body: JSON.stringify({ email, password }),
});

// axios
axios.defaults.withCredentials = true;
```

Do not store any token in localStorage. To know whether the user is signed in, call `GET /api/v1/auth/me` (200 or 401).

## Settings (.env)

| Key | Default | Notes |
| --- | --- | --- |
| `FRONTEND_URLS` | `http://localhost:3000,http://localhost:5173` (+127.0.0.1) | Exact origins, comma separated. Never `*`. |
| `AUTH_COOKIE_NAME` | `mujtahid_token` | |
| `AUTH_COOKIE_MINUTES` | `43200` (30 days) | |
| `AUTH_COOKIE_DOMAIN` | empty | Set `.example.com` to share between `app.` and `api.` subdomains. |
| `AUTH_COOKIE_SECURE` | `true` in production | Must be `true` on HTTPS. |
| `AUTH_COOKIE_SAME_SITE` | `lax` | Use `lax` when frontend and API are on the same site (`app.example.com` + `api.example.com`). Use `none` (forces Secure) only when they are on different sites. |
