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
const activeNav = document.querySelector("nav .current");
if (activeNav)
    activeNav.parentElement.scrollLeft = Math.max(0, activeNav.offsetLeft - 90);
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
for (const table of document.querySelectorAll("main .table table")) {
    const labels = [...table.querySelectorAll("th")].map(
        (th) => th.textContent,
    );
    table.classList.add("responsive");
    for (const tr of table.tBodies[0].rows) {
        if (tr.cells.length === labels.length)
            [...tr.cells].forEach((td, i) => (td.dataset.label = labels[i]));
    }
}
