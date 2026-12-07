#!/usr/bin/env node
// Membuat workflow n8n "Artikel Otomatis" untuk taufanakbr.my.id, diadaptasi dari supercoolai-id/tools/rebrand/n8n-auto-news-workflow.mjs:
// jadwal -> baca RSS teknologi -> pilih berita relevan yang belum diproses -> AI menulis catatan orisinal (Markdown, ID) ->
// POST /api/posts. Situs memberi tahu IndexNow sendiri saat artikel tersimpan dan terbit.
//
// Pakai:
//   N8N_API_KEY=... POST_API_KEY=... GROQ_CRED_ID=... node tools/n8n-artikel-otomatis.mjs --url https://n8n-anda.example [--no-test]
//
// - POST_API_KEY sama dengan POST_API_KEY di .env server. Disimpan sebagai kredensial n8n (Header Auth), bukan di workflow.
// - GROQ_CRED_ID: id kredensial Groq yang sudah ada di n8n tersebut.
// - Workflow dibuat aktif dengan live = false: jadwal tidak mengirim apa pun sampai live diubah ke true di node "Pengaturan".
//   Uji kapan saja lewat webhook dengan ?dry=1.
import { randomBytes } from 'node:crypto';

const cfg = {
  siteUrl: 'https://taufanakbr.my.id',
  schedule: '0 8 * * 1,4', // Senin dan Kamis 08.00 WIB: sedikit tapi rutin lebih aman untuk situs nama pribadi
  perRun: 1,
  status: 'publish',
  maxAgeHours: 96,
  keywords: 'ai|llm|agent|agents|openai|anthropic|claude|gemini|laravel|php|javascript|react|developer|developers|open source|github|api|automation|n8n|seo|search|security|cloud|database|kecerdasan buatan|pemrograman|perangkat lunak',
  blocklist: ['iphone', 'samsung', 'xiaomi', 'laptop', 'smartphone', 'harga', 'promo', 'diskon', 'deal', 'deals', 'review', 'gaming', 'hp', 'ponsel'],
  feeds: [
    { name: 'Laravel News', url: 'https://feed.laravel-news.com/', host: 'laravel-news.com', lang: 'en', allowAll: true },
    { name: 'OpenAI', url: 'https://openai.com/news/rss.xml', host: 'openai.com', lang: 'en', allowAll: true },
    { name: 'TechCrunch AI', url: 'https://techcrunch.com/category/artificial-intelligence/feed/', host: 'techcrunch.com', lang: 'en' },
    { name: 'InfoQ', url: 'https://www.infoq.com/feed/', host: 'infoq.com', lang: 'en' },
    { name: 'Search Engine Journal', url: 'https://www.searchenginejournal.com/feed/', host: 'searchenginejournal.com', lang: 'en' },
    { name: 'Dicoding', url: 'https://www.dicoding.com/blog/feed/', host: 'dicoding.com', lang: 'id', allowAll: true },
  ],
};

const arg = (name) => { const i = process.argv.indexOf(`--${name}`); return i > -1 ? (process.argv[i + 1] ?? true) : undefined; };
const base = String(arg('url') || '').replace(/\/$/, '');
const { N8N_API_KEY: key, POST_API_KEY: portalKey, GROQ_CRED_ID: groqId } = process.env;
if (!base || !key || !portalKey || !groqId) { console.error('Isi --url, N8N_API_KEY, POST_API_KEY, GROQ_CRED_ID.'); process.exit(1); }

