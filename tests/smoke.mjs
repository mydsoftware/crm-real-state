import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';
for (const f of ['index.html','styles.css','app.js','sw.js','manifest.json']) assert.ok(existsSync(f), `missing ${f}`);
const app=readFileSync('app.js','utf8');
for (const token of ['indexedDB.open','function matching','async function backup','async function restore','function listProperties','function listLeads']) assert.ok(app.includes(token), `missing feature marker: ${token}`);
console.log('CRM smoke checks passed');
