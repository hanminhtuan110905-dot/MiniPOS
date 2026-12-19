"use strict";
document
    .querySelectorAll("[data-submit]")
    .forEach((el) => (el.onchange = () => el.form.requestSubmit()));
document
    .querySelectorAll("[data-copy]")
    .forEach((el) => (el.onclick = () => el.select()));
document
    .querySelectorAll("[data-ask]")
    .forEach((el) => (el.onclick = () => confirm(el.dataset.ask)));
document
    .querySelectorAll("[data-print]")
    .forEach((el) => (el.onclick = () => window.print()));
document.querySelectorAll("[data-close]").forEach((el) => {
    el.setAttribute("aria-label", "Đóng");
    el.onclick = () => el.closest("dialog").close();
});
document.addEventListener("click", (e) => {
    if (!e.target.closest(".profile"))
        document.querySelector(".profile")?.removeAttribute("open");
});
document.querySelectorAll('form[action$="/logout"]').forEach(
    (form) =>
        (form.onsubmit = () => {
            Object.keys(sessionStorage)
                .filter((k) => k.startsWith("minipos:"))
                .forEach((k) => sessionStorage.removeItem(k));
        }),
);
const variants = document.getElementById("variants");
let serial = 0;
function lineFields(form) {
    return ["sku", "color", "size", "stock_on_hand"].map((k) =>
        form.querySelector('[name="' + k + '"]'),
    );
}
document.querySelectorAll("[data-dialog]").forEach((btn) => {
    btn.onclick = () => {
        const modal = document.getElementById(btn.dataset.dialog);
        const form = modal.querySelector("form");
        form.dataset.original ??= form.action;
        form.action = btn.dataset.url || form.dataset.original;
        form.reset();
        if (variants) variants.replaceChildren();
        serial = 0;
        if (btn.dataset.label)
            modal.querySelector("[data-caption]").textContent =
                btn.dataset.label;
        const editing = !!btn.dataset.fill;
        form.querySelectorAll("[data-new],[data-edit]").forEach((part) => {
            part.hidden = part.hasAttribute("data-new") ? editing : !editing;
            part.querySelectorAll("input,select").forEach(
                (input) => (input.disabled = part.hidden),
            );
        });
        for (const [name, value] of Object.entries(
            JSON.parse(btn.dataset.fill || "{}"),
        )) {
            form.elements.namedItem(name).value = value ?? "";
        }
        modal.showModal();
    };
    if (btn.hasAttribute("data-auto")) btn.click();
});
if (variants) {
    const form = variants.closest("form");
    document.getElementById("more").onclick = () => {
        const row = document.createElement("div");
        const i = ++serial;
        row.className = "variant";
        row.innerHTML =
            '<input placeholder="SKU" required maxlength="80"><input placeholder="Màu" maxlength="40"><input placeholder="Size" maxlength="32"><input type="number" min="0" value="0" title="Tồn" required><button type="button" aria-label="Bỏ dòng">×</button>';
        row.querySelectorAll("input").forEach(
            (el, j) =>
                (el.name =
                    "variants[" +
                    i +
                    "][" +
                    ["sku", "color", "size", "stock_on_hand"][j] +
                    "]"),
        );
        row.querySelector("button").onclick = () => row.remove();
        variants.append(row);
        row.firstChild.focus();
    };
    form.addEventListener("formdata", (e) => {
        if (variants.childElementCount)
            for (const el of lineFields(form))
                e.formData.set("variants[0][" + el.name + "]", el.value);
    });
}

// Trên điện thoại mỗi dòng là một phiếu, giữ nguyên tiêu đề từ bảng.
for (const table of document.querySelectorAll(
    "main .table table:not(.compact)",
)) {
    const labels = [...table.querySelectorAll("th")].map(
        (th) => th.textContent,
    );
    table.classList.add("responsive");
    for (const tr of table.tBodies[0].rows) {
        if (tr.cells.length === labels.length)
            [...tr.cells].forEach((td, i) => (td.dataset.label = labels[i]));
    }
}

