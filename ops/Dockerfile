FROM python:3.12-slim

# Tools present on a realistic ops box (also what makes the box exploitable):
#  - iputils-ping : the panel's legitimate ping feature
#  - findutils    : provides /usr/bin/find (intentionally made SUID below)
#  - bash,coreutils,netcat : realistic shell environment for the foothold
RUN apt-get update && apt-get install -y --no-install-recommends \
        iputils-ping findutils bash coreutils netcat-traditional \
    && rm -rf /var/lib/apt/lists/*

RUN pip install --no-cache-dir flask==3.0.3

# Foothold user. The web app and the command injection run as this low-priv
# account — NOT root.
RUN useradd -m -u 10001 appuser

# ---- Flags ----------------------------------------------------------------
# USER flag: readable by the foothold user (proof of code execution).
COPY flags/user.txt /home/appuser/user.txt
RUN chown appuser:appuser /home/appuser/user.txt && chmod 644 /home/appuser/user.txt

# ROOT flag: lives in /root, readable ONLY by root. The foothold user cannot
# read it until they escalate privileges.
COPY flags/root.txt /root/root.txt
RUN chown root:root /root/root.txt && chmod 600 /root/root.txt

# ---- The privilege-escalation misconfiguration ----------------------------
# find is given the SUID bit by "mistake". Any user can now run it as root:
#   find . -exec /bin/sh -p \; -quit      (GTFOBins)
# which yields a root shell that can read /root/root.txt.
RUN chmod u+s /usr/bin/find

COPY app/ /app/
RUN chown -R appuser:appuser /app
WORKDIR /app

# IMPORTANT: do NOT set no-new-privileges here — SUID escalation is intended.
# The container still has no --privileged, no docker socket, and no host mounts,
# so root INSIDE the container is not root on the host.
USER appuser
EXPOSE 5000
CMD ["python", "app.py"]
