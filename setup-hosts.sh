#!/usr/bin/env bash
# Karvon hosts helper.
#
#   ./setup-hosts.sh [IP]
#       Adds ONLY the base domain (karvon.local + www.karvon.local) — exactly
#       what an attacker legitimately learns from the bare-IP redirect. This is
#       the realistic starting point: discover every other subdomain yourself by
#       vhost fuzzing, then add each one as you find it (see the examples below).
#
#   ./setup-hosts.sh --all [IP]
#       Adds EVERY subdomain, hidden ones included. BUILDER / GRADER TESTING ONLY.
#       This reveals staging/api/ops and defeats the discovery challenge —
#       never hand this mode (or this script) to attackers.
#
# IP defaults to 127.0.0.1 (local testing). Pass the lab server IP to target it.
set -e

ALL=0
if [ "$1" = "--all" ]; then ALL=1; shift; fi
IP="${1:-127.0.0.1}"

if grep -q "karvon.local" /etc/hosts; then
  echo "A karvon.local entry already exists in /etc/hosts — edit it by hand to avoid duplicates:"
  grep "karvon.local" /etc/hosts
  exit 1
fi

if [ "$ALL" = "1" ]; then
  LINE="$IP karvon.local www.karvon.local blog.karvon.local portal.karvon.local track.karvon.local api.karvon.local ops.karvon.local staging.karvon.local"
  echo "[builder mode] adding ALL subdomains (spoils discovery):"
else
  LINE="$IP karvon.local www.karvon.local"
  echo "[attacker mode] adding only the base domain — discover the rest yourself:"
  echo
  echo "  1) curl -s http://$IP/            # redirects to karvon.local (that's your first clue)"
  echo "  2) ffuf -u http://$IP/ -H 'Host: FUZZ.karvon.local' \\"
  echo "       -w /usr/share/seclists/Discovery/DNS/subdomains-top1million-5000.txt -fc 302"
  echo "  3) for each subdomain you find, append it to the karvon.local line in /etc/hosts"
  echo
fi

echo "$LINE" | sudo tee -a /etc/hosts >/dev/null
echo "Added: $LINE"
