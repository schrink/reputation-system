# Developer Portal API – Documentation for Frontend Integration

This API serves documentation content for the **new developer portal frontend**. The response shape matches the previous json-server mock (`db.json`), so you can switch the frontend from the mock to this backend by changing the base URL.

---

## Base URL

- **Production:** `https://<your-backend-domain>/api/developer-portal`
- **Staging / local:** `https://<your-app>.test/api/developer-portal`

All endpoints are relative to this base. No authentication is required for reading documentation.

---

## Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/` | Full payload (posts + learn + network + ecosystem + build) |
| GET | `/posts` | List of all posts and post-groups |
| GET | `/posts/{id}` | Single post by id (slug) |
| GET | `/learn` | Learn navigation tree |
| GET | `/network` | Network navigation tree |
| GET | `/ecosystem` | Ecosystem navigation tree |
| GET | `/build` | Build navigation tree (for builders/developers) |

---

## 1. Full payload – `GET /`

Returns the same root shape as `db.json`: `posts`, `learn`, `network`, `ecosystem`.

**Request**

```http
GET /api/developer-portal
```

**Response** `200 OK`

```json
{
  "posts": [ ... ],
  "learn": [ ... ],
  "network": [ ... ],
  "ecosystem": [ ... ],
  "build": [ ... ]
}
```

Use this when you want to load everything in one request (e.g. initial app load). Otherwise use the specific endpoints below.

---

## 2. List posts – `GET /posts`

Returns an array of:

- **Post** – full article: `id`, `title`, `image`, `description`, `content`, `type: "post"`, `readTime`, `createdAt`, optional `previous` / `next`.
- **Post-group** – category: `id`, `title`, `type: "post-group"`, optional `subtitle`, `color`, `image`, `children` (array of post refs).

**Request**

```http
GET /api/developer-portal/posts
```

**Response** `200 OK`

```json
[
  {
    "id": "what-is-apex-fusion",
    "title": "What is Apex Fusion?",
    "image": "https://example.com/storage/hero_images/...",
    "description": "Apex Fusion is a blockchain ecosystem...",
    "content": "<p>...</p>",
    "type": "post",
    "readTime": "5 min",
    "createdAt": "2025-11-25T00:00:00.000000Z",
    "next": {
      "id": "why-apex-fusion-uses-a-multi-chain-architecture",
      "title": "Why Apex Fusion Uses a Multi-Chain Architecture"
    }
  },
  {
    "id": "apex-fusion-basics",
    "title": "Apex Fusion Basics",
    "type": "post-group",
    "subtitle": "A transparent, tamper-resistant system...",
    "color": "#F25041",
    "image": null,
    "children": [
      {
        "id": "what-is-apex-fusion",
        "title": "What is Apex Fusion?",
        "type": "post",
        "readTime": "5 min",
        "createdAt": "2025-11-25T00:00:00.000000Z"
      }
    ]
  }
]
```

**Field notes**

- `id` – unique slug; use for `GET /posts/{id}` and routing.
- `content` – HTML (markdown is rendered on the server).
- `previous` / `next` – only on **post** items; use for "Previous / Next article".
- `children` – only on **post-group**; each child has `id`, `title`, `type`, `readTime`, `createdAt` (no `content`).

---

## 3. Single post – `GET /posts/{id}`

Returns one full post by **id** (slug). Same shape as a single post in the `/posts` array.

**Request**

```http
GET /api/developer-portal/posts/what-is-apex-fusion
```

**Response** `200 OK`

```json
{
  "id": "what-is-apex-fusion",
  "title": "What is Apex Fusion?",
  "image": "https://...",
  "description": "...",
  "content": "<p>...</p>",
  "type": "post",
  "readTime": "5 min",
  "createdAt": "2025-11-25T00:00:00.000000Z",
  "previous": null,
  "next": {
    "id": "why-apex-fusion-uses-a-multi-chain-architecture",
    "title": "Why Apex Fusion Uses a Multi-Chain Architecture"
  }
}
```

**Response** `404 Not Found`

```json
{
  "error": "Not found"
}
```

Use `id` from list or from `previous`/`next` for detail URLs, e.g. `/docs/what-is-apex-fusion`.

---

## 4. Navigation trees – `GET /learn`, `GET /network`, `GET /ecosystem`, `GET /build`

Each endpoint returns an array of **sections**. Each section has `id`, `title`, `type: "section"`, and `children`. Children can be:

- **Section** (nested): same shape.
- **Post-group**: `id`, `title`, `type: "post-group"`, optional `subtitle`, `color`, `image`, `children` (post refs).
- **Post ref**: `id`, `title`, `type: "post"`, `readTime`, `createdAt` (no `content`).

**Request**

```http
GET /api/developer-portal/learn
```

**Response** `200 OK`

```json
[
  {
    "id": "overview",
    "title": "Overview",
    "type": "section",
    "children": [
      {
        "id": "apex-fusion-basics",
        "title": "Apex Fusion Basics",
        "type": "post-group",
        "subtitle": "A transparent, tamper-resistant system...",
        "color": "#F25041",
        "children": [
          {
            "id": "what-is-apex-fusion",
            "title": "What is Apex Fusion?",
            "type": "post",
            "readTime": "5 min",
            "createdAt": "2025-11-25T00:00:00.000000Z"
          }
        ]
      }
    ]
  }
]
```

Optional section flag:

- `isIndex: true` – section can be used as default/landing for that nav (set via menu item data field).

Use these responses to build sidebars/tabs for Learn, Network, Ecosystem, and Build. Link to articles using `id` (slug) and `GET /posts/{id}` for content.

---

## Implementation guide (replacing json-server)

