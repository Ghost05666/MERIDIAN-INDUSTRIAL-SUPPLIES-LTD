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

    function init3DWarehouse() {
        const host = document.getElementById("wh-3d-canvas");
        if (!host || typeof THREE === "undefined") return;
        if (threeInited) {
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

        threeScene.add(new THREE.AmbientLight(0xffffff, 0.72));
        const dir = new THREE.DirectionalLight(0xffffff, 0.65);
        dir.position.set(30, 50, 35);
        threeScene.add(dir);

        // Floor plate + subtle grid
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(66, 40),
            new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.9 })
        );
        floor.rotation.x = -Math.PI / 2;
        threeScene.add(floor);
        threeScene.add(new THREE.GridHelper(64, 32, 0xcbd5e1, 0xe2e8f0));

        const locsByZone = {};
        whData.locations.forEach((l) => (locsByZone[l.zone_id] = locsByZone[l.zone_id] || []).push(l));

        threeMeshes = [];
        whData.zones.forEach((z) => {
            // Map 2D coordinates (0..940 x 0..505) into 3D floor (-30..30 x -18..18)
            const zx = ((Number(z.map_x) + Number(z.map_w) / 2) / 940 - 0.5) * 60;
            const zz = ((Number(z.map_y) + Number(z.map_h) / 2) / 505 - 0.5) * 34;
            const zw = (Number(z.map_w) / 940) * 58;
            const zd = (Number(z.map_h) / 505) * 32;

            const pad = new THREE.Mesh(
                new THREE.BoxGeometry(zw, 0.16, zd),
                new THREE.MeshStandardMaterial({ color: z.color_hex, transparent: true, opacity: 0.2 })
            );
            pad.position.set(zx, 0.08, zz);
            threeScene.add(pad);

            const zLocs = locsByZone[z.zone_id] || [];
            const cols = Math.max(1, Math.ceil(Math.sqrt(zLocs.length)));
            zLocs.forEach((loc, idx) => {
                const col = idx % cols;
                const row = Math.floor(idx / cols);
                const rows = Math.max(1, Math.ceil(zLocs.length / cols));
                const lx = zx - zw / 2 + ((col + 0.5) / cols) * zw;
                const lz = zz - zd / 2 + ((row + 0.5) / rows) * zd;
                const pct = Number(loc.storage_capacity) > 0 ? Math.min(1, Number(loc.current_utilisation) / Number(loc.storage_capacity)) : 0;
                const h = 1.1 + pct * 4.2;

                const mesh = new THREE.Mesh(
                    new THREE.BoxGeometry(Math.min(2.6, (zw / cols) * 0.72), h, Math.min(2.2, (zd / rows) * 0.72)),
                    new THREE.MeshStandardMaterial({ color: locStatusColor(loc), roughness: 0.45, metalness: 0.1 })
                );
                mesh.position.set(lx, h / 2 + 0.16, lz);
                mesh.userData = { location_id: loc.location_id, location_code: loc.location_code, zone_id: loc.zone_id, baseX: lx, baseZ: lz };
                threeScene.add(mesh);
                threeMeshes.push(mesh);
            });
        });

        function updateCam() {
            threeCamera.position.x = cameraState.targetX + cameraState.radius * Math.sin(cameraState.phi) * Math.cos(cameraState.theta);
            threeCamera.position.y = cameraState.radius * Math.cos(cameraState.phi);
            threeCamera.position.z = cameraState.targetZ + cameraState.radius * Math.sin(cameraState.phi) * Math.sin(cameraState.theta);
            threeCamera.lookAt(cameraState.targetX, 1, cameraState.targetZ);
        }
        updateCam();

        let dragging = false, prevX = 0, prevY = 0, moved = 0;
        const dom = threeRenderer.domElement;
        dom.addEventListener("pointerdown", (e) => { dragging = true; prevX = e.clientX; prevY = e.clientY; moved = 0; });
        window.addEventListener("pointerup", () => { dragging = false; });
        window.addEventListener("pointermove", (e) => {
            if (!dragging) return;
            const dx = e.clientX - prevX, dy = e.clientY - prevY;
            moved += Math.abs(dx) + Math.abs(dy);
            prevX = e.clientX; prevY = e.clientY;
            cameraState.theta += dx * 0.008;
            cameraState.phi = Math.max(0.25, Math.min(1.45, cameraState.phi - dy * 0.008));
            updateCam();
        });
        dom.addEventListener("wheel", (e) => {
            e.preventDefault();
            cameraState.radius = Math.max(16, Math.min(95, cameraState.radius + e.deltaY * 0.04));
            updateCam();
        }, { passive: false });

        const raycaster = new THREE.Raycaster();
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

        document.getElementById("wh-3d-zone-focus")?.addEventListener("change", (e) => {
            const zid = Number(e.target.value || 0);
            const match = threeMeshes.filter((m) => !zid || Number(m.userData.zone_id) === zid);
            threeMeshes.forEach((m) => { m.material.opacity = (!zid || Number(m.userData.zone_id) === zid) ? 1 : 0.25; m.material.transparent = true; });
            if (zid && match.length) {
                cameraState.targetX = match[0].userData.baseX;
                cameraState.targetZ = match[0].userData.baseZ;
                cameraState.radius = 24;
                updateCam();
            }
        });

        document.getElementById("btn-3d-reset")?.addEventListener("click", () => {
            cameraState = { theta: 0.72, phi: 0.92, radius: 52, targetX: 0, targetZ: 0 };
            threeMeshes.forEach((m) => { m.material.opacity = 1; m.material.emissive.setHex(0x000000); });
            updateCam();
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
