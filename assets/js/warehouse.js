/**
 * Meridian SIWMS - Warehouse 2D SVG Floor Plan, 3D Three.js Visualisation,
 * Locations CRUD & QR Scanner Controller (100% live MySQL-backed).
 */

(function () {
    "use strict";

    let whData = { warehouse: null, zones: [], locations: [] };
    let threeInited = false;
    let threeScene = null, threeCamera = null, threeRenderer = null, threeMeshes = [];
    let cameraState = { theta: 0.72, phi: 0.92, radius: 52, targetX: 0, targetZ: 0 };
    let qrScanner = null;
    const canManage = document.querySelector("[data-can-manage]")?.getAttribute("data-can-manage") === "1";

    function locStatusColor(loc) {
        if (loc.status === "Blocked" || loc.status === "Maintenance" || Number(loc.hold_qty) > 0) return "#DC2626";
        const pct = Number(loc.storage_capacity) > 0 ? (Number(loc.current_utilisation) / Number(loc.storage_capacity)) * 100 : 0;
        if (pct >= 100) return "#DC2626";
        if (pct >= 80) return "#D97706";
        if (pct > 0) return "#484AE0";
        return "#059669";
    }

    async function loadWarehouse() {
        try {
            const res = await SiwmsApp.api("api/warehouse/index.php");
            whData = res.data;

            const zoneOpts = whData.zones.map((z) => `<option value="${z.zone_id}">${SiwmsApp.escapeHtml(z.zone_name + " (" + z.zone_code + ")")}</option>`).join("");
            document.getElementById("lf-zone").innerHTML = zoneOpts;
            document.getElementById("loc-zone-filter").innerHTML = '<option value="">All 10 Operational Zones</option>' + zoneOpts;
            document.getElementById("wh-3d-zone-focus").innerHTML = '<option value="">All Zones (Overview)</option>' + zoneOpts;

            render2DFloorPlan();
            renderLocationsTable();
            renderQrLabels();
        } catch (err) {
            SiwmsApp.notify("error", "Warehouse error", err.message);
        }
    }

    function render2DFloorPlan() {
        const container = document.getElementById("wh-2d-container");
        if (!container) return;
        const locsByZone = {};
        whData.locations.forEach((l) => {
            (locsByZone[l.zone_id] = locsByZone[l.zone_id] || []).push(l);
        });

        const svgZones = whData.zones.map((z) => {
            const zLocs = locsByZone[z.zone_id] || [];
            const pct = Number(z.total_capacity) > 0 ? Math.round((Number(z.total_utilisation) / Number(z.total_capacity)) * 100) : 0;
            const cols = Math.max(1, Math.min(3, Math.ceil(Math.sqrt(zLocs.length))));
            const binW = Math.floor((z.map_w - 20 - (cols - 1) * 6) / cols);
            const rows = Math.max(1, Math.ceil(zLocs.length / cols));
            const binH = Math.min(28, Math.floor((z.map_h - 46 - (rows - 1) * 5) / rows));

            const binsSvg = zLocs.map((loc, idx) => {
                const col = idx % cols;
                const row = Math.floor(idx / cols);
                const bx = Number(z.map_x) + 10 + col * (binW + 6);
                const by = Number(z.map_y) + 38 + row * (binH + 5);
                const fill = locStatusColor(loc);
                return `
                    <g class="svg-bin" data-loc-id="${loc.location_id}" style="cursor:pointer">
                        <rect x="${bx}" y="${by}" width="${binW}" height="${binH}" rx="5" fill="${fill}" fill-opacity="0.16" stroke="${fill}" stroke-width="1.4" />
                        <text x="${bx + 6}" y="${by + Math.floor(binH / 2) + 4}" font-size="9.5" font-weight="600" fill="#1E293B">${SiwmsApp.escapeHtml(loc.location_code.slice(0, 14))}</text>
                    </g>
                `;
            }).join("");

            return `
                <g class="svg-zone" data-zone-id="${z.zone_id}" style="cursor:pointer">
                    <rect x="${z.map_x}" y="${z.map_y}" width="${z.map_w}" height="${z.map_h}" rx="12" fill="#FFFFFF" stroke="${z.color_hex}" stroke-width="1.6" />
                    <rect x="${z.map_x}" y="${z.map_y}" width="${z.map_w}" height="28" rx="12" fill="${z.color_hex}" fill-opacity="0.12" />
                    <text x="${Number(z.map_x) + 10}" y="${Number(z.map_y) + 18}" font-size="11" font-weight="700" fill="#0F172A">${SiwmsApp.escapeHtml(z.zone_name)}</text>
                    <text x="${Number(z.map_x) + Number(z.map_w) - 10}" y="${Number(z.map_y) + 18}" font-size="10" font-weight="600" text-anchor="end" fill="${z.color_hex}">${pct}%</text>
                    ${binsSvg}
                </g>
            `;
        }).join("");

        container.innerHTML = `<svg viewBox="0 0 940 505" style="width:100%;height:auto;display:block;background:#F8FAFC">${svgZones}</svg>`;

        container.querySelectorAll(".svg-bin").forEach((el) => {
            el.addEventListener("click", (e) => {
                e.stopPropagation();
                inspectLocation(Number(el.getAttribute("data-loc-id")), "wh-inspector-body");
            });
        });

        container.querySelectorAll(".svg-zone").forEach((el) => {
            el.addEventListener("click", () => {
                const zid = Number(el.getAttribute("data-zone-id"));
                inspectZone(zid);
            });
        });
    }

    function inspectZone(zoneId) {
        const z = whData.zones.find((x) => Number(x.zone_id) === zoneId);
        if (!z) return;
        const zLocs = whData.locations.filter((l) => Number(l.zone_id) === zoneId);
        const pct = Number(z.total_capacity) > 0 ? ((Number(z.total_utilisation) / Number(z.total_capacity)) * 100).toFixed(1) : "0.0";
        document.getElementById("inspector-title").textContent = z.zone_name;
        document.getElementById("inspector-sub").textContent = `Code: ${z.zone_code} · ${z.location_count} locations · ${pct}% utilised`;
        document.getElementById("wh-inspector-body").innerHTML = `
            <p class="text-xs text-secondary">${SiwmsApp.escapeHtml(z.description || "")}</p>
            <div class="siwms-progress"><div class="siwms-progress__bar" style="width:${Math.min(100, Number(pct))}%"></div></div>
            <div class="flex flex-col gap-2 mt-2">
                ${zLocs.map((l) => `
                    <button type="button" class="dash-btn" style="justify-content:space-between" data-inspect-loc="${l.location_id}">
                        <span class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(l.location_code)}</span>
                        <span class="text-xs dash-tabular">${SiwmsApp.formatQty(l.current_utilisation)} / ${SiwmsApp.formatQty(l.storage_capacity)} · ${SiwmsApp.escapeHtml(l.status)}</span>
                    </button>
                `).join("")}
            </div>
        `;
    }

    async function inspectLocation(idOrCode, targetElId, isCode = false) {
        const target = document.getElementById(targetElId);
        if (!target) return;
        target.innerHTML = '<p class="text-muted text-sm">Loading live location stock...</p>';
        try {
            const param = isCode ? "location_code=" + encodeURIComponent(idOrCode) : "location_id=" + idOrCode;
            const res = await SiwmsApp.api("api/warehouse/index.php?" + param);
            const { location: l, products, transactions } = res.data;
            const pct = Number(l.storage_capacity) > 0 ? ((Number(l.current_utilisation) / Number(l.storage_capacity)) * 100).toFixed(1) : "0.0";

            if (targetElId === "wh-inspector-body") {
                document.getElementById("inspector-title").textContent = l.location_code;
                document.getElementById("inspector-sub").textContent = l.zone_name + " (" + l.zone_code + ")";
            }

            target.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="font-semibold dash-tabular">${SiwmsApp.escapeHtml(l.location_code)}</div>
                        <div class="text-xs text-muted">${SiwmsApp.escapeHtml(l.zone_name)} &middot; Aisle ${SiwmsApp.escapeHtml(l.aisle)} / Rack ${SiwmsApp.escapeHtml(l.rack)} / Shelf ${SiwmsApp.escapeHtml(l.shelf)} / Bin ${SiwmsApp.escapeHtml(l.bin)}</div>
                    </div>
                    ${SiwmsApp.statusBadge(l.status)}
                </div>
                <div class="text-xs dash-tabular">Capacity Utilisation: <strong>${SiwmsApp.formatQty(l.current_utilisation)} / ${SiwmsApp.formatQty(l.storage_capacity)} (${pct}%)</strong></div>
                <div class="siwms-progress"><div class="siwms-progress__bar ${Number(pct) >= 90 ? "siwms-progress__bar--danger" : (Number(pct) >= 75 ? "siwms-progress__bar--warn" : "")}" style="width:${Math.min(100, Number(pct))}%"></div></div>
                <h4 class="text-xs font-semibold mt-2">Stored Products (${products.length})</h4>
                ${products.length ? products.map((p) => `
                    <div class="flex justify-between text-xs" style="padding:6px 0;border-bottom:1px solid var(--dash-border)">
                        <span><strong>${SiwmsApp.escapeHtml(p.product_name)}</strong> (${SiwmsApp.escapeHtml(p.sku)})</span>
                        <span class="dash-tabular">Avail: <strong>${SiwmsApp.formatQty(p.available_qty)}</strong> / On Hand: ${SiwmsApp.formatQty(p.quantity_on_hand)}</span>
                    </div>
                `).join("") : '<p class="text-xs text-muted">Bin is currently empty.</p>'}
                <h4 class="text-xs font-semibold mt-2">Recent Movements</h4>
                ${transactions.length ? transactions.slice(0, 5).map((t) => `
                    <div class="flex justify-between text-xs text-secondary" style="padding:4px 0">
                        <span>${SiwmsApp.escapeHtml(t.transaction_type)} · ${SiwmsApp.escapeHtml(t.sku)}</span>
                        <span class="dash-tabular">${SiwmsApp.formatQty(t.quantity)} (${SiwmsApp.escapeHtml((t.occurred_at || "").slice(0, 10))})</span>
                    </div>
                `).join("") : '<p class="text-xs text-muted">No recent movements.</p>'}
            `;
        } catch (err) {
            target.innerHTML = `<p class="text-error text-sm">${SiwmsApp.escapeHtml(err.message)}</p>`;
        }
    }

    function renderLocationsTable() {
        const search = (document.getElementById("loc-search")?.value || "").trim().toLowerCase();
        const zoneFilter = document.getElementById("loc-zone-filter")?.value || "";
        const rows = whData.locations.filter((l) => {
            if (zoneFilter && String(l.zone_id) !== zoneFilter) return false;
            if (search && !(l.location_code.toLowerCase().includes(search) || l.zone_name.toLowerCase().includes(search))) return false;
            return true;
        });

        document.getElementById("locs-tbody").innerHTML = rows.map((l) => {
            const pct = Number(l.storage_capacity) > 0 ? Math.min(100, Math.round((Number(l.current_utilisation) / Number(l.storage_capacity)) * 100)) : 0;
            return `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(l.location_code)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(l.zone_name)}</strong> <span class="text-xs text-muted">(${SiwmsApp.escapeHtml(l.zone_code)})</span></td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml([l.aisle, l.rack, l.shelf, l.bin].filter(Boolean).join(" · "))}</td>
                    <td>${SiwmsApp.escapeHtml(l.location_type)}</td>
                    <td style="min-width:140px">
                        <div class="text-xs dash-tabular">${SiwmsApp.formatQty(l.current_utilisation)} / ${SiwmsApp.formatQty(l.storage_capacity)} (${pct}%)</div>
                        <div class="siwms-progress mt-2"><div class="siwms-progress__bar ${pct >= 90 ? "siwms-progress__bar--danger" : (pct >= 75 ? "siwms-progress__bar--warn" : "")}" style="width:${pct}%"></div></div>
                    </td>
                    <td>${SiwmsApp.statusBadge(l.status)}</td>
                    <td class="is-right">
                        <div class="inline-flex gap-2">
                            <a class="dash-btn dash-btn--sm" href="${SiwmsApp.url("api/warehouse/qr.php?download=1&code=" + encodeURIComponent(l.location_code))}">QR SVG</a>
                            ${canManage ? `<button type="button" class="dash-btn dash-btn--sm" data-edit-loc="${l.location_id}">Edit</button>` : ""}
                        </div>
                    </td>
                </tr>
            `;
        }).join("");
    }

    function renderQrLabels() {
        const grid = document.getElementById("qr-labels-grid");
        if (!grid) return;
        grid.innerHTML = whData.locations.map((l) => `
            <article class="siwms-qr-card">
                <div class="text-xs font-semibold text-secondary">${SiwmsApp.escapeHtml(l.zone_name)}</div>
                <img src="${SiwmsApp.url("api/warehouse/qr.php?size=160&code=" + encodeURIComponent(l.location_code))}" alt="QR ${SiwmsApp.escapeHtml(l.location_code)}" width="144" height="144" loading="lazy">
                <div class="font-semibold dash-tabular">${SiwmsApp.escapeHtml(l.location_code)}</div>
                <div class="text-xs text-muted">${SiwmsApp.escapeHtml(l.location_type)} · Cap: ${SiwmsApp.formatQty(l.storage_capacity)}</div>
                <div class="flex gap-2 no-print">
                    <button type="button" class="dash-btn dash-btn--sm" data-qr-inspect="${SiwmsApp.escapeHtml(l.location_code)}">Inspect</button>
                    <a class="dash-btn dash-btn--sm" href="${SiwmsApp.url("api/warehouse/qr.php?download=1&code=" + encodeURIComponent(l.location_code))}">Download</a>
                </div>
            </article>
        `).join("");
    }

    function createTextSprite(primaryText, secondaryText, accentHex, variant = "bin") {
        const isZone = variant === "zone";
        const canvas = document.createElement("canvas");
        const ctx = canvas.getContext("2d");
        const scale = 2;
        const padX = isZone ? 22 : 16;
        const padY = isZone ? 14 : 10;
        const dotR = isZone ? 7 : 5;
        const fontMain = isZone
            ? '700 26px "Plus Jakarta Sans", -apple-system, sans-serif'
            : '700 20px "Plus Jakarta Sans", -apple-system, sans-serif';
        const fontSub = isZone
            ? '600 19px "Plus Jakarta Sans", -apple-system, sans-serif'
            : '600 16px "Plus Jakarta Sans", -apple-system, sans-serif';

        ctx.font = fontMain;
        const mainW = ctx.measureText(primaryText).width;
        ctx.font = fontSub;
        const subW = secondaryText ? ctx.measureText(secondaryText).width : 0;

        const textW = Math.max(mainW, subW);
        const w = Math.ceil(padX * 2 + dotR * 2 + 12 + textW);
        const h = Math.ceil(padY * 2 + (isZone ? 28 : 22) + (secondaryText ? (isZone ? 24 : 20) : 0));
        canvas.width = w * scale;
        canvas.height = h * scale;
        ctx.scale(scale, scale);

        const r = isZone ? 16 : 12;
        ctx.beginPath();
        ctx.moveTo(r, 0);
        ctx.lineTo(w - r, 0);
        ctx.quadraticCurveTo(w, 0, w, r);
        ctx.lineTo(w, h - r);
        ctx.quadraticCurveTo(w, h, w - r, h);
        ctx.lineTo(r, h);
        ctx.quadraticCurveTo(0, h, 0, h - r);
        ctx.lineTo(0, r);
        ctx.quadraticCurveTo(0, 0, r, 0);
        ctx.closePath();

        ctx.fillStyle = isZone ? "rgba(23, 30, 46, 0.92)" : "rgba(255, 255, 255, 0.95)";
        ctx.fill();
        ctx.lineWidth = isZone ? 2.5 : 2;
        ctx.strokeStyle = accentHex || (isZone ? "#64748B" : "#CBD5E1");
        ctx.stroke();

        // Colour accent indicator dot
        ctx.beginPath();
        ctx.arc(padX + dotR, padY + (isZone ? 14 : 11), dotR, 0, Math.PI * 2);
        ctx.fillStyle = accentHex || "#484AE0";
        ctx.fill();

        const tx = padX + dotR * 2 + 10;
        ctx.textBaseline = "top";
        ctx.font = fontMain;
        ctx.fillStyle = isZone ? "#F8FAFC" : "#0F172A";
        ctx.fillText(primaryText, tx, padY);

        if (secondaryText) {
            ctx.font = fontSub;
            ctx.fillStyle = isZone ? "#CBD5E1" : "#475569";
            ctx.fillText(secondaryText, tx, padY + (isZone ? 30 : 23));
        }

        const texture = new THREE.CanvasTexture(canvas);
        texture.minFilter = THREE.LinearFilter;
        texture.magFilter = THREE.LinearFilter;
        texture.needsUpdate = true;

        const mat = new THREE.SpriteMaterial({ map: texture, transparent: true, depthTest: false });
        const sprite = new THREE.Sprite(mat);
        const worldScale = isZone ? 0.023 : 0.0145;
        sprite.scale.set(w * worldScale, h * worldScale, 1);
        sprite.renderOrder = isZone ? 20 : 10;
        return sprite;
    }

    function init3DWarehouse() {
        const host = document.getElementById("wh-3d-canvas");
        if (!host || typeof THREE === "undefined") return;
        if (threeInited) {
            threeCamera.aspect = host.clientWidth / host.clientHeight;
            threeCamera.updateProjectionMatrix();
            threeRenderer.setSize(host.clientWidth, host.clientHeight);
            return;
        }
        threeInited = true;

        threeScene = new THREE.Scene();
        threeScene.background = new THREE.Color(0xf4f6fa);

        threeCamera = new THREE.PerspectiveCamera(45, host.clientWidth / host.clientHeight, 0.1, 300);
        threeRenderer = new THREE.WebGLRenderer({ antialias: true });
        threeRenderer.setSize(host.clientWidth, host.clientHeight);
        threeRenderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        host.innerHTML = "";
        host.appendChild(threeRenderer.domElement);

        // Floating hover tooltip overlay
        const tooltip = document.createElement("div");
        tooltip.style.cssText = "position:absolute;pointer-events:none;z-index:30;padding:8px 12px;border-radius:10px;background:#1E293B;color:#F8FAFC;font-size:12px;line-height:1.4;box-shadow:0 10px 24px rgba(15,23,42,0.28);display:none;max-width:260px;";
        host.appendChild(tooltip);

        threeScene.add(new THREE.AmbientLight(0xffffff, 0.78));
        const dir = new THREE.DirectionalLight(0xffffff, 0.68);
        dir.position.set(30, 50, 35);
        threeScene.add(dir);

        // Floor plate + subtle grid
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(68, 42),
            new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.92 })
        );
        floor.rotation.x = -Math.PI / 2;
        threeScene.add(floor);
        threeScene.add(new THREE.GridHelper(66, 33, 0xcbd5e1, 0xe2e8f0));

        const locsByZone = {};
        whData.locations.forEach((l) => (locsByZone[l.zone_id] = locsByZone[l.zone_id] || []).push(l));

        threeMeshes = [];
        const zoneLabelSprites = [];
        const binLabelSprites = [];
        let showZoneLabels = true;
        let showBinLabels = true;

        whData.zones.forEach((z) => {
            // Map 2D coordinates (0..940 x 0..505) into 3D floor (-30..30 x -18..18)
            const zx = ((Number(z.map_x) + Number(z.map_w) / 2) / 940 - 0.5) * 60;
            const zz = ((Number(z.map_y) + Number(z.map_h) / 2) / 505 - 0.5) * 34;
            const zw = (Number(z.map_w) / 940) * 58;
            const zd = (Number(z.map_h) / 505) * 32;

            const padGeo = new THREE.BoxGeometry(zw, 0.16, zd);
            const pad = new THREE.Mesh(
                padGeo,
                new THREE.MeshStandardMaterial({ color: z.color_hex, transparent: true, opacity: 0.18 })
            );
            pad.position.set(zx, 0.08, zz);
            threeScene.add(pad);

            // Crisp zone perimeter outline
            const edges = new THREE.LineSegments(
                new THREE.EdgesGeometry(padGeo),
                new THREE.LineBasicMaterial({ color: z.color_hex, transparent: true, opacity: 0.7 })
            );
            edges.position.copy(pad.position);
            threeScene.add(edges);

            // Zone floating label (Full descriptive zone name + code + live utilisation %)
            const zPct = Number(z.total_capacity) > 0
                ? Math.round((Number(z.total_utilisation) / Number(z.total_capacity)) * 100)
                : 0;
            const zSprite = createTextSprite(
                z.zone_name,
                `${z.zone_code} · ${z.location_count} bins · ${zPct}% utilised`,
                z.color_hex,
                "zone"
            );
            zSprite.position.set(zx, 6.9, zz - zd / 2 + 0.6);
            zSprite.userData = { zone_id: z.zone_id, baseX: zx, baseZ: zz };
            threeScene.add(zSprite);
            zoneLabelSprites.push(zSprite);

            const zLocs = locsByZone[z.zone_id] || [];
            const cols = Math.max(1, Math.ceil(Math.sqrt(zLocs.length)));
            zLocs.forEach((loc, idx) => {
                const col = idx % cols;
                const row = Math.floor(idx / cols);
                const rows = Math.max(1, Math.ceil(zLocs.length / cols));
                const lx = zx - zw / 2 + ((col + 0.5) / cols) * zw;
                const lz = zz - zd / 2 + ((row + 0.5) / rows) * zd;
                const pctFloat = Number(loc.storage_capacity) > 0
                    ? (Number(loc.current_utilisation) / Number(loc.storage_capacity))
                    : 0;
                const pct = Math.min(1, pctFloat);
                const pctRound = Math.round(pctFloat * 100);
                const h = 1.1 + pct * 4.2;
                const colorHex = locStatusColor(loc);

                const mesh = new THREE.Mesh(
                    new THREE.BoxGeometry(Math.min(2.6, (zw / cols) * 0.72), h, Math.min(2.2, (zd / rows) * 0.72)),
                    new THREE.MeshStandardMaterial({ color: colorHex, roughness: 0.45, metalness: 0.1 })
                );
                mesh.position.set(lx, h / 2 + 0.16, lz);
                mesh.userData = {
                    location_id: loc.location_id,
                    location_code: loc.location_code,
                    zone_id: loc.zone_id,
                    zone_name: loc.zone_name,
                    status: loc.status,
                    used: loc.current_utilisation,
                    cap: loc.storage_capacity,
                    pct: pctRound,
                    baseX: lx,
                    baseZ: lz,
                };
                threeScene.add(mesh);
                threeMeshes.push(mesh);

                // Floating bin label directly above every 3D rack/bin
                const statusTag = loc.status === "Blocked" || loc.status === "Maintenance"
                    ? loc.status
                    : `${SiwmsApp.formatQty(loc.current_utilisation)}/${SiwmsApp.formatQty(loc.storage_capacity)} (${pctRound}%)`;
                const bSprite = createTextSprite(loc.location_code, statusTag, colorHex, "bin");
                bSprite.position.set(lx, h + 1.05, lz);
                bSprite.userData = { zone_id: loc.zone_id, location_id: loc.location_id };
                threeScene.add(bSprite);
                binLabelSprites.push(bSprite);
            });
        });

        function updateCam() {
            threeCamera.position.x = cameraState.targetX + cameraState.radius * Math.sin(cameraState.phi) * Math.cos(cameraState.theta);
            threeCamera.position.y = cameraState.radius * Math.cos(cameraState.phi);
            threeCamera.position.z = cameraState.targetZ + cameraState.radius * Math.sin(cameraState.phi) * Math.sin(cameraState.theta);
            threeCamera.lookAt(cameraState.targetX, 1.5, cameraState.targetZ);
        }
        updateCam();

        let dragging = false, prevX = 0, prevY = 0, moved = 0;
        const dom = threeRenderer.domElement;
        const raycaster = new THREE.Raycaster();

        dom.addEventListener("pointerdown", (e) => { dragging = true; prevX = e.clientX; prevY = e.clientY; moved = 0; });
        window.addEventListener("pointerup", () => { dragging = false; });
        window.addEventListener("pointermove", (e) => {
            if (dragging) {
                const dx = e.clientX - prevX, dy = e.clientY - prevY;
                moved += Math.abs(dx) + Math.abs(dy);
                prevX = e.clientX; prevY = e.clientY;
                cameraState.theta += dx * 0.008;
                cameraState.phi = Math.max(0.25, Math.min(1.45, cameraState.phi - dy * 0.008));
                updateCam();
                tooltip.style.display = "none";
                return;
            }
        });

        dom.addEventListener("pointermove", (e) => {
            if (dragging) return;
            const rect = dom.getBoundingClientRect();
            const mouse = new THREE.Vector2(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
            raycaster.setFromCamera(mouse, threeCamera);
            const hits = raycaster.intersectObjects(threeMeshes);
            if (hits.length) {
                const d = hits[0].object.userData;
                dom.style.cursor = "pointer";
                tooltip.innerHTML = `
                    <div style="font-weight:700">${SiwmsApp.escapeHtml(d.location_code)}</div>
                    <div style="color:#CBD5E1;font-size:11px">${SiwmsApp.escapeHtml(d.zone_name)}</div>
                    <div style="margin-top:4px;font-variant-numeric:tabular-nums">Used: <strong>${SiwmsApp.formatQty(d.used)} / ${SiwmsApp.formatQty(d.cap)}</strong> (${d.pct}%) &middot; ${SiwmsApp.escapeHtml(d.status)}</div>
                    <div style="color:#93C5FD;font-size:11px;margin-top:2px">Click to inspect live MySQL stock</div>
                `;
                tooltip.style.left = Math.min(rect.width - 265, Math.max(10, e.clientX - rect.left + 14)) + "px";
                tooltip.style.top = Math.max(10, e.clientY - rect.top - 12) + "px";
                tooltip.style.display = "block";
            } else {
                dom.style.cursor = "grab";
                tooltip.style.display = "none";
            }
        });

        dom.addEventListener("pointerleave", () => { tooltip.style.display = "none"; });

        dom.addEventListener("wheel", (e) => {
            e.preventDefault();
            cameraState.radius = Math.max(14, Math.min(95, cameraState.radius + e.deltaY * 0.04));
            updateCam();
        }, { passive: false });

        dom.addEventListener("click", (e) => {
            if (moved > 8) return;
            const rect = dom.getBoundingClientRect();
            const mouse = new THREE.Vector2(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
            raycaster.setFromCamera(mouse, threeCamera);
            const hits = raycaster.intersectObjects(threeMeshes);
            threeMeshes.forEach((m) => m.material.emissive.setHex(0x000000));
            if (hits.length) {
                const hit = hits[0].object;
                hit.material.emissive.setHex(0x334155);
                inspectLocation(hit.userData.location_id, "wh-3d-inspector");
            }
        });

        function applyLabelVisibility(focusZoneId = 0) {
            zoneLabelSprites.forEach((s) => {
                s.visible = showZoneLabels;
                s.material.opacity = (!focusZoneId || Number(s.userData.zone_id) === focusZoneId) ? 1 : 0.25;
            });
            binLabelSprites.forEach((s) => {
                s.visible = showBinLabels;
                s.material.opacity = (!focusZoneId || Number(s.userData.zone_id) === focusZoneId) ? 1 : 0.2;
            });
        }

        document.getElementById("btn-3d-toggle-zone-labels")?.addEventListener("click", (e) => {
            showZoneLabels = !showZoneLabels;
            e.currentTarget.textContent = "Zone Labels: " + (showZoneLabels ? "ON" : "OFF");
            e.currentTarget.setAttribute("aria-pressed", String(showZoneLabels));
            e.currentTarget.classList.toggle("dash-btn--accent", showZoneLabels);
            applyLabelVisibility(Number(document.getElementById("wh-3d-zone-focus")?.value || 0));
        });

        document.getElementById("btn-3d-toggle-bin-labels")?.addEventListener("click", (e) => {
            showBinLabels = !showBinLabels;
            e.currentTarget.textContent = "Bin Labels: " + (showBinLabels ? "ON" : "OFF");
            e.currentTarget.setAttribute("aria-pressed", String(showBinLabels));
            e.currentTarget.classList.toggle("dash-btn--accent", showBinLabels);
            applyLabelVisibility(Number(document.getElementById("wh-3d-zone-focus")?.value || 0));
        });

        document.getElementById("wh-3d-zone-focus")?.addEventListener("change", (e) => {
            const zid = Number(e.target.value || 0);
            const match = threeMeshes.filter((m) => !zid || Number(m.userData.zone_id) === zid);
            threeMeshes.forEach((m) => { m.material.opacity = (!zid || Number(m.userData.zone_id) === zid) ? 1 : 0.25; m.material.transparent = true; });
            applyLabelVisibility(zid);
            if (zid && match.length) {
                const avgX = match.reduce((a, m) => a + m.userData.baseX, 0) / match.length;
                const avgZ = match.reduce((a, m) => a + m.userData.baseZ, 0) / match.length;
                cameraState.targetX = avgX;
                cameraState.targetZ = avgZ;
                cameraState.radius = 22;
                updateCam();
            } else if (!zid) {
                cameraState = { theta: 0.72, phi: 0.92, radius: 52, targetX: 0, targetZ: 0 };
                updateCam();
            }
        });

        document.getElementById("btn-3d-reset")?.addEventListener("click", () => {
            const sel = document.getElementById("wh-3d-zone-focus");
            if (sel) sel.value = "";
            cameraState = { theta: 0.72, phi: 0.92, radius: 52, targetX: 0, targetZ: 0 };
            threeMeshes.forEach((m) => { m.material.opacity = 1; m.material.emissive.setHex(0x000000); });
            applyLabelVisibility(0);
            updateCam();
        });

        window.addEventListener("resize", () => {
            if (!host.clientWidth || !host.clientHeight) return;
            threeCamera.aspect = host.clientWidth / host.clientHeight;
            threeCamera.updateProjectionMatrix();
            threeRenderer.setSize(host.clientWidth, host.clientHeight);
        });

        (function animate() {
            requestAnimationFrame(animate);
            threeRenderer.render(threeScene, threeCamera);
        })();
    }

    document.addEventListener("DOMContentLoaded", () => {
        loadWarehouse();

        document.getElementById("btn-tab-3d")?.addEventListener("click", () => setTimeout(init3DWarehouse, 60));
        document.getElementById("loc-search")?.addEventListener("input", renderLocationsTable);
        document.getElementById("loc-zone-filter")?.addEventListener("change", renderLocationsTable);

        document.getElementById("btn-add-location")?.addEventListener("click", () => {
            document.getElementById("location-form").reset();
            document.getElementById("lf-id").value = 0;
            document.getElementById("loc-modal-title").textContent = "Add Storage Location";
            SiwmsApp.openModal("location-modal");
        });

        document.getElementById("location-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            try {
                const res = await SiwmsApp.api("api/warehouse/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Location saved", res.message);
                SiwmsApp.closeModal("location-modal");
                loadWarehouse();
            } catch (err) { SiwmsApp.notify("error", "Save failed", err.message); }
        });

        document.getElementById("qr-manual-form")?.addEventListener("submit", (e) => {
            e.preventDefault();
            const code = document.getElementById("qr-manual-input").value.trim().toUpperCase();
            if (code) inspectLocation(code, "qr-scan-result", true);
        });

        document.getElementById("btn-start-camera")?.addEventListener("click", async () => {
            if (typeof Html5Qrcode === "undefined") {
                SiwmsApp.notify("warning", "Camera library unavailable", "Use manual location code entry above.");
                return;
            }
            try {
                qrScanner = new Html5Qrcode("qr-camera-reader");
                document.getElementById("btn-stop-camera").hidden = false;
                await qrScanner.start({ facingMode: "environment" }, { fps: 10, qrbox: 220 }, (decoded) => {
                    document.getElementById("qr-manual-input").value = decoded;
                    inspectLocation(decoded, "qr-scan-result", true);
                    SiwmsApp.notify("success", "QR Scanned", decoded);
                });
            } catch (err) {
                SiwmsApp.notify("warning", "Camera unavailable", "Camera permission denied or no camera detected. Use manual entry.");
            }
        });

        document.getElementById("btn-stop-camera")?.addEventListener("click", async () => {
            if (qrScanner) {
                await qrScanner.stop().catch(() => {});
                qrScanner = null;
            }
            document.getElementById("btn-stop-camera").hidden = true;
        });

        document.addEventListener("click", (e) => {
            const locBtn = e.target.closest("[data-inspect-loc]");
            if (locBtn) return inspectLocation(Number(locBtn.getAttribute("data-inspect-loc")), "wh-inspector-body");

            const qrBtn = e.target.closest("[data-qr-inspect]");
            if (qrBtn) {
                const code = qrBtn.getAttribute("data-qr-inspect");
                document.getElementById("qr-manual-input").value = code;
                inspectLocation(code, "qr-scan-result", true);
                return;
            }

            const editBtn = e.target.closest("[data-edit-loc]");
            if (editBtn) {
                const l = whData.locations.find((x) => Number(x.location_id) === Number(editBtn.getAttribute("data-edit-loc")));
                if (!l) return;
                document.getElementById("loc-modal-title").textContent = "Edit Location (" + l.location_code + ")";
                document.getElementById("lf-id").value = l.location_id;
                document.getElementById("lf-zone").value = l.zone_id;
                document.getElementById("lf-code").value = l.location_code;
                document.getElementById("lf-aisle").value = l.aisle || "";
                document.getElementById("lf-rack").value = l.rack || "";
                document.getElementById("lf-shelf").value = l.shelf || "";
                document.getElementById("lf-bin").value = l.bin || "";
                document.getElementById("lf-type").value = l.location_type || "";
                document.getElementById("lf-cap").value = l.storage_capacity;
                document.getElementById("lf-compat").value = l.storage_compatibility || "";
                document.getElementById("lf-status").value = l.status;
                SiwmsApp.openModal("location-modal");
            }
        });
    });
})();