const toggle = document.getElementById("nav-toggle");
if (toggle) {
    const nav = document.getElementById("main-menu");
    const narrow = matchMedia("(max-width: 960px)");
    function menu(open) {
        document.body.classList.toggle("show-menu", open);
        toggle.setAttribute("aria-expanded", String(open));
        const active = nav.querySelector(".current");
        if (!open && narrow.matches && active) {
            const items = [...nav.children].filter((el) =>
                el.classList.contains("nav-item"),
            );
            const previous = items[Math.max(0, items.indexOf(active) - 1)];
            nav.scrollLeft = previous.offsetLeft;
        }
    }
    function closeSubmenu() {
        const old = nav.querySelector('.nav-more[aria-expanded="true"]');
        if (old) {
            old.setAttribute("aria-expanded", "false");
            old.nextElementSibling.hidden = true;
        }
        return old;
    }
    function resetMenu() {
        closeSubmenu();
        menu(false);
    }
    resetMenu();
    narrow.addEventListener("change", resetMenu);
    toggle.onclick = () => menu(!document.body.classList.contains("show-menu"));
    nav.addEventListener("click", (event) => {
        const button = event.target.closest(".nav-more");
        const previous = closeSubmenu();
        if (button && previous !== button) {
            button.setAttribute("aria-expanded", "true");
            button.nextElementSibling.hidden = false;
        }
    });
    document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;
        closeSubmenu()?.focus();
        if (narrow.matches) menu(false);
    });
    document.addEventListener("click", (event) => {
        if (!event.target.closest("#nav-toggle,#main-menu")) {
            closeSubmenu();
            if (document.body.classList.contains("show-menu")) menu(false);
        }
    });
    document.addEventListener("focusin", (e) => {
        if (!e.target.closest(".nav-item:has(.nav-more[aria-expanded=true])"))
            closeSubmenu();
    });
    const scope = document.getElementById("scope");
    scope.onchange = () => {
        scope.form.action = scope.value;
        const q = scope.form.elements.q;
        q.placeholder = [
            "Mã đơn, tên khách, SĐT",
            "Tên, mã SKU, màu, size",
            "Tên khách, SĐT",
        ][scope.selectedIndex];
        q.focus();
    };
    scope.form.onsubmit = () => {
        scope.form.action = scope.value;
    };
}

document.querySelectorAll("[data-local-tab]").forEach((btn) => {
    btn.addEventListener("click", () => {
        const group = btn.closest("[data-switcher]");
        group.querySelectorAll("[data-local-tab]").forEach((item) => {
            const selected = item === btn;
            item.classList.toggle("on", selected);
            item.setAttribute("aria-pressed", String(selected));
            document.getElementById(item.dataset.localTab).hidden = !selected;
        });
    });
});

// Chỉ minh họa các màu nhận biết được. Tên màu trên mã hàng luôn là thông tin chính.
function markColors(container) {
    const fabric = {
        đen: "#25282f",
        trắng: "#fff",
        xanh: "#3975a3",
        "xanh nhạt": "#abcde5",
        "xanh đậm": "#163863",
        navy: "#192f56",
        "xanh navy": "#192f56",
        be: "#d6be9e",
        kem: "#f2e7d3",
        đỏ: "#bb3540",
        xám: "#989ca1",
        ghi: "#767881",
        nâu: "#855536",
        vàng: "#eaae29",
        hồng: "#f5b2c1",
        tím: "#9f74b5",
        "xanh lá": "#369664",
        "xanh rêu": "#697454",
        "xám đậm": "#525861",
    };
    for (const box of container.querySelectorAll("[data-swatch]")) {
        const name = box.dataset.swatch.toLowerCase().trim();
        if (Object.hasOwn(fabric, name)) {
            box.classList.add("swatch");
            box.style.backgroundColor = fabric[name];
        }
    }
}
markColors(document);
