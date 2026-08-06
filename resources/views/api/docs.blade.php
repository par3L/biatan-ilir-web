<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Dokumentasi API — Kampung Biatan Ilir</title>
    <script>window.API_DOCS_SPEC_URL = "{{ $specUrl }}";</script>
</head>
<body>
    @verbatim
    <style>
        :root {
            --teal: #0b7d94;
            --teal-bright: #10aac9;
            --orange: #e2680c;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --bg: #f8fafc;
            --card: #ffffff;
            --code-bg: #0f172a;
            --code-ink: #e2e8f0;
            --get: #0b7d94;
            --post: #16794a;
            --patch: #b45309;
            --delete: #b91c1c;
            --sidebar-w: 300px;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--ink);
            background: var(--bg);
            line-height: 1.55;
        }
        code, pre, .mono { font-family: ui-monospace, "SFMono-Regular", "Cascadia Code", Menlo, Consolas, monospace; }
        a { color: var(--teal); }

        .layout { display: flex; min-height: 100vh; }
        .sidebar {
            width: var(--sidebar-w);
            flex: 0 0 var(--sidebar-w);
            background: var(--card);
            border-right: 1px solid var(--line);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            padding: 22px 18px 40px;
        }
        .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 4px; }
        .brand .dot { width: 34px; height: 34px; border-radius: 9px; background: linear-gradient(135deg, var(--teal), var(--teal-bright)); flex: 0 0 auto; }
        .brand h1 { font-size: 15px; margin: 0; line-height: 1.2; }
        .brand small { color: var(--muted); font-size: 12px; }
        .ver { display: inline-block; margin: 12px 0 18px; font-size: 12px; color: var(--muted); }
        .ver b { color: var(--ink); }

        .nav-group { margin-bottom: 16px; }
        .nav-group > h2 {
            font-size: 11px; text-transform: uppercase; letter-spacing: .07em;
            color: var(--muted); margin: 0 0 6px; font-weight: 700;
        }
        .nav-op { display: flex; align-items: center; gap: 8px; padding: 5px 8px; border-radius: 7px; text-decoration: none; color: var(--ink); font-size: 13px; }
        .nav-op:hover { background: var(--bg); }
        .nav-op .m { font-size: 10px; font-weight: 800; width: 44px; flex: 0 0 44px; text-transform: uppercase; }
        .nav-op .s { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .content { flex: 1 1 auto; min-width: 0; padding: 32px 40px 120px; max-width: 1000px; }
        .intro { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 26px 30px; margin-bottom: 34px; }
        .intro h1 { margin: 0 0 4px; font-size: 26px; }
        .intro .lede { color: var(--muted); font-size: 15px; margin: 0 0 14px; }
        .md h3 { font-size: 15px; margin: 18px 0 6px; }
        .md p { margin: 8px 0; }
        .md ul { margin: 8px 0; padding-left: 20px; }
        .md code { background: #eef2f6; padding: 1px 6px; border-radius: 5px; font-size: 13px; }
        .md pre { background: var(--code-bg); color: var(--code-ink); padding: 12px 14px; border-radius: 10px; overflow-x: auto; }
        .md pre code { background: none; padding: 0; color: inherit; }

        .op { background: var(--card); border: 1px solid var(--line); border-radius: 14px; margin-bottom: 22px; overflow: hidden; scroll-margin-top: 16px; }
        .op-head { display: flex; align-items: center; gap: 12px; padding: 16px 22px; cursor: pointer; }
        .op-head:hover { background: #fcfdfe; }
        .method { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #fff; padding: 4px 9px; border-radius: 6px; flex: 0 0 auto; }
        .method.get { background: var(--get); }
        .method.post { background: var(--post); }
        .method.patch { background: var(--patch); }
        .method.delete { background: var(--delete); }
        .op-path { font-size: 14px; font-weight: 600; }
        .op-path .base { color: var(--muted); font-weight: 400; }
        .op-summary { color: var(--muted); font-size: 13px; margin-left: auto; text-align: right; }
        .lock { font-size: 12px; color: var(--orange); }

        .op-body { display: none; padding: 4px 22px 22px; border-top: 1px solid var(--line); }
        .op.open .op-body { display: block; }
        .op-desc { margin: 14px 0; color: #334155; }

        h4.sec { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin: 22px 0 8px; }
        table.params { width: 100%; border-collapse: collapse; font-size: 13px; }
        table.params th { text-align: left; color: var(--muted); font-weight: 600; padding: 6px 10px; border-bottom: 1px solid var(--line); font-size: 12px; }
        table.params td { padding: 7px 10px; border-bottom: 1px solid var(--line); vertical-align: top; }
        table.params td.name { font-family: ui-monospace, monospace; font-weight: 600; }
        .req-tag { color: var(--delete); font-size: 11px; font-weight: 700; margin-left: 6px; }
        .pill { font-size: 11px; background: #eef2f6; color: #475569; padding: 1px 7px; border-radius: 20px; }

        .resp-row { display: flex; gap: 12px; align-items: baseline; padding: 7px 0; border-bottom: 1px solid var(--line); font-size: 13px; }
        .status { font-family: ui-monospace, monospace; font-weight: 700; }
        .status.ok { color: var(--post); }
        .status.err { color: var(--delete); }

        .schema { font-size: 13px; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
        .schema .prop { display: grid; grid-template-columns: minmax(120px, 1fr) auto; gap: 4px 12px; padding: 7px 12px; border-bottom: 1px solid var(--line); }
        .schema .prop:last-child { border-bottom: none; }
        .schema .prop .pn { font-family: ui-monospace, monospace; font-weight: 600; }
        .schema .prop .pt { color: var(--teal); font-size: 12px; text-align: right; }
        .schema .prop .pd { grid-column: 1 / -1; color: var(--muted); font-size: 12px; }
        .schema .nested { padding-left: 12px; border-left: 2px solid var(--line); margin: 4px 0 4px 12px; }

        pre.code { background: var(--code-bg); color: var(--code-ink); padding: 14px 16px; border-radius: 10px; overflow-x: auto; font-size: 12.5px; margin: 8px 0 0; }

        .tryit { margin-top: 18px; border: 1px dashed var(--line); border-radius: 12px; padding: 16px; background: #fcfdfe; }
        .tryit h4 { margin: 0 0 12px; font-size: 13px; }
        .field { margin-bottom: 10px; }
        .field label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 3px; }
        .field label .k { font-family: ui-monospace, monospace; color: var(--ink); }
        .field input, .field textarea, .field select {
            width: 100%; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px;
            font-size: 13px; font-family: inherit; background: #fff; color: var(--ink);
        }
        .field textarea { font-family: ui-monospace, monospace; min-height: 88px; resize: vertical; }
        .btn { background: var(--orange); color: #fff; border: none; padding: 9px 18px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; }
        .btn:hover { filter: brightness(0.95); }
        .btn.ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); }
        .try-out { margin-top: 12px; display: none; }
        .try-out.show { display: block; }
        .try-status { font-family: ui-monospace, monospace; font-weight: 700; margin-bottom: 6px; }

        .tokenbar { position: sticky; top: 0; z-index: 5; background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 12px 16px; margin-bottom: 26px; display: flex; align-items: center; gap: 12px; }
        .tokenbar label { font-size: 12px; color: var(--muted); flex: 0 0 auto; }
        .tokenbar input { flex: 1 1 auto; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; font-family: ui-monospace, monospace; font-size: 12px; }
        .tokenbar .hint { font-size: 11px; color: var(--muted); }

        .loading, .error-box { padding: 40px; text-align: center; color: var(--muted); }
        .error-box { color: var(--delete); }

        @media (max-width: 860px) {
            .sidebar { display: none; }
            .content { padding: 22px 18px 100px; }
        }
    </style>

    <div class="layout">
        <aside class="sidebar">
            <div class="brand">
                <span class="dot"></span>
                <div><h1>API Kampung Biatan Ilir</h1><small>Dokumentasi</small></div>
            </div>
            <span class="ver" id="version"></span>
            <nav id="nav"></nav>
        </aside>
        <main class="content">
            <div id="app"><div class="loading">Memuat dokumentasi…</div></div>
        </main>
    </div>

    <script>
    (function () {
        "use strict";
        const SPEC_URL = window.API_DOCS_SPEC_URL || "/api/openapi.json";
        let spec = null, serverBase = "";

        const el = (tag, attrs, children) => {
            const n = document.createElement(tag);
            if (attrs) for (const k in attrs) {
                if (k === "class") n.className = attrs[k];
                else if (k === "html") n.innerHTML = attrs[k];
                else if (k === "text") n.textContent = attrs[k];
                else n.setAttribute(k, attrs[k]);
            }
            (children || []).forEach(c => c && n.appendChild(typeof c === "string" ? document.createTextNode(c) : c));
            return n;
        };
        const esc = s => String(s).replace(/[&<>]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;" }[c]));

        const resolve = ref => {
            if (!ref || !ref.$ref) return ref;
            const parts = ref.$ref.replace(/^#\//, "").split("/");
            let node = spec;
            for (const p of parts) node = node[p];
            return node;
        };

        // minimal markdown to html, just enough for the intro description.
        function md(src) {
            const lines = src.split("\n");
            let out = "", inCode = false, inList = false;
            const inline = t => esc(t)
                .replace(/`([^`]+)`/g, "<code>$1</code>")
                .replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
            for (let raw of lines) {
                if (raw.trim().startsWith("```")) {
                    if (inList) { out += "</ul>"; inList = false; }
                    inCode = !inCode; out += inCode ? "<pre><code>" : "</code></pre>"; continue;
                }
                if (inCode) { out += esc(raw) + "\n"; continue; }
                const h = raw.match(/^(#{1,4})\s+(.*)/);
                if (h) { if (inList) { out += "</ul>"; inList = false; } out += `<h3>${inline(h[2])}</h3>`; continue; }
                const li = raw.match(/^\s*-\s+(.*)/);
                if (li) { if (!inList) { out += "<ul>"; inList = true; } out += `<li>${inline(li[1])}</li>`; continue; }
                if (raw.trim() === "") { if (inList) { out += "</ul>"; inList = false; } continue; }
                out += `<p>${inline(raw.trim())}</p>`;
            }
            if (inList) out += "</ul>";
            if (inCode) out += "</code></pre>";
            return out;
        }

        function typeLabel(s) {
            if (!s) return "";
            if (s.$ref) { const r = resolve(s); return refName(s.$ref) + (r && r.type === "object" ? " {}" : ""); }
            if (s.oneOf) return s.oneOf.map(typeLabel).join(" | ");
            if (s.allOf) return "object";
            if (s.type === "array") return "array<" + typeLabel(s.items) + ">";
            let t = s.type || "any";
            if (s.enum) t = "enum";
            if (s.format) t += " (" + s.format + ")";
            if (s.nullable) t += "?";
            return t;
        }
        const refName = ref => ref.split("/").pop();

        function renderSchema(schema, depth) {
            depth = depth || 0;
            schema = resolve(schema);
            if (!schema) return el("div");
            if (schema.allOf) {
                const merged = { type: "object", properties: {}, required: [] };
                schema.allOf.forEach(part => {
                    const p = resolve(part);
                    Object.assign(merged.properties, p.properties || {});
                    (p.required || []).forEach(r => merged.required.push(r));
                });
                schema = merged;
            }
            if (schema.type === "array") schema = resolve(schema.items) || {};
            const box = el("div", { class: "schema" });
            const props = schema.properties || {};
            const required = schema.required || [];
            if (Object.keys(props).length === 0) {
                box.appendChild(el("div", { class: "prop" }, [el("span", { class: "pd", text: typeLabel(schema) || "objek bebas" })]));
                return box;
            }
            for (const name in props) {
                const p = props[name];
                const row = el("div", { class: "prop" });
                row.appendChild(el("span", { class: "pn" }, [name, required.includes(name) ? el("span", { class: "req-tag", text: "wajib" }) : null]));
                row.appendChild(el("span", { class: "pt", text: typeLabel(p) }));
                const desc = (resolve(p) || p).description || p.description;
                if (desc) row.appendChild(el("span", { class: "pd", text: desc }));
                box.appendChild(row);
                const rp = resolve(p);
                const child = rp && (rp.type === "object" && rp.properties) ? rp
                    : (rp && rp.type === "array" ? resolve(rp.items) : null);
                if (depth < 2 && child && child.properties) {
                    const nested = el("div", { class: "nested" });
                    nested.appendChild(renderSchema(child, depth + 1));
                    box.appendChild(nested);
                }
            }
            return box;
        }

        function exampleFor(mediaObj) {
            if (!mediaObj) return null;
            if (mediaObj.example) return mediaObj.example;
            const s = resolve(mediaObj.schema);
            if (s && s.example) return s.example;
            return null;
        }

        const OP_ORDER = ["get", "post", "patch", "put", "delete"];
        let opCounter = 0;

        function buildOperations() {
            const ops = [];
            for (const path in spec.paths) {
                const item = spec.paths[path];
                OP_ORDER.forEach(method => {
                    if (item[method]) ops.push({ path, method, op: item[method], id: "op-" + (++opCounter) });
                });
            }
            return ops;
        }

        function renderNav(ops) {
            const nav = document.getElementById("nav");
            (spec.tags || []).forEach(tag => {
                const group = ops.filter(o => (o.op.tags || []).includes(tag.name));
                if (!group.length) return;
                const g = el("div", { class: "nav-group" }, [el("h2", { text: tag.name })]);
                group.forEach(o => {
                    const a = el("a", { class: "nav-op", href: "#" + o.id }, [
                        el("span", { class: "m", text: o.method, style: "color:var(--" + o.method + ")" }),
                        el("span", { class: "s", text: o.op.summary || o.path }),
                    ]);
                    g.appendChild(a);
                });
                nav.appendChild(g);
            });
        }

        function paramsTable(params) {
            const tbl = el("table", { class: "params" });
            tbl.appendChild(el("tr", null, [
                el("th", { text: "Nama" }), el("th", { text: "Di" }), el("th", { text: "Tipe" }), el("th", { text: "Keterangan" }),
            ]));
            params.forEach(raw => {
                const p = resolve(raw);
                tbl.appendChild(el("tr", null, [
                    el("td", { class: "name" }, [p.name, p.required ? el("span", { class: "req-tag", text: "wajib" }) : null]),
                    el("td", null, [el("span", { class: "pill", text: p.in })]),
                    el("td", { text: typeLabel(p.schema) }),
                    el("td", { text: p.description || "" }),
                ]));
            });
            return tbl;
        }

        function renderOperation(o) {
            const secured = !(o.op.security && o.op.security.length === 0);
            const section = el("section", { class: "op", id: o.id });

            const head = el("div", { class: "op-head" }, [
                el("span", { class: "method " + o.method, text: o.method }),
                el("span", { class: "op-path", html: '<span class="base">/api</span>' + esc(o.path) }),
                el("span", { class: "op-summary" }, [
                    o.op.summary || "",
                    secured ? el("span", { class: "lock", text: " 🔒" }) : null,
                ]),
            ]);
            head.addEventListener("click", () => section.classList.toggle("open"));
            section.appendChild(head);

            const body = el("div", { class: "op-body" });
            if (o.op.description) body.appendChild(el("p", { class: "op-desc", text: o.op.description }));
            body.appendChild(el("p", { class: "op-desc" }, [
                secured
                    ? el("span", { text: "🔒 Memerlukan token Bearer." })
                    : el("span", { text: "🌐 Publik — tanpa autentikasi." }),
            ]));

            const params = (o.op.parameters || []);
            if (params.length) {
                body.appendChild(el("h4", { class: "sec", text: "Parameter" }));
                body.appendChild(paramsTable(params));
            }

            if (o.op.requestBody) {
                body.appendChild(el("h4", { class: "sec", text: "Badan permintaan" }));
                const content = o.op.requestBody.content || {};
                const mime = Object.keys(content)[0];
                body.appendChild(el("p", { class: "pill", text: mime }));
                if (content[mime].schema) body.appendChild(renderSchema(content[mime].schema, 0));
                const ex = exampleFor(content[mime]);
                if (ex) body.appendChild(el("pre", { class: "code", text: JSON.stringify(ex, null, 2) }));
            }

            body.appendChild(el("h4", { class: "sec", text: "Respons" }));
            for (const code in o.op.responses) {
                const resp = resolve(o.op.responses[code]);
                const ok = code.startsWith("2");
                const row = el("div", { class: "resp-row" }, [
                    el("span", { class: "status " + (ok ? "ok" : "err"), text: code }),
                    el("span", { text: resp.description || "" }),
                ]);
                body.appendChild(row);
                const content = resp.content && resp.content["application/json"];
                if (content && ok) {
                    if (content.schema) body.appendChild(renderSchema(content.schema, 0));
                    const ex = exampleFor(content);
                    if (ex) body.appendChild(el("pre", { class: "code", text: JSON.stringify(ex, null, 2) }));
                }
            }

            body.appendChild(renderTryIt(o, secured));
            section.appendChild(body);
            return section;
        }

        function renderTryIt(o, secured) {
            const wrap = el("div", { class: "tryit" }, [el("h4", { text: "Coba langsung" })]);
            const pathParams = (o.op.parameters || []).map(resolve).filter(p => p.in === "path");
            const queryParams = (o.op.parameters || []).map(resolve).filter(p => p.in === "query");
            const inputs = {};

            pathParams.forEach(p => {
                const f = el("div", { class: "field" });
                f.appendChild(el("label", { html: 'Path <span class="k">{' + esc(p.name) + '}</span>' }));
                const i = el("input", { placeholder: p.description || p.name });
                inputs["path:" + p.name] = i; f.appendChild(i); wrap.appendChild(f);
            });
            queryParams.forEach(p => {
                const f = el("div", { class: "field" });
                f.appendChild(el("label", { html: 'Query <span class="k">' + esc(p.name) + '</span>' }));
                const i = el("input", { placeholder: p.description || "" });
                inputs["query:" + p.name] = i; f.appendChild(i); wrap.appendChild(f);
            });

            let bodyInput = null, fileInput = null, reqId = null;
            if (o.op.requestBody) {
                const content = o.op.requestBody.content || {};
                if (content["multipart/form-data"]) {
                    const f1 = el("div", { class: "field" });
                    f1.appendChild(el("label", { text: "file" }));
                    fileInput = el("input", { type: "file" }); f1.appendChild(fileInput); wrap.appendChild(f1);
                    const f2 = el("div", { class: "field" });
                    f2.appendChild(el("label", { html: '<span class="k">requirement_id</span>' }));
                    reqId = el("input", { placeholder: "mis. 1" }); f2.appendChild(reqId); wrap.appendChild(f2);
                } else {
                    const mime = Object.keys(content)[0];
                    const ex = exampleFor(content[mime]);
                    const f = el("div", { class: "field" });
                    f.appendChild(el("label", { text: "Badan JSON" }));
                    bodyInput = el("textarea", { spellcheck: "false" });
                    bodyInput.value = ex ? JSON.stringify(ex, null, 2) : "{\n\n}";
                    f.appendChild(bodyInput); wrap.appendChild(f);
                }
            }

            const out = el("div", { class: "try-out" });
            const btn = el("button", { class: "btn", text: "Kirim permintaan" });
            btn.addEventListener("click", () => execute(o, inputs, bodyInput, fileInput, reqId, secured, out, btn));
            wrap.appendChild(el("div", null, [btn]));
            wrap.appendChild(out);
            return wrap;
        }

        async function execute(o, inputs, bodyInput, fileInput, reqId, secured, out, btn) {
            let url = serverBase + o.path;
            (o.op.parameters || []).map(resolve).filter(p => p.in === "path").forEach(p => {
                const v = inputs["path:" + p.name].value.trim();
                url = url.replace("{" + p.name + "}", encodeURIComponent(v));
            });
            const qs = [];
            (o.op.parameters || []).map(resolve).filter(p => p.in === "query").forEach(p => {
                const v = inputs["query:" + p.name].value.trim();
                if (v) qs.push(encodeURIComponent(p.name) + "=" + encodeURIComponent(v));
            });
            if (qs.length) url += "?" + qs.join("&");

            const opts = { method: o.method.toUpperCase(), headers: { "Accept": "application/json" } };
            const token = document.getElementById("token").value.trim();
            if (secured && token) opts.headers["Authorization"] = "Bearer " + token;

            if (fileInput) {
                const fd = new FormData();
                if (fileInput.files[0]) fd.append("file", fileInput.files[0]);
                if (reqId && reqId.value) fd.append("requirement_id", reqId.value);
                opts.body = fd;
            } else if (bodyInput) {
                opts.headers["Content-Type"] = "application/json";
                opts.body = bodyInput.value;
            }

            btn.disabled = true; btn.textContent = "Mengirim…";
            out.className = "try-out show";
            out.innerHTML = "";
            try {
                const res = await fetch(url, opts);
                const ok = res.ok;
                const ct = res.headers.get("content-type") || "";
                let shown;
                if (ct.includes("application/json")) shown = JSON.stringify(await res.json(), null, 2);
                else shown = "(" + (res.headers.get("content-length") || "?") + " bytes, " + (ct || "binary") + ")";
                out.appendChild(el("div", { class: "try-status " + (ok ? "ok" : "err") }, [
                    el("span", { class: "status " + (ok ? "ok" : "err"), text: res.status + " " + res.statusText }),
                    el("span", { text: "  ·  " + o.method.toUpperCase() + " " + url }),
                ]));
                out.appendChild(el("pre", { class: "code", text: shown }));
            } catch (e) {
                out.appendChild(el("div", { class: "try-status err", text: "Gagal: " + e.message }));
                out.appendChild(el("p", { class: "op-desc", text: "Periksa URL, token, atau apakah server dapat dijangkau." }));
            } finally {
                btn.disabled = false; btn.textContent = "Kirim permintaan";
            }
        }

        function renderTokenBar(app) {
            const bar = el("div", { class: "tokenbar" }, [
                el("label", { text: "Bearer token" }),
                (() => {
                    const i = el("input", { id: "token", placeholder: "Tempel token dari POST /v1/auth/token" });
                    i.value = localStorage.getItem("apiDocsToken") || "";
                    i.addEventListener("input", () => localStorage.setItem("apiDocsToken", i.value));
                    return i;
                })(),
                el("span", { class: "hint", text: "disimpan lokal di peramban ini" }),
            ]);
            app.appendChild(bar);
        }

        function render() {
            serverBase = (spec.servers && spec.servers[0] && spec.servers[0].url) || "/api";
            document.getElementById("version").innerHTML = "Versi <b>" + esc(spec.info.version) + "</b> · OpenAPI " + esc(spec.openapi);

            const app = document.getElementById("app");
            app.innerHTML = "";

            const intro = el("div", { class: "intro" }, [
                el("h1", { text: spec.info.title }),
                el("p", { class: "lede", text: spec.info.summary || "" }),
                el("div", { class: "md", html: md(spec.info.description || "") }),
            ]);
            app.appendChild(intro);

            renderTokenBar(app);

            const ops = buildOperations();
            renderNav(ops);
            (spec.tags || []).forEach(tag => {
                const group = ops.filter(o => (o.op.tags || []).includes(tag.name));
                if (!group.length) return;
                app.appendChild(el("h4", { class: "sec", text: tag.name, style: "font-size:14px;color:var(--ink);margin-top:34px" }));
                group.forEach(o => app.appendChild(renderOperation(o)));
            });

            if (location.hash) {
                const target = document.getElementById(location.hash.slice(1));
                if (target) { target.classList.add("open"); target.scrollIntoView(); }
            }
        }

        fetch(SPEC_URL, { headers: { "Accept": "application/json" } })
            .then(r => { if (!r.ok) throw new Error("HTTP " + r.status); return r.json(); })
            .then(data => { spec = data; render(); })
            .catch(e => {
                document.getElementById("app").innerHTML =
                    '<div class="error-box">Gagal memuat spesifikasi API (' + esc(e.message) + ').</div>';
            });
    })();
    </script>
    @endverbatim
</body>
</html>
