"use strict";
(() => {
    const $ = (id) => document.getElementById(id),
        root = $("pos"),
        cfg = root.dataset;
    const fmt = (x) => x.toLocaleString("vi-VN") + " ₫";
    const esc = (str) =>
        String(str)
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;");
    const number = (id) => Number($(id).value.replaceAll(".", "")) || 0;
    const moneyFields = ["discount", "given", "bank"];
    function formatMoney(input) {
        if (input.value !== "")
            input.value = number(input.id).toLocaleString("vi-VN");
    }
    // Lưu số nguyên, chỉ phân nhóm hàng nghìn khi đã nhập xong.
    for (const id of moneyFields) {
        const input = $(id);
        input.onfocus = () => {
            input.value = input.value.replaceAll(".", "");
        };
        input.onblur = () => formatMoney(input);
    }
    const key = "minipos:2:" + cfg.shop + ":" + cfg.user;
    const fields = [
        "buyer",
        "phone",
        "address",
        "note",
        "discount",
        "why",
        "unit",
        "given",
        "bank",
    ];
    const uuid = () => {
        if (crypto.randomUUID) return crypto.randomUUID();
        return "10000000-1000-4000-8000-100000000000".replace(/[018]/g, (c) =>
            (
                +c ^
                (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))
            ).toString(16),
        );
    };
    function blank(n, cod = false) {
        return { n, cod, id: uuid(), lines: [], method: "cash", unit: "₫" };
    }
    let state;
    try {
        state = JSON.parse(sessionStorage.getItem(key));
    } catch {}
    if (!state?.bills?.length)
        state = { bills: [blank(1)], current: 0, seq: 1 };
    const bill = () => state.bills[state.current];
    let busy = false,
        pendingScans = 0;
    function save() {
        try {
            sessionStorage.setItem(key, JSON.stringify(state));
        } catch {
            $("stock-note").textContent = "Trình duyệt không cho lưu tạm giỏ.";
        }
    }
    function warn(text = "") {
        $("warning").hidden = !text;
        $("warning").textContent = text;
    }
    function newBill(cod = false) {
        if (state.bills.length >= 12)
            return warn("Đang có 12 đơn. Hãy xử lý hoặc đóng bớt đơn.");
        if (!bill().lines.length && !bill().buyer && !bill().note) {
            bill().cod = cod;
            render();
            return;
        }
        state.bills.push(blank(++state.seq, cod));
        state.current = state.bills.length - 1;
        render();
    }
    function drop(i) {
        state.bills.splice(i, 1);
        if (!state.bills.length) state.bills.push(blank(++state.seq));
        state.current = Math.max(
            0,
            Math.min(
                state.bills.length - 1,
                state.current - (i < state.current ? 1 : 0),
            ),
        );
    }
    function update() {
        const b = bill();
        const subtotal = b.lines.reduce((sum, p) => sum + p.price * p.qty, 0);
        const discount =
            b.unit === "%"
                ? Math.round((subtotal * number("discount")) / 100)
                : number("discount");
        const total = subtotal - discount;
        const split = b.method === "split",
            cash = split || b.method === "cash";
        const transfer = split ? number("bank") : 0;
        const given = cash
            ? $("given").value === ""
                ? Math.max(0, total - transfer)
                : number("given")
            : total;
        const due = total - given - transfer;
        $("qty").textContent = b.lines.reduce((sum, p) => sum + p.qty, 0);
        $("subtotal").textContent = fmt(subtotal);
        $("total").textContent = fmt(total);
        const needed = Math.max(0, total - transfer);
        let suggestion = needed;
        for (const button of document.querySelectorAll("[data-round]")) {
            const multiple = Number(button.dataset.round);
            suggestion = (Math.floor(suggestion / multiple) + 1) * multiple;
            button.dataset.money = suggestion;
            button.textContent = suggestion.toLocaleString("vi-VN");
            button.hidden = !needed;
        }
        $("given").placeholder = Math.max(0, total - transfer).toLocaleString(
            "vi-VN",
        );
        $("cashrow").hidden = $("quick").hidden = $("diffrow").hidden = !cash;
        $("bankrow").hidden = !split;
        $("verifiedrow").hidden = cash && transfer === 0;
        $("creditrow").hidden = due <= 0;
        $("why").hidden = !discount;
        $("address").hidden = $("codnote").hidden = !b.cod;
        $("pay").hidden = b.cod;
        $("diff-label").textContent = due > 0 ? "Còn thiếu" : "Trả lại khách";
        $("diff").textContent = fmt(Math.abs(due));
        $("diffrow").classList.toggle("danger", due > 0);
        $("finish").textContent = b.cod ? "Tạo đơn COD" : "Thanh toán (F9)";
        $("finish").disabled = !b.lines.length || busy || pendingScans > 0;
        $("cod").classList.toggle("on", b.cod);
        $("counter").classList.toggle("on", !b.cod);
        document
            .querySelectorAll("[data-method]")
            .forEach((el) =>
                el.classList.toggle("selected", b.method === el.dataset.method),
            );
        save();
        return {
            discount,
            total,
            subtotal,
            due,
            transfer,
            payments: cash ? { cash: given, transfer } : { [b.method]: total },
        };
    }
    function changed() {
        $("credit").checked = $("verified").checked = false;
        warn();
        update();
    }
    function draw() {
        const b = bill();
        $("cart").innerHTML = b.lines.length
            ? '<table><thead><tr><th>Sản phẩm</th><th class="num">Số lượng</th><th class="num">Đơn giá</th><th class="num">Thành tiền</th><th></th></tr></thead><tbody>' +
              b.lines
                  .map(
                      (p, i) =>
                          "<tr><td><b>" +
                          esc(p.name || p.label) +
                          "</b><small>" +
                          esc(
                              [p.sku, p.color, p.size]
                                  .filter(Boolean)
                                  .join(" · "),
                          ) +
                          '</small></td><td><div class="qtybar"><button data-step="-1" data-i="' +
                          i +
                          '">−</button><input type="number" min="1" max="' +
                          p.available +
                          '" aria-label="Số lượng" value="' +
                          p.qty +
                          '" data-i="' +
                          i +
                          '"><button data-step="1" data-i="' +
                          i +
                          '">+</button></div></td><td class="num">' +
                          fmt(p.price) +
                          '</td><td class="num"><b>' +
                          fmt(p.price * p.qty) +
                          '</b></td><td><button class="plain danger" aria-label="Bỏ sản phẩm" data-remove="' +
                          i +
                          '">×</button></td></tr>',
                  )
                  .join("") +
              "</tbody></table>"
            : '<div class="empty cartempty"><svg class="icon"><use href="' +
              document
                  .querySelector("header .icon use")
                  .getAttribute("href")
                  .split("#")[0] +
              '#ShoppingBasket"></use></svg><b>Chưa có sản phẩm</b><span>Quét mã hoặc tìm theo tên, màu, size.</span><button id="pick">Chọn sản phẩm</button></div>';
        if ($("pick"))
            $("pick").onclick = () => {
                $("find").focus();
                lookupProducts();
            };
        changed();
    }
    function render() {
        const b = bill();
        $("bills").innerHTML = state.bills
            .map(
                (item, i) =>
                    '<div class="' +
                    (state.current === i ? "picked" : "") +
                    '"><button data-tab="' +
                    i +
                    '">Hóa đơn ' +
                    item.n +
                    '</button><button data-drop="' +
                    i +
                    '" aria-label="Đóng hóa đơn">×</button></div>',
            )
            .join("");
        for (const k of fields) $(k).value = b[k] ?? "";
        for (const k of moneyFields) formatMoney($(k));
        $("find").value = $("who").value = "";
        $("suggestions").hidden = $("people").hidden = true;
        draw();
        $("bills")
            .querySelector(".picked")
            .scrollIntoView({ block: "nearest", inline: "nearest" });
    }
    $("bills").onclick = (e) => {
        const d = e.target.dataset;
        if (d.tab !== undefined) state.current = Number(d.tab);
        else if (d.drop !== undefined) {
            const i = Number(d.drop);
            if (
                state.bills[i].lines.length &&
                !confirm("Đóng và bỏ giỏ đang nhập?")
            )
                return;
            drop(i);
        }
        render();
    };
    for (const id of ["new", "hold"]) $(id).onclick = () => newBill();
    $("cart").onclick = (e) => {
        const d = e.target.dataset;
        if (d.remove !== undefined) bill().lines.splice(Number(d.remove), 1);
        else if (d.step) {
            const p = bill().lines[Number(d.i)];
            if (p.qty + Number(d.step) > p.available)
                return warn("Chỉ còn " + p.available + " có thể bán.");
            p.qty = Math.max(1, p.qty + Number(d.step));
        } else return;
        draw();
    };
    $("cart").onchange = (e) => {
        const p = bill().lines[Number(e.target.dataset.i)];
        p.qty = Math.min(
            p.available,
            Math.max(1, Math.trunc(Number(e.target.value))),
        );
        draw();
    };
    function lookup(id, out, url, template, select) {
        let timer,
            seq = 0;
        const input = $(id),
            menu = $(out);
        async function run(scan = false) {
            const ticket = ++seq;
            const q = input.value.trim();
            const target = bill();
            if (scan) {
                if (!q) return;
                // Dọn ô quét ngay để máy đọc có thể gửi mã tiếp theo.
                input.value = "";
                menu.hidden = true;
                pendingScans++;
                update();
            }
            try {
                const res = await fetch(
                    url +
                        "?_shop=" +
                        encodeURIComponent(cfg.shop) +
                        "&q=" +
                        encodeURIComponent(q),
                    { headers: { Accept: "application/json" } },
                );
                if (!res.ok || res.redirected) throw Error();
                const rows = await res.json();
                if (target !== bill()) {
                    if (scan)
                        warn("Bạn đã đổi hóa đơn. Quét lại mã " + q + ".");
                    return;
                }
                if (scan) {
                    const exact = rows.find(
                        (p) => p.sku.toLowerCase() === q.toLowerCase(),
                    );
                    if (exact) {
                        select(exact);
                        return;
                    }
                    warn(
                        "Chưa có mã chính xác " +
                            q +
                            ". Hãy chọn sản phẩm trong danh sách.",
                    );
                }
                if (ticket !== seq || document.activeElement !== input) return;
                menu.replaceChildren();
                if (!rows.length) menu.textContent = "Không có kết quả";
                for (const row of rows) {
                    const button = document.createElement("button");
                    button.innerHTML = template(row);
                    button.onclick = () => {
                        select(row);
                        menu.hidden = true;
                        input.value = "";
                    };
                    menu.append(button);
                }
                menu.hidden = false;
            } catch {
                warn(
                    "Chưa tìm được dữ liệu. Kiểm tra kết nối hoặc đăng nhập lại.",
                );
            } finally {
                if (scan) {
                    pendingScans--;
                    update();
                }
            }
        }
        input.oninput = () => {
            ++seq;
            menu.hidden = true;
            clearTimeout(timer);
            timer = setTimeout(run, 180);
        };
        input.onclick = () => run();
        input.onkeydown = (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                clearTimeout(timer);
                run(id === "find");
            }
            if (e.key === "Escape") {
                seq++;
                menu.hidden = true;
            }
        };
        document.addEventListener("click", (e) => {
            if (!input.closest(".picker").contains(e.target))
                menu.hidden = true;
        });
        return run;
    }
    const label = (p) => [p.name, p.color, p.size].filter(Boolean).join(" · ");
    function addProduct(p) {
        const line = bill().lines.find((l) => l.id === p.id);
        const available = p.stock_on_hand - p.reserved;
        if ((line?.qty || 0) >= available)
            return warn("Hết số lượng có thể bán.");
        if (line) {
            line.qty++;
            line.available = available;
            line.price = p.price;
        } else bill().lines.push({ ...p, available, label: label(p), qty: 1 });
        draw();
    }
    // Tách bộ chọn hàng khỏi ô quét để hai thao tác không ghi đè kết quả của nhau.
    let page = 1,
        requestId = 0;
    const goods = $("goods");
    async function loadPicker(next = 1) {
        const id = ++requestId;
        const query = new URLSearchParams({
            picker: "1",
            page: next,
            category: $("group").value,
            _shop: cfg.shop,
        });
        $("backward").disabled = $("forward").disabled = true;
        $("position").textContent = "…";
        if ($("add-stock")) $("add-stock").hidden = true;
        goods.replaceChildren();
        try {
            const response = await fetch(cfg.products + "?" + query, {
                headers: { Accept: "application/json" },
            });
            if (!response.ok || response.redirected) throw Error();
            const result = await response.json();
            if (id !== requestId) return;
            page = result.current_page;
            $("position").textContent = page + " / " + result.last_page;
            $("backward").disabled = page === 1;
            $("forward").disabled = page >= result.last_page;
            if (!result.data.length) {
                goods.textContent = "Không có sản phẩm còn hàng.";
                if ($("add-stock")) $("add-stock").hidden = false;
            }
            for (const product of result.data) {
                const button = document.createElement("button");
                button.title = label(product);
                const variant = [product.sku, product.color, product.size]
                    .filter(Boolean)
                    .join(" · ");
                button.innerHTML =
                    '<span data-swatch="' +
                    esc(product.color || "") +
                    '"></span><span class="description"><b>' +
                    esc(product.name) +
                    "</b><small>" +
                    esc(variant) +
                    '</small></span><span class="num">' +
                    fmt(product.price) +
                    "<small>Còn " +
                    (product.stock_on_hand - product.reserved) +
                    "</small></span>";
                button.onclick = () => addProduct(product);
                goods.append(button);
            }
            markColors(goods);
        } catch {
            if (id !== requestId) return;
            $("position").textContent = "";
            const retry = document.createElement("button");
            retry.textContent = "Chưa tải được hàng. Thử lại";
            retry.onclick = () => loadPicker(next);
            goods.replaceChildren(retry);
        }
    }
    $("group").onchange = () => loadPicker();
    $("backward").onclick = () => loadPicker(page - 1);
    $("forward").onclick = () => loadPicker(page + 1);
    function expand(show) {
        $("expand").setAttribute("aria-expanded", String(show));
        $("quick-pick").classList.toggle("folded", !show);
        if (show && !requestId) loadPicker();
    }
    $("expand").onclick = () =>
        expand($("expand").getAttribute("aria-expanded") === "false");
    expand(!matchMedia("(max-width:760px)").matches);

    const lookupProducts = lookup(
        "find",
        "suggestions",
        cfg.products,
        (p) =>
            "<span>" +
            esc(label(p)) +
            "<small>" +
            esc(p.sku) +
            " · Còn " +
            (p.stock_on_hand - p.reserved) +
            "</small></span><b>" +
            fmt(p.price) +
            "</b>",
        addProduct,
    );
    lookup(
        "who",
        "people",
        cfg.customers,
        (c) =>
            "<span>" +
            esc(c.name) +
            "</span><small>" +
            esc(c.phone) +
            "</small>",
        (c) => {
            for (const [id, value] of Object.entries({
                buyer: c.name,
                phone: c.phone,
                address: c.address || "",
            }))
                $(id).value = bill()[id] = value;
            changed();
        },
    );
    for (const id of fields)
        $(id).oninput = (e) => {
            if (moneyFields.includes(id)) {
                const raw = e.target.value.replaceAll(".", "");
                if (!/^\d{0,12}$/.test(raw)) {
                    e.target.value = bill()[id] ?? "";
                    return warn("Nhập số nguyên không âm, tối đa 12 chữ số.");
                }
                e.target.value = raw;
            }
            bill()[id] = e.target.value;
            changed();
        };
    for (const id of ["cod", "counter"])
        $(id).onclick = () => {
            bill().cod = id === "cod";
            changed();
        };
    document.querySelectorAll("[data-method]").forEach(
        (el) =>
            (el.onclick = () => {
                bill().method = el.dataset.method;
                changed();
            }),
    );
    document.querySelectorAll("[data-money],[data-round]").forEach(
        (el) =>
            (el.onclick = () => {
                $("given").value = bill().given =
                    Number(el.dataset.money) || "";
                formatMoney($("given"));
                changed();
            }),
    );
    $("finish").onclick = async () => {
        if (busy || pendingScans || !bill().lines.length) return;
        const b = bill(),
            { subtotal, total, discount, due, transfer, payments } = update();
        if (total <= 0 || discount * 100 > subtotal * Number(cfg.max))
            return warn(
                "Kiểm tra tổng tiền và mức giảm tối đa " + cfg.max + "%.",
            );
        if (discount && !b.why?.trim()) return warn("Nhập lý do giảm giá.");
        if (!b.cod) {
            if (transfer > total) return warn("Chuyển khoản vượt số cần thu.");
            if (due > 0 && (!$("credit").checked || !b.phone))
                return warn("Chọn khách và xác nhận ghi nợ, hoặc thu đủ tiền.");
            if (!$("verifiedrow").hidden && !$("verified").checked)
                return warn("Hãy xác nhận đã nhận tiền.");
        } else if (!b.buyer || !b.phone)
            return warn("Nhập tên và điện thoại người nhận.");
        const data = {
            _shop: cfg.shop,
            request_key: b.id,
            lines: b.lines.map((p) => ({
                product_id: p.id,
                quantity: p.qty,
                price: p.price,
            })),
            customer_name: b.buyer,
            customer_phone: b.phone,
            address: b.cod ? b.address : null,
            note: b.note,
            payment_method: b.cod ? "cod" : "cash",
            discount,
            discount_reason: b.why,
            payments: b.cod ? {} : payments,
            on_credit: !b.cod && $("credit").checked,
        };
        const btn = $("finish");
        busy = true;
        root.inert = true;
        btn.disabled = true;
        btn.textContent = "Đang lưu…";
        try {
            const res = await fetch(cfg.orders, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        "meta[name=csrf-token]",
                    ).content,
                },
                body: JSON.stringify(data),
            });
            if (res.status === 422) {
                const err = await res.json();
                warn(Object.values(err.errors)[0][0]);
                return;
            }
            if (!res.ok || res.redirected) throw Error();
            const result = await res.json();
            drop(state.current);
            save();
            location.replace(result.url);
        } catch {
            warn(
                "Chưa xác nhận lưu đơn. Kiểm tra danh sách đơn trước khi thử lại.",
            );
        } finally {
            busy = false;
            root.inert = false;
            update();
        }
    };
    document.addEventListener("keydown", (e) => {
        const action = { F2: "find", F4: "who", F9: "finish", F10: "hold" }[
            e.key
        ];
        if (!action || busy) return;
        e.preventDefault();
        if (["F2", "F4"].includes(e.key)) $(action).focus();
        else $(action).click();
    });
    if (new URL(location.href).searchParams.has("cod")) {
        newBill(true);
        history.replaceState({}, "", location.pathname);
    } else render();
})();
