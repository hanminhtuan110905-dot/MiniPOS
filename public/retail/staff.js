const report = document.querySelector(".staff-report");
const employees = report.querySelector("#employees");

report.querySelectorAll("[data-sort]").forEach((button) => {
    button.addEventListener("click", () => {
        const th = button.closest("th");
        const direction = th.ariaSort === "descending" ? 1 : -1;
        report.querySelectorAll("[aria-sort]").forEach((cell) => {
            cell.ariaSort = "none";
        });
        th.ariaSort = direction === 1 ? "ascending" : "descending";
        const value = (tr) => Number(tr.cells[th.cellIndex].dataset.value);
        [...employees.rows]
            .sort((a, b) => direction * (value(a) - value(b)))
            .forEach((row, index) => {
                row.cells[0].textContent = index + 1;
                employees.append(row);
            });
    });
});

report.querySelectorAll("[data-column]").forEach((toggle) => {
    toggle.addEventListener("change", () => {
        report
            .querySelectorAll('[data-col="' + toggle.dataset.column + '"]')
            .forEach((cell) => {
                cell.hidden = !toggle.checked;
            });
    });
});
document.addEventListener("click", (event) => {
    report.querySelectorAll("details[open]").forEach((menu) => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});
report.addEventListener("keydown", (event) => {
    if (event.key === "Escape")
        report.querySelectorAll("details[open]").forEach((menu) => {
            menu.open = false;
        });
});

const check = report.querySelector("#cash-check");
const counted = check.querySelector("input");
const difference = check.querySelector("output");
report.querySelector("#count-cash").onclick = () => check.showModal();
counted.oninput = () => {
    const delta = counted.valueAsNumber - Number(difference.dataset.cash);
    difference.textContent =
        !counted.value || !counted.validity.valid
            ? "Chênh lệch —"
            : delta === 0
              ? "Khớp số tiền"
              : (delta < 0 ? "Thiếu " : "Thừa ") +
                Math.abs(delta).toLocaleString("vi-VN") +
                " đ";
};