### 1. Base URL

Replace the json-server base URL with the API base:

```ts
// Before (json-server)
const API_BASE = 'http://localhost:3000';

// After (this API)
const API_BASE = 'https://your-backend.test/api/developer-portal';
```

### 2. Fetch full payload on app init

```ts
const res = await fetch(`${API_BASE}/`);
const data = await res.json();
// data.posts, data.learn, data.network, data.ecosystem
```

### 3. Fetch single post for article page

```ts
const slug = 'what-is-apex-fusion';
const res = await fetch(`${API_BASE}/posts/${encodeURIComponent(slug)}`);
if (!res.ok) {
  if (res.status === 404) return { notFound: true };
  throw new Error('Failed to load post');
}
const post = await res.json();
```

### 4. Build sidebar from nav endpoints

```ts
const [learn, network, ecosystem, build] = await Promise.all([
  fetch(`${API_BASE}/learn`).then(r => r.json()),
  fetch(`${API_BASE}/network`).then(r => r.json()),
  fetch(`${API_BASE}/ecosystem`).then(r => r.json()),
  fetch(`${API_BASE}/build`).then(r => r.json()),
]);
```

### 5. CORS

If the new frontend is on another origin, the backend must allow CORS for these routes. If you get CORS errors, ask the backend team to allow your frontend origin for `GET /api/developer-portal` and subpaths.

---

## Data types reference

### Post (full)

| Field        | Type   | Description |
|-------------|--------|-------------|
| id          | string | Slug (unique) |
| title       | string | |
| image       | string \| null | Hero image URL |
| description | string | Short excerpt |
| content     | string | HTML body |
| type        | "post" | |
| readTime    | string | e.g. "5 min" |
| createdAt   | string | ISO 8601 |
| previous    | object \| null | `{ id, title }` |
| next        | object \| null | `{ id, title }` |

### Post ref (in lists / nav, no content)

| Field      | Type   |
|-----------|--------|
| id        | string |
| title     | string |
| type      | "post" |
| readTime  | string |
| createdAt | string |

### Post-group

| Field     | Type   | Description |
|----------|--------|-------------|
| id       | string | Unique id |
| title    | string | |
| type     | "post-group" | |
| subtitle | string \| null | Optional |
| color    | string \| null | Hex, optional |
| image    | string \| null | Optional |
| children | array  | Array of post refs |

### Section

| Field    | Type   |
|---------|--------|
| id      | string |
| title   | string |
| type    | "section" |
| children| array  |
| isIndex | boolean (optional) |

---

## Coexistence: old vs new frontend

- **Old frontend** still uses the legacy docs menu (`Docs Sidebar (Legacy)`) and the same documentation records. Nothing in the legacy menu or existing articles is changed by this API.
- **New frontend** uses this API. Navigation (learn / network / ecosystem) comes from **Nova Menu Builder** menus:
  - `Developer Portal: Learn`
  - `Developer Portal: Network`
  - `Developer Portal: Ecosystem`
- **New content only for the new portal:** in Nova → Documentation, set **"Show in legacy docs menu"** to **No**. That article will:
  - **Not** appear in the old frontend sidebar.
  - **Appear** in this API and can be added to any portal menu.

---

## Backend: Managing navigation in Nova (for maintainers)

Navigation for the new developer portal is managed entirely in **Nova Menu Builder**. No config files needed.

### Menu structure

Four menus control the API navigation:

1. **Developer Portal: Learn** (`portal-learn`)
2. **Developer Portal: Network** (`portal-network`)
3. **Developer Portal: Ecosystem** (`portal-ecosystem`)
4. **Developer Portal: Build** (`portal-build`)

### How to build navigation

In Nova → Menus, edit the appropriate menu:

1. **Root items = Sections**
   - Add a menu item at root level (no parent). This becomes a `section` in the API.
   - Example: "Overview", "Deep Dive", "Tutorials"

2. **Items with children = Post-groups**
   - Add a menu item and nest other items under it. This becomes a `post-group`.
   - Example: "Apex Fusion Basics" with children linking to individual docs.

3. **Leaf items = Posts**
   - Add a menu item that links to a documentation page (URL: `/documentation/your-slug`).
   - This becomes a `post` ref in the nav.

### Adding metadata to post-groups

In the menu item's **data** field (JSON), you can set:

```json
{
  "subtitle": "A transparent, tamper-resistant system...",
  "color": "#F25041",
  "image": "https://example.com/image.png"
}
```

For sections, you can add:

```json
{
  "isIndex": true
}
```

### Workflow example

To add a new "Getting Started" section with 3 articles to Learn:

1. In Nova → Menus → **Developer Portal: Learn**
2. Add root item: **Name** = "Getting Started", **URL** = leave empty or use `#`
3. Under "Getting Started", add 3 child items:
   - **Name** = "Installation", **URL** = `/documentation/installation`
   - **Name** = "Quick Start", **URL** = `/documentation/quick-start`
   - **Name** = "Configuration", **URL** = `/documentation/configuration`
4. Save. The API now returns this structure in `GET /learn`.

### New content only for the new portal

1. In **Nova** → Documentation, create or edit an article.
2. Set **"Show in legacy docs menu"** to **No**.
3. Add the article to a portal menu (portal-learn, portal-network, or portal-ecosystem).
4. The article appears in the new portal API but not in the old frontend sidebar.

---

## Migration (one-time)

For the "Show in legacy docs menu" feature, run on the server:

```bash
php artisan migrate
```

This adds the `legacy_menu` column to `documentations` (default `true` so existing behaviour is unchanged).

After migration, clear config cache if used:

```bash
php artisan config:clear
```
