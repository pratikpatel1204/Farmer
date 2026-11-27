# RGM Mart App – Admin Announcements / Notification Master (25 Nov 2026) ✅ Backend Implemented

> Ye file app developer ke liye hai: **website par kya naya bana**, **naye APIs** aur **app me kya change karna hai**.
>
> Base URL: `{{BASE}}/api/v1` · Header: `Accept: application/json` · Saare naye APIs login wale hain: `Authorization: Bearer {token}`
> Response ka dhancha pehle jaisa: `{ "success": true|false, "message": "...", "data": ..., "meta": {...} }`

---

## 0. Summary

| # | Endpoint | Change | Type |
|---|---|---|---|
| 1 | `GET /me/announcements` | **Naya.** Saare active announcements, pinned sabse upar | 🆕 New |
| 2 | `GET /me/announcements/pinned` | **Naya.** Sirf pinned (default) announcement, nahi hai to `null` | 🆕 New |
| 3 | `GET /me/announcements/{id}` | **Naya.** Ek announcement ki detail | 🆕 New |
| 4 | `GET /me/dashboard` | Naya field `pinned_announcement` | ➕ Added field |

**Breaking change: koi nahi.** Purana APK chalta rahega, bas announcements nahi dikhenge (section 6).

---

## 1. Website par kya bana (analysis)

### Admin panel → Master Setting → **Notification Master**
Admin yahan se **sab members ke liye ek jaisa** notification (announcement) banata hai:

| Field | Detail |
|---|---|
| Title | max 200 characters |
| Description | **CKEditor (rich text)** → HTML save hota hai: bold, italic, link, heading, list, quote, table |
| Default (toggle) | ON = member panel me **sabse upar pinned** |
| Status | Active / Inactive. **Sirf Active member ko dikhta hai** |

### Rules (app me bhi yahi follow karna hai)
1. **Ek time par sirf ek pinned.** Admin naye announcement ko Default banata hai to purana apne aap unpin ho jata hai. Pinned wala tab tak top par rehta hai jab tak admin naya default na bana de, use default se hata na de, ya Inactive na kar de.
2. **Inactive = gayab.** Admin Inactive karta hai ya delete karta hai to API me nahi aayega (detail API `404` dega).
3. **Read / unread nahi hai.** Ye bell wale notifications (`/me/notifications`) se alag hain. Inka koi badge count, mark-read ya delete nahi hai. Member ise delete nahi kar sakta.
4. **Push (FCM) nahi jata.** Naya announcement banne par abhi push notification nahi bheja jata. App ko screen khulne par API call karke fresh data lena hai.

### Website ke member panel me kaise dikhta hai (app me same design follow karo)
- **Dashboard ke top par:** pinned announcement ek highlighted (peela border) card me, "Pinned" badge ke saath, poora content khula hua.
- **Notifications page:** bell list ke upar ek **"Announcements"** card. Pinned sabse upar aur khula hua. Baaki announcements ka sirf title + date dikhta hai, aur tap karne par content khulta hai (accordion).

---

## 2. Announcement object (sab APIs me same)

```json
{
  "id": 9,
  "title": "App maintenance",
  "excerpt": "Raat 11 baje app band rahega.",
  "description_text": "Raat 11 baje app band rahega.",
  "description_html": "<p>Raat 11 baje app band rahega.</p>",
  "is_pinned": true,
  "created_at": "2026-11-25T13:06:17+05:30",
  "updated_at": "2026-11-25T13:06:17+05:30"
}
```

| Field | Type | Kahan use karna hai |
|---|---|---|
| `id` | int | detail API ke liye |
| `title` | string | card / list ka title |
| `excerpt` | string | list me 1–2 line preview (plain text, max ~160 chars, ek line me) |
| `description_text` | string | plain text (HTML hata kar, `\n` line break ke saath). HTML render na kar pao to ye dikhao |
| `description_html` | string | **detail screen me ye render karo** (formatting ke liye) |
| `is_pinned` | bool | `true` → "Pinned" badge + highlighted card |
| `created_at` / `updated_at` | ISO 8601 | date dikhane ke liye (`25 Nov 2026`) |

### `description_html` render karna
- HTML me sirf ye tags aate hain (server already saaf karta hai, script/iframe/`onclick` nahi aata):
  `p, br, strong, b, em, i, u, s, a, ul, ol, li, h2, h3, h4, blockquote, table, thead, tbody, tr, th, td, figure, span`
- **Flutter:** `flutter_html` / `flutter_widget_from_html` package. **Android native:** `HtmlCompat.fromHtml()` (table support nahi hai, table ho to WebView use karo). **React Native:** `react-native-render-html`.
- `<a href>` par tap → external browser me kholo.
- Table horizontal scroll me rakho (chhoti screen par overflow na ho).

---

## 3. 🆕 `GET /me/announcements` (list)

```
GET /api/v1/me/announcements?page=1&per_page=15
```
| Query | Default | Max |
|---|---|---|
| `page` | 1 | |
| `per_page` | 15 | 50 |

**Order:** pinned sabse upar (sirf page 1 par), phir naye se purane.

