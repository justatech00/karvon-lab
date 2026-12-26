# Karvon Logistics — Vulnerable Web Pentest Lab

A deliberately vulnerable, multi-service web lab built around a fictional Central
Asian freight company, **Karvon Logistics**. It simulates a small real-world
company environment: a public website, blog, customer portal, parcel tracker,
a shipment API, a forgotten staging site, and an internal staff operations
console — all behind a single Nginx reverse proxy, routed by `Host` header.

The lab contains **11 working in-scope vulnerabilities** across the recon → RCE
skill range, including **one full attack chain** from a bare IP to remote code
execution — plus a **bonus privilege-escalation stage** (SUID `find` → root) for
realism and portfolio value. The chain ends with a user flag (foothold) and,
after privesc, a root flag.

> ⚠️ **This lab is intentionally insecure and includes real command execution.**
> Run it only on an isolated lab network (the assigned exam server over VPN, or
> locally). Never expose it to the public internet.

---

## 1. Requirements

- Docker Engine 20+ and the Docker Compose plugin (`docker compose`)
- Ports: the proxy publishes port **80** on the host
- ~2 GB RAM free

## 2. Start the lab

```bash
docker compose up -d
```

That's it — one command brings up all 9 containers. To stop:

```bash
docker compose down
```

The lab is **stateless**: it reseeds its database on every fresh `up`, so a
reboot or a `down` + `up` always returns a clean, working environment.

### Reset to a pristine state

```bash
docker compose down && docker compose up -d
```

## 3. Binding address (IP-agnostic)

No IP is hard-coded anywhere. By default the proxy binds to `127.0.0.1` for
safe local testing. To expose it on the lab network (e.g. the exam server),
create a `.env` file:

```env
LAB_BIND=0.0.0.0
```

Then `docker compose up -d`. The same project folder runs unchanged on your
laptop, the exam server, or any other machine.

## 4. Hosts entries

Routing is by domain name and there is no DNS, so a machine reaching the lab maps
the names in `/etc/hosts`. There are two audiences:

**Builder / grader** (full list, for testing and verification). Replace
`127.0.0.1` with the lab server's IP when remote:

```
127.0.0.1  karvon.local www.karvon.local blog.karvon.local portal.karvon.local track.karvon.local api.karvon.local ops.karvon.local staging.karvon.local
```

Or quickly: `sudo ./setup-hosts.sh --all <IP>`.

**Attackers get ONLY the server IP — nothing else.** They do not receive this
list or the setup script. They learn `karvon.local` from the bare-IP redirect,
then discover every subdomain themselves by vhost fuzzing and add each to their
own `/etc/hosts` as they find it. `staging`, `api` and `ops` are advertised
nowhere. Hand attackers `docs/STUDENT-BRIEF.md` (IP only).

## 5. Services

| Subdomain | Stack | Public? | Purpose |
|---|---|---|---|
| `www.karvon.local` | Static + Nginx | yes | Corporate homepage, shipping quote calculator |
| `blog.karvon.local` | PHP + MariaDB | yes | Company news and reader comments |
| `portal.karvon.local` | PHP + MariaDB | yes | Customer login portal |
| `track.karvon.local` | Python / Flask | yes | Public parcel tracking |
| `staging.karvon.local` | Static + Nginx | **hidden** | Forgotten internal staging dashboard |
| `api.karvon.local` | Node.js + MariaDB | **hidden** | Shipment lookup API (key-protected) |
| `ops.karvon.local` | Python / Flask | **hidden** | Internal staff operations console |

Supporting containers: `proxy` (Nginx reverse proxy) and `db` (MariaDB, internal
network only). **Four technology stacks** are used (static+Nginx, PHP, Python/
Flask, Node.js), exceeding the required three.

Full documentation lives in [`docs/`](docs/):

- [`docs/SUBDOMAINS.md`](docs/SUBDOMAINS.md) — subdomain / technology / role table
- [`docs/VULNERABILITIES.md`](docs/VULNERABILITIES.md) — full vulnerability report (PoC, impact, remediation)
- [`docs/ATTACK-CHAIN.md`](docs/ATTACK-CHAIN.md) — the recon → RCE chain, step by step
- [`docs/BUILD-LOG.md`](docs/BUILD-LOG.md) — how the lab was built
- [`docs/STUDENT-BRIEF.md`](docs/STUDENT-BRIEF.md) — the handout for attackers (IP only)

## 6. Architecture

```
                        ┌─────────────────────────────┐
   host:80  ───────────▶│   proxy (Nginx)             │
                        │   routes by Host header     │
                        └──┬───────────────────────┬──┘
             edge network  │                       │  opsnet (internal,
          ┌────────────────┼──────────────┐        │   no internet)
          ▼      ▼     ▼    ▼      ▼        ▼        ▼
         www   blog  portal track staging  api     ops
                 │     │                     │     (RCE lands here,
                 └─────┴──────┬──────────────┘      low-priv, no DB,
                              ▼                      no internet)
                     data network (internal)
                              │
                             db  (MariaDB: portal_db · api_db · blog_db,
                                  each with its own least-privilege user)
```

Isolation highlights:

- Each database has its **own least-privilege user**, so SQLi in one service
  cannot read another service's data.
- The **ops** container (where RCE lands) runs the web app as an unprivileged
  user and has no route to the database or the other services. It is allowed
  outbound so reverse shells can connect back; the blast radius is contained at
  the Docker level instead (no `--privileged`, no docker socket, no host mounts,
  plus CPU/memory/PID limits), so even root *inside* the container is not root on
  the host.
- Every standalone vulnerability has its own flag and reveals nothing about any
  other vulnerability. Only the intended chain links one step to the next.
