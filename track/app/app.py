from flask import Flask, request, render_template_string

app = Flask(__name__)

# Fake parcel data for the public tracker.
PARCELS = {
    "KRV1001": ("Tashkent", "Almaty", "In transit"),
    "KRV1002": ("Samarkand", "Bishkek", "Delivered"),
    "KRV1003": ("Bukhara", "Dushanbe", "Customs hold"),
}

PAGE = """
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Track a parcel — Karvon Logistics</title>
<style>
body{font-family:'Segoe UI',Arial,sans-serif;background:#f4f7fb;color:#1a2330;margin:0}
header{background:#0f2744;color:#fff;padding:18px 24px;font-size:20px;font-weight:700}
header span{color:#f5a623}
.wrap{max-width:640px;margin:48px auto;padding:0 24px}
.card{background:#fff;border:1px solid #e3eaf3;border-radius:12px;padding:30px}
input{padding:11px;border:1px solid #cdd8e4;border-radius:6px;font-size:15px;width:70%}
button{padding:11px 20px;border:none;border-radius:6px;background:#1b63b0;color:#fff;font-weight:600;cursor:pointer}
.res{margin-top:22px;padding:18px;background:#eef4fb;border-radius:8px}
.muted{color:#5a6b7d;font-size:14px}
pre{background:#0b1d33;color:#9fe6b4;padding:16px;border-radius:8px;overflow:auto;font-size:13px}
</style></head>
<body>
<header>KARVON<span>·</span>TRACKING</header>
<div class="wrap">
  <div class="card">
    <h2>Track your shipment</h2>
    <p class="muted">Enter your Karvon reference number (e.g. KRV1001).</p>
    <form method="get" action="/">
      <input name="ref" value="{{ ref|e }}" placeholder="KRV1001">
      <button>Track</button>
    </form>
    {% if result %}
      <div class="res">
        <b>{{ ref|e }}</b><br>
        Route: {{ result[0] }} &rarr; {{ result[1] }}<br>
        Status: <b>{{ result[2] }}</b>
      </div>
    {% elif ref %}
      <div class="res">No shipment found for "{{ ref|e }}".</div>
    {% endif %}
    {% if debug %}
      <!-- VULN (info disclosure via hidden debug parameter): internal diagnostics -->
      <div class="res">
        <b>Diagnostics</b>
        <pre>service        : track-api
node           : track.internal:5000
build          : 2024.11.3-debug
db_backend     : disabled (static dataset)
internal_note  : debug endpoint left enabled by mistake
flag           : KARVON{hidden_debug_param_exposed}</pre>
      </div>
    {% endif %}
  </div>
</div>
</body></html>
"""


@app.route("/")
def index():
    ref = request.args.get("ref", "")
    # Hidden diagnostics switch, never linked anywhere. Found by parameter fuzzing.
    debug = request.args.get("debug", "") in ("1", "true", "yes")
    result = PARCELS.get(ref.upper()) if ref else None
    return render_template_string(PAGE, ref=ref, result=result, debug=debug)


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
