// Chỉ thay đổi cách xem trang hiện tại. Bộ lọc và phân trang vẫn chạy trên máy chủ.
for (const sheet of document.querySelectorAll(".ledger")) {
    const chooser = sheet.querySelector("[data-columns]");
    const table = sheet.querySelector("table");
    if (!table || !chooser) continue;
    const headings = [...table.tHead.rows[0].cells];
    const menu = chooser.querySelector(".report-pop");
    const scroll = table.parentElement;
    scroll.tabIndex = 0;
    scroll.setAttribute("role", "region");
    scroll.setAttribute("aria-label", sheet.querySelector("h1").textContent);
    for (const [idx, head] of headings.entries()) {
        if (idx === 0) continue;
        const label = document.createElement("label");
        const input = document.createElement("input");
        input.type = "checkbox";
        input.checked = true;
        input.onchange = () => {
            for (const row of table.rows) {
                if (row.cells.length === headings.length)
                    row.cells[idx].hidden = !input.checked;
            }
        };
        label.append(input, head.textContent.trim());
        menu.append(label);
    }
    chooser.hidden = false;
    document.addEventListener("click", (e) => {
        if (!chooser.contains(e.target)) chooser.open = false;
    });
    chooser.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            chooser.open = false;
            chooser.querySelector("summary").focus();
        }
    });
}