const api = async (method, p, body) => {
  const r = await fetch(`${base}/api/v1${p}`, { method, headers: { 'X-N8N-API-KEY': key, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const j = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(`${method} ${p} -> ${r.status} ${j.message || ''}`);
  return j;
};

const cred = await api('POST', '/credentials', { name: 'Taufan Portfolio - API Posts', type: 'httpHeaderAuth', data: { name: 'X-API-KEY', value: portalKey } });
const hookPath = `taufan-artikel-${randomBytes(8).toString('hex')}`;

// Kode node ditulis tanpa backslash supaya aman lewat API n8n.
const settingsCode = [
  `const cfg = ${JSON.stringify({ site_url: cfg.siteUrl, status: cfg.status, per_run: cfg.perRun, live: false })};`,
  "let dry = false;",
  "try { dry = String(($input.first().json.query || {}).dry || '') === '1'; } catch (e) {}",
  "return [{ json: { ...cfg, dry } }];",
].join('\n');

const pickCode = [
  "const s = $('Pengaturan').first().json;",
  "if (!s.live && !s.dry) return [];",
  `const keywords = ${JSON.stringify(cfg.keywords.split('|'))};`,
  `const feeds = ${JSON.stringify(cfg.feeds.map((f) => ({ host: f.host, name: f.name, lang: f.lang, all: f.allowAll === true })))};`,
  "const norm = (t) => ' ' + String(t).toLowerCase().split('').map((c) => ((c >= 'a' && c <= 'z') || (c >= '0' && c <= '9') ? c : ' ')).join('').split(' ').filter(Boolean).join(' ') + ' ';",
  "const has = (list, t) => { const n = norm(t); return list.some((k) => n.includes(' ' + k + ' ')); };",
  `const blocklist = ${JSON.stringify(cfg.blocklist)};`,
  `const maxAge = ${cfg.maxAgeHours} * 3600 * 1000;`,
  "const sd = $getWorkflowStaticData('global'); const seen = sd.seen || [];",
  "const strip = (h) => String(h || '').replace(new RegExp('<[^>]+>', 'g'), ' ').split('&nbsp;').join(' ').split('&amp;').join('&').split(' ').filter(Boolean).join(' ');",
  "const now = Date.now(); const byHost = {};",
  "for (const it of $input.all()) {",
  "  const j = it.json; const link = j.link || ''; if (!link || seen.includes(link)) continue;",
  "  const when = Date.parse(j.isoDate || j.pubDate || '') || 0; if (!when || now - when > maxAge) continue;",
  "  const title = String(j.title || '').trim(); const text = strip(j.contentSnippet || j.content || j.summary || '');",
  "  const host = feeds.find((f) => link.includes(f.host)) || { name: 'Sumber', lang: 'en', all: false };",
  "  if (has(blocklist, title)) continue;",
  "  if (!host.all && !has(keywords, title + ' ' + text)) continue;",
  "  (byHost[host.name] = byHost[host.name] || []).push({ title, link, snippet: text.slice(0, 1200), source_name: host.name, lang: host.lang, when });",
  "}",
  "const lists = Object.values(byHost).map((l) => l.sort((a, b) => b.when - a.when));",
  "const picked = []; const want = s.per_run * 3;",
  "while (picked.length < want && lists.some((l) => l.length)) { for (const l of lists) { if (l.length && picked.length < want) picked.push(l.shift()); } }",
  "if (!s.dry) { sd.seen = seen.concat(picked.map((p) => p.link)).slice(-600); }",
  "return picked.map((p) => ({ json: p }));",
].join('\n');

const buildCode = [
  "const s = $('Pengaturan').first().json;",
  "const src = $('Pilih Artikel').all();",
  "const raw = String($json.text ?? $json.output ?? '');",
  "const a = raw.indexOf('{'), b = raw.lastIndexOf('}');",
  "if (a < 0 || b < a) return null;",
  "let o; try { o = JSON.parse(raw.slice(a, b + 1)); } catch (e) { return null; }",
  "if (o.relevant === false) return null;",
  "const item = src[$itemIndex] ? src[$itemIndex].json : src[0].json;",
  "const body = String(o.markdown || '').trim();",
  "if (body.length < 600) return null;",
  "const footer = '*Catatan ini berangkat dari laporan [' + item.source_name + '](' + item.link + '). Ditulis dengan bantuan AI, jadi baca sumber aslinya untuk rincian lengkap.*';",
  "const payload = { title_id: String(o.headline || item.title).slice(0, 120), excerpt_id: String(o.excerpt || '').slice(0, 300), body_id: body + String.fromCharCode(10, 10) + footer, slug: o.slug || undefined, source_url: item.link, status: s.status, published_at: new Date().toISOString() };",
  "return { json: { site_url: s.site_url, dry: s.dry, payload } };",
].join('\n');

const prompt = `=Kamu menulis untuk blog pribadi Muhammad Taufan Akbar, software engineer di Bandung (Laravel, integrasi AI, chatbot, otomasi n8n, SEO teknis).

Tugas: tulis catatan ORISINAL dalam bahasa Indonesia tentang berita di bawah, dari sudut pandang developer web di Indonesia. Ini catatan dan opini singkat, bukan terjemahan.

ATURAN
- Fakta hanya dari bahan sumber. Jangan menambah angka, nama, kutipan, atau fitur yang tidak tertulis. Bahan tipis: tulis lebih pendek (200-300 kata).
- Kalimat sendiri, jangan menyalin. Kutipan langsung maksimal 10 kata.
- Paragraf pembuka menyebut {{ $json.source_name }} sebagai asal informasi.
- Satu bagian "Buat developer di Indonesia": apa artinya untuk orang yang membangun situs/aplikasi, tanpa janji hasil pasti.
- Gaya: kalimat pendek, lugas, santai sopan, orang pertama "saya" boleh. Tanpa emoji, tanpa pola "bukan X, tapi Y", tanpa hiperbola, tanpa kalimat penutup menggurui.
- Markdown: paragraf biasa, 2-3 subjudul memakai "#### ", daftar "- " bila cocok. Tanpa HTML, tanpa tautan, tanpa gambar.

KELUARAN: hanya satu objek JSON valid:
{"relevant": true bila inti berita soal AI, pengembangan software/web, otomasi, keamanan, atau SEO; false untuk gadget, promo, ulasan produk, atau bahan terlalu tipis, "headline": "judul maks 70 karakter", "excerpt": "ringkasan 1-2 kalimat maks 200 karakter", "slug": "slug-huruf-kecil", "markdown": "isi"}

JUDUL SUMBER: {{ $json.title }}
SUMBER: {{ $json.source_name }} ({{ $json.lang }})
BAHAN:
{{ $json.snippet }}`;

const code = (id, name, pos, jsCode, mode = 'runOnceForAllItems') => ({ id, name, type: 'n8n-nodes-base.code', typeVersion: 2, position: pos, parameters: { mode, language: 'javaScript', jsCode } });
const nodes = [
  { id: 'n1', name: 'Jadwal', type: 'n8n-nodes-base.scheduleTrigger', typeVersion: 1.2, position: [0, 0], parameters: { rule: { interval: [{ field: 'cronExpression', expression: cfg.schedule }] } } },
  { id: 'n2', name: 'Jalankan Sekarang', type: 'n8n-nodes-base.webhook', typeVersion: 2, position: [0, 200], webhookId: hookPath, parameters: { httpMethod: 'GET', path: hookPath, responseMode: 'lastNode', options: {} }, notes: 'Uji manual; ?dry=1 hanya menyusun artikel tanpa mengirim.' },
  code('n3', 'Pengaturan', [260, 100], settingsCode),
  code('n4', 'Daftar Sumber', [500, 100], `return ${JSON.stringify(cfg.feeds)}.map((f) => ({ json: f }));`),
  { id: 'n5', name: 'Baca Feed', type: 'n8n-nodes-base.rssFeedRead', typeVersion: 1.2, position: [740, 100], onError: 'continueRegularOutput', parameters: { url: '={{ $json.url }}', options: {} } },
  code('n6', 'Pilih Artikel', [980, 100], pickCode),
  { id: 'n7', name: 'Tulis Catatan', type: '@n8n/n8n-nodes-langchain.chainLlm', typeVersion: 1.4, position: [1220, 100], parameters: { promptType: 'define', text: prompt } },
  { id: 'n8', name: 'Groq Chat Model', type: '@n8n/n8n-nodes-langchain.lmChatGroq', typeVersion: 1, position: [1220, 320], parameters: { model: 'openai/gpt-oss-120b', options: { maxTokensToSample: 6000, temperature: 0.4 } }, credentials: { groqApi: { id: groqId, name: 'Groq account' } } },
  code('n9', 'Susun Payload', [1480, 100], buildCode, 'runOnceForEachItem'),
  { id: 'n13', name: 'Batasi', type: 'n8n-nodes-base.limit', typeVersion: 1, position: [1610, 100], parameters: { maxItems: "={{ $('Pengaturan').first().json.per_run }}" } },
  { id: 'n10', name: 'Mode Uji?', type: 'n8n-nodes-base.if', typeVersion: 2, position: [1740, 100], parameters: { conditions: { options: { caseSensitive: true, leftValue: '', typeValidation: 'loose' }, conditions: [{ id: 'c1', leftValue: '={{ $json.dry }}', rightValue: true, operator: { type: 'boolean', operation: 'equals' } }], combinator: 'and' }, options: {} } },
  { id: 'n11', name: 'Hasil Uji', type: 'n8n-nodes-base.set', typeVersion: 3.4, position: [2000, 0], parameters: { mode: 'raw', jsonOutput: '={{ JSON.stringify($json.payload) }}', options: {} } },
  { id: 'n12', name: 'Kirim ke Situs', type: 'n8n-nodes-base.httpRequest', typeVersion: 4.2, position: [2000, 220], onError: 'continueRegularOutput', parameters: { method: 'POST', url: "={{ $json.site_url + '/api/posts' }}", authentication: 'genericCredentialType', genericAuthType: 'httpHeaderAuth', sendBody: true, specifyBody: 'json', jsonBody: '={{ JSON.stringify($json.payload) }}', options: { timeout: 60000 } }, credentials: { httpHeaderAuth: { id: cred.id, name: cred.name } } },
];
const to = (node, type = 'main') => ({ [type]: [[{ node, type, index: 0 }]] });
const connections = {
  'Jadwal': to('Pengaturan'), 'Jalankan Sekarang': to('Pengaturan'), 'Pengaturan': to('Daftar Sumber'), 'Daftar Sumber': to('Baca Feed'),
  'Baca Feed': to('Pilih Artikel'), 'Pilih Artikel': to('Tulis Catatan'), 'Groq Chat Model': to('Tulis Catatan', 'ai_languageModel'),
  'Tulis Catatan': to('Susun Payload'), 'Susun Payload': to('Batasi'), 'Batasi': to('Mode Uji?'),
  'Mode Uji?': { main: [[{ node: 'Hasil Uji', type: 'main', index: 0 }], [{ node: 'Kirim ke Situs', type: 'main', index: 0 }]] },
};

const wf = { name: 'Taufan Portfolio - Artikel Otomatis', nodes, connections, settings: { executionOrder: 'v1', timezone: 'Asia/Jakarta' } };
const created = await api('POST', '/workflows', wf);
await api('POST', `/workflows/${created.id}/activate`);
const url = `${base}/webhook/${hookPath}`;
console.log(`Workflow aktif: ${wf.name} (id ${created.id}). Webhook uji: ${url}?dry=1`);

if (arg('no-test') === undefined) {
  const r = await fetch(`${url}?dry=1`);
  const txt = await r.text();
  console.log(`Uji dry-run: HTTP ${r.status}`);
  console.log(txt.slice(0, 1500));
}
