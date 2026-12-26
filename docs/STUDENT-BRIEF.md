# Attacker Brief — Karvon Logistics

This is the only information attackers receive. Everything else is to be
discovered.

---

## Scope

A single target host is in scope:

```
TARGET: <LAB_SERVER_IP>
```

(Over the lab VPN only. Do not attack anything else.)

## Rules of engagement

- Web application testing only.
- In scope: recon, content/vhost fuzzing, JavaScript analysis, XSS, SQL
  injection, weak credentials, command injection.
- Capture each flag in the format `KARVON{...}` and note where you found it.

## Getting started

You are given the IP and nothing else. No hostnames, no subdomain list — you
discover all of it. Because there is no DNS, you map names to the IP in your own
`/etc/hosts` as you find them.

1. Hit the bare IP and watch where it redirects — that reveals the base domain:
   ```
   curl -s -o /dev/null -w '%{redirect_url}\n' http://<LAB_SERVER_IP>/
   ```
2. Add what you learned:
   ```
   <LAB_SERVER_IP>  karvon.local
   ```
3. Browse the site and fuzz for virtual hosts — several services are linked
   nowhere and only appear this way:
   ```
   ffuf -u http://<LAB_SERVER_IP>/ -H 'Host: FUZZ.karvon.local' \
     -w /usr/share/seclists/Discovery/DNS/subdomains-top1million-5000.txt -fc 302
   ```
4. For each subdomain you discover, append it to the `karvon.local` line in
   `/etc/hosts`, then explore it.

## Goal

- Find and exploit as many vulnerabilities as you can.
- Achieve the full chain: from the starting IP all the way to remote code
  execution on an internal service.

Good hunting.
