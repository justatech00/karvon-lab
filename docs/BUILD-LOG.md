# Build Log — How the Karvon Logistics Lab Was Built

A record of how this lab was designed and assembled, and the decisions behind it.

## 1. Concept

The brief asked for a realistic, deliberately vulnerable multi-service web lab
with a believable brand, several services, isolated vulnerabilities, and at least
one full recon → RCE chain — using only techniques up to and including Command
Injection.

I chose **Karvon Logistics**, a fictional Central Asian freight company. Logistics
naturally justifies a public site, a blog, a customer portal, parcel tracking, an
internal API and a staff operations console — so the environment looks like a real
company rather than a CTF checklist.

## 2. Architecture decisions

- **Single reverse proxy (Nginx), routing by `Host`.** One entry point, many
  services, exactly like a real company. This also enables the vhost-fuzzing
  vulnerability: hidden services exist but are advertised nowhere.
- **Four technology stacks** (static+Nginx, PHP, Python/Flask, Node.js) to meet
  and exceed the "3 stacks" requirement and to keep each service distinct.
- **IP-agnostic.** No IP is hard-coded; the bind address comes from `LAB_BIND`
  (default `127.0.0.1`). The same folder runs on a laptop or the exam server.
- **Stateless / reseeding.** The database reseeds on every fresh `up`, so reboots
  and resets always yield a clean, working lab.

## 3. Vulnerability design & isolation

I mapped one or two vulnerabilities onto each service so that every required
category is covered, then split them into:

- **Standalone findings** (V1–V6): each ends in its own flag and leaks nothing
  about any other finding.
- **The chain** (V7 → V8 → V9 → V10 → V11): each step produces exactly the input
  the next step needs.

Isolation was enforced at two layers:

1. **Database:** three databases, each with its own least-privilege user. The
   portal SQLi cannot read the API's staff table, and vice versa — verified with
   denied cross-database queries.
2. **Network:** the `ops` container (where RCE lands) sits on an internal-only
   network shared only with the proxy. It has no route to the database, the other
   services, or the internet, and runs as an unprivileged user. This contains the
   blast radius of the intentional RCE on a shared lab server.

## 4. Build order

1. Scaffolded the folder structure and `docker-compose.yml`.
2. Built the proxy and the database (schema + seed data + isolated users).
3. Built the chain services first (`staging` → `api` → `ops`), since everything
   depends on the chain working.
4. Added the standalone services (`www`, `blog`, `portal`, `track`).
5. Brought the whole lab up with a single `docker compose up -d`.

## 5. Testing

Every vulnerability was exploited for real before it was considered done
("a vulnerability that only has a name doesn't count"):

- Recon: fetched `robots.txt` and the exposed backup; confirmed the flag.
- XSS: confirmed raw reflection (reflected), raw storage (stored), and the
  `innerHTML` sink (DOM).
- SQLi: ran the auth-bypass payload and the UNION dump; confirmed a wrong login
  is still rejected.
- Fuzzing: ran real `ffuf` vhost and parameter scans and confirmed the hidden
  services and the `debug` parameter are discoverable.
- Chain: decoded the staging JS → used the key on the API → dumped the hash →
  cracked it with John + rockyou → logged into ops → got RCE and read the flag.
- Isolation: verified cross-database reads are denied and `ops` has no internet
  or DB access.
- Resilience: tore the lab down and back up; confirmed a clean reseed and that
  the full chain still works.

## 6. Result

7 services, 4 stacks, 11 working vulnerabilities, one full recon → RCE chain, all
started with a single command and all within the allowed topic scope (nothing
beyond Command Injection).
