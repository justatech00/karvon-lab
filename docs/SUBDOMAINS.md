# Subdomain Map

All subdomains resolve to the single lab host and are routed by Nginx on the
`Host` header. Replace the IP with the lab server's address.

| # | Subdomain | Technology / stack | Role in the "company" | Discovery | Vulnerabilities |
|---|---|---|---|---|---|
| 1 | `www.karvon.local` | Static HTML + Nginx | Public corporate website & shipping quote calculator | Given (bare IP redirects here) | Exposed backup (recon), DOM XSS |
| 2 | `blog.karvon.local` | PHP 8.2 (Apache) + MariaDB | Company news blog with reader comments | Linked from `www` | Stored XSS, Reflected XSS |
| 3 | `portal.karvon.local` | PHP 8.2 (Apache) + MariaDB | Customer self-service login portal | Linked from `www` | SQL Injection (auth bypass) |
| 4 | `track.karvon.local` | Python 3.12 / Flask | Public parcel tracking page | Linked from `www`/`blog` | Hidden debug parameter (info disclosure) |
| 5 | `staging.karvon.local` | Static HTML + Nginx | Forgotten internal staging dashboard | **vhost fuzzing** | Hidden vhost, JS deobfuscation (leaked API key) |
| 6 | `api.karvon.local` | Node.js 20 / Express + MariaDB | Internal shipment-lookup API (API-key protected) | **vhost fuzzing** | UNION-based SQL Injection |
| 7 | `ops.karvon.local` | Python 3.12 / Flask | Internal staff operations console | **vhost fuzzing** | Weak credentials, OS Command Injection (RCE), SUID privesc → root (bonus) |

## Technology stack count

Four distinct stacks are used (requirement: at least 3):

1. **Static + Nginx** — `www`, `staging`
2. **PHP (Apache)** — `blog`, `portal`
3. **Python / Flask** — `track`, `ops`
4. **Node.js / Express** — `api`

## Databases (on the shared `db` container)

| Database | Owning user | Privileges | Used by | Contains |
|---|---|---|---|---|
| `portal_db` | `portal_user` | SELECT, INSERT, UPDATE on `portal_db` only | portal | Customer accounts, portal notes |
| `api_db` | `api_user` | SELECT on `api_db` only | api | Shipments, staff credentials (MD5) |
| `blog_db` | `blog_user` | SELECT, INSERT on `blog_db` only | blog | Blog comments |

No user has cross-database privileges, enforcing vulnerability isolation at the
database layer.
