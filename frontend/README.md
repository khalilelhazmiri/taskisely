# Taskisely frontend

Vue 3 + TypeScript single-page app for the Taskisely API. See the [root README](../README.md) for the full picture.

```bash
npm install
npm run dev          # dev server, proxies /api to http://127.0.0.1:8000
npm run test         # unit tests (Vitest)
npm run type-check   # vue-tsc
npm run lint         # oxlint + eslint
npm run build        # type-check + production build into dist/
```

Environment variables (see `.env.example`):

- `VITE_API_PROXY_TARGET`: backend URL used by the dev server proxy.
- `VITE_API_URL`: absolute API origin for builds served from a different domain (empty = same origin).