### Success `200`
```json
{
  "success": true,
  "message": "OK",
  "data": [
    { "id": 9, "title": "App maintenance", "excerpt": "Raat 11 baje app band rahega.", "description_text": "Raat 11 baje app band rahega.", "description_html": "<p>Raat 11 baje app band rahega.</p>", "is_pinned": true,  "created_at": "2026-11-25T13:06:17+05:30", "updated_at": "2026-11-25T13:06:17+05:30" },
    { "id": 8, "title": "Mandi rates update", "excerpt": "Aaj se naye rates lagu. Gehu Chana", "description_text": "Aaj se naye rates lagu.\nGehu\nChana", "description_html": "<p>Aaj se <strong>naye rates</strong> lagu.</p><ul><li>Gehu</li><li>Chana</li></ul>", "is_pinned": false, "created_at": "2026-11-25T13:06:17+05:30", "updated_at": "2026-11-25T13:06:17+05:30" }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 2,
    "per_page": 2,
    "total": 3,
    "pinned": { "id": 9, "title": "App maintenance", "...": "same announcement object" }
  }
}
```
- `meta.pinned` = pinned announcement (har page par aata hai), nahi hai to `null`.
- Koi announcement nahi → `"data": []`, `"total": 0`. Is case me Announcements section **chhupa do**.
- Pagination baaki list APIs jaisa hai: `current_page < last_page` ho tab tak next page load karo.

---

## 4. 🆕 `GET /me/announcements/pinned`

Dashboard / home ke top banner ke liye halka call.
```
GET /api/v1/me/announcements/pinned
```
```json
{ "success": true, "message": "OK", "data": { "id": 9, "title": "App maintenance", "...": "same announcement object" } }
```
Pinned nahi hai (ya Inactive hai) → `"data": null`. Is case me banner mat dikhao.

> Agar app `GET /me/dashboard` already call karta hai to ye alag call karne ki zarurat **nahi** hai, `pinned_announcement` wahi se lo (section 5).

---

## 5. 🆕 `GET /me/announcements/{id}` (detail)

```
GET /api/v1/me/announcements/9
```
- `200` → `data` = announcement object.
- `404` → `{ "success": false, "message": "Announcement not found." }`
  (admin ne delete kiya ya Inactive kar diya). App me "This announcement is no longer available" dikhao aur list refresh karo.

---

## 6. ➕ `GET /me/dashboard` me naya field

```json
{
  "success": true,
  "message": "OK",
  "data": {
    "welcome_name": "...",
    "products": { "...": "pehle jaisa" },
    "...": "baaki sab pehle jaisa",
    "pinned_announcement": {
      "id": 9,
      "title": "App maintenance",
      "excerpt": "Raat 11 baje app band rahega.",
      "description_text": "Raat 11 baje app band rahega.",
      "description_html": "<p>Raat 11 baje app band rahega.</p>",
      "is_pinned": true,
      "created_at": "2026-11-25T13:06:17+05:30",
      "updated_at": "2026-11-25T13:06:17+05:30"
    }
  }
}
```
`pinned_announcement` = `null` jab koi pinned/active nahi hai. Purana APK ye field ignore karega, kuch nahi tootega.

---

## 7. App me kya change karna hai (checklist)

### A. Dashboard / Home screen
- [ ] `GET /me/dashboard` ke response se `pinned_announcement` padho.
- [ ] Non-null ho to welcome banner ke **upar** ek card dikhao:
  - highlighted style (peela/amber border `#e0a800`, halka background `#fffaf0`), **"Pinned"** badge, `title`, date
  - body me `description_html` render karo (lamba ho to 4–5 line ke baad "Read more" → detail screen)
- [ ] `null` ho to card mat dikhao.
- [ ] Pull-to-refresh par dashboard dobara call karo (pinned badal sakta hai).

### B. Notifications screen
- [ ] Bell notifications list ke upar **"Announcements"** section banao (`GET /me/announcements`).
- [ ] Pinned item: highlighted card + "Pinned" badge + content khula hua.
- [ ] Baaki items: `title` + `excerpt` + date. Tap → detail screen (`GET /me/announcements/{id}`) ya accordion me `description_html`.
- [ ] List khali ho to section chhupa do.
- [ ] Announcements par **unread dot, delete, swipe, mark-read mat lagao** (backend me ye nahi hai).
- [ ] Bell icon ka unread count (`/me/notifications/unread-count`) me announcements **count nahi hote**.

### C. Detail screen (naya)
- [ ] `title`, date, pinned ho to badge, aur `description_html` poora render.
- [ ] `404` aaye to message dikhao aur back jaao.

### D. Caching
- [ ] Announcements ko lambe time cache mat karo. Screen open / resume / pull-to-refresh par fresh call karo, kyunki admin kabhi bhi default ya Inactive badal sakta hai.

---

## 8. Testing (backend par test ho chuka hai)

| Case | Expected |
|---|---|
| Admin 2 announcements banata hai, dusre ko Default | list me dusra upar, `is_pinned: true`. Pehla `false` |
| Admin naye ko Default banata hai | purana auto unpin, naya top par |
| Admin pinned ko Inactive karta hai | `pinned` / `pinned_announcement` = `null`, list me nahi aata |
| Inactive ka `GET /me/announcements/{id}` | `404` |
| Bina token | `401` (baaki `/me/*` APIs jaisa) |

---

## 9. Backend files (reference)

| File | Kaam |
|---|---|
| `database/migrations/2026_11_25_100000_create_notification_master_table.php` | `notification_master` table + `Notification Master` permission (Admin role ko) |
| `app/Models/NotificationMaster.php` | `forMembers()`, `pinned()`, `makeDefault()`, HTML clean |
| `app/Http/Controllers/Admin/NotificationMasterController.php` | Admin CRUD + Default / Status toggle |
| `app/Http/Controllers/Api/V1/Member/AnnouncementController.php` | App APIs (section 3–5) |
| `app/Support/ApiData.php` → `announcement()` | Announcement JSON object |
| `app/Http/Controllers/Api/V1/Member/AccountController.php` → `dashboard()` | `pinned_announcement` field |

Server par deploy ke baad: `php artisan migrate`
