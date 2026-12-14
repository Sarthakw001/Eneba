# Frontend (React + TypeScript + Vite)

See the main [README](../README.md) for the full picture.

```bash
npm install
npm run dev      # http://localhost:5173, API calls go to http://127.0.0.1:8000
npm run build    # type check + production build into dist/
npm run lint
```

- `src/api/` – fetch client (adds the token, turns API errors into `ApiError`), endpoint functions, response types
- `src/state/` – auth (token in localStorage), cart (offer ids + quantities in localStorage), toasts
- `src/pages/home/` – the homepage renders whatever blocks the API returns
- `src/styles/global.css` – Eneba design tokens and all styles

Set `VITE_API_URL` (see `.env.example`) only when the API runs on another domain.
