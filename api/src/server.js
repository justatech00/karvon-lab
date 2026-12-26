const express = require('express');
const mysql = require('mysql2');
const app = express();

const API_KEY = 'krv_live_8f2a9c3e7b1d406f';

// Simple pool against the API's own database user (api_db only).
const pool = mysql.createPool({
  host: 'db',
  user: 'api_user',
  password: 'api_pass_9c21',
  database: 'api_db',
  waitForConnections: true,
  connectionLimit: 5,
});

// Landing route. Hints that a key is required (the key lives in the staging JS).
app.get('/', (req, res) => {
  res.json({
    service: 'karvon-shipments-api',
    version: 'v2',
    endpoints: ['/api/v2/shipments?ref=<reference>'],
    auth: 'send header X-Api-Key',
  });
});

// Shipment lookup. VULN: UNION-based SQL injection in the `ref` parameter.
// The value is concatenated directly into the SQL string.
app.get('/api/v2/shipments', (req, res) => {
  if (req.get('X-Api-Key') !== API_KEY) {
    return res.status(401).json({ error: 'missing or invalid X-Api-Key' });
  }
  const ref = req.query.ref || '';
  const sql =
    "SELECT ref, origin, destination, status FROM shipments WHERE ref = '" +
    ref +
    "'";
  pool.query(sql, (err, rows) => {
    if (err) {
      // Verbose error helps the exercise (manual + sqlmap).
      return res.status(500).json({ error: err.message, query: sql });
    }
    res.json({ count: rows.length, results: rows });
  });
});

app.listen(3000, '0.0.0.0', () => console.log('karvon api on :3000'));
