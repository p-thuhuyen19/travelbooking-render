"use strict";

/* ==========================================
   01. KHỞI TẠO
========================================== */

document.addEventListener("DOMContentLoaded", () => {
  const $ = (selector, parent = document) => parent.querySelector(selector);

  const $$ = (selector, parent = document) => [
    ...parent.querySelectorAll(selector),
  ];

  const csrfToken = $('meta[name="csrf-token"]').content;

  const toast = $("#adminToast");
  const toastMessage = $("#toastMessage");

  let toastTimer;

  function renderIcons() {
    if (window.lucide) {
      window.lucide.createIcons();
    }
  }

  renderIcons();

  /* ==========================================
       02. THÔNG BÁO
    ========================================== */

  function hideToast() {
    clearTimeout(toastTimer);
    toast.hidden = true;
  }

  function showToast(message, isError = false) {
    clearTimeout(toastTimer);

    toastMessage.textContent = message;

    toast.classList.toggle("is-error", isError);

    const icon = document.createElement("i");

    icon.dataset.lucide = isError ? "info" : "check";

    toast.firstElementChild.replaceWith(icon);

    toast.hidden = false;

    renderIcons();

    toastTimer = setTimeout(hideToast, 3000);
  }

  $("#closeToast").addEventListener("click", hideToast);

  /* ==========================================
       03. HỘP THOẠI
    ========================================== */

  function openModal(id) {
    hideToast();
    document.getElementById(id).showModal();
  }
  $$("[data-open]").forEach((button) => {
    button.addEventListener("click", () => {
      openModal(button.dataset.open);
    });
  });

  $$("[data-close]").forEach((button) => {
    button.addEventListener("click", () => {
      button.closest("dialog")?.close();
    });
  });

  $$("dialog").forEach((dialog) => {
    dialog.addEventListener("click", (event) => {
      if (event.target !== dialog) return;

      const rect = dialog.getBoundingClientRect();

      const outside =
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom;

      if (outside) {
        dialog.close();
      }
    });
  });

  /* ==========================================
     05. DU LIEU VA BO LOC
  ========================================== */

  const host = $(".payments");
  const roles = JSON.parse(host.dataset.roles);
  const columns = [
    ["id", "Mã NV"],
    ["name", "Họ và tên"],
    ["email", "Email"],
    ["phone", "Số điện thoại"],
    ["role", "Vai trò"],
    ["status", "Trạng thái"],
  ];
  const states = [
    ["", "Tất cả", "grid"],
    ["Active", "Đang hoạt động", "check-circle"],
    ["Suspended", "Đã khóa", "lock"],
  ];
  const picked = new Set();
  const hidden = new Set();
  const pageSize = 7;
  let rows = JSON.parse(host.dataset.rows);
  let list = [];
  let page = 1;
  let activeId = null;
  let busy = false;
  let applied = { query: "", role: "", status: "" };

  function escapeContent(value) {
    return String(value ?? "").replace(/[&<>"']/g, (character) => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;",
      '"': "&quot;", "'": "&#39;",
    })[character]);
  }

  function normalize(value) {
    return String(value ?? "")
      .toLowerCase()
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .replaceAll("đ", "d")
      .trim();
  }

  function statusLabel(status) {
    return status === "Active" ? "Đang hoạt động" : "Đã khóa";
  }

  function valueFor(row, key) {
    return key === "status" ? statusLabel(row.status) : (row[key] || "—");
  }

  function matchingRows() {
    return rows.filter((row) => {
      const text = normalize([row.id, row.name, row.email, row.phone].join(" "));
      return (!applied.role || row.role === applied.role)
        && (!applied.status || row.status === applied.status)
        && text.includes(normalize(applied.query));
    });
  }

  function applyFilters() {
    applied = {
      query: $("#query").value,
      role: $("#service").value,
      status: $("#method").value,
    };
    picked.clear();
    page = 1;
    draw();
  }

  function currentRows() {
    return list.slice((page - 1) * pageSize, page * pageSize);
  }

  function pressedButton(key, value, content, pressed) {
    return `<button type="button" data-${key}="${escapeContent(value)}"
      aria-pressed="${pressed}">${content}</button>`;
  }

  /* ==========================================
     06. HIEN THI DANH SACH
  ========================================== */

  function draw() {
    list = matchingRows();
    const maxPage = Math.max(1, Math.ceil(list.length / pageSize));
    page = Math.max(1, Math.min(page, maxPage));
    const visible = columns.filter(([key]) => !hidden.has(key));
    const current = currentRows();

    $("#tabs").innerHTML = ["", ...roles].map((role) =>
      pressedButton("role", role, '<i data-lucide="' + (["grid","route","users","wallet"][["", ...roles].indexOf(role)] || "user") + '"></i>' + escapeContent(role || "Tất cả"), role === applied.role)
    ).join("");

    $("#stats").innerHTML = states.map(([status, label, icon]) => {
      const count = rows.filter((row) => !status || row.status === status).length;
      return pressedButton("status", status,
        `<i data-lucide="${icon}"></i>${label}<b>${count}</b>`, status === applied.status);
    }).join("");

    $("#total").textContent = `${list.length} nhân viên`;
    $("#count").textContent = `Đã chọn ${picked.size} nhân viên`;
    $("#count").hidden = $("#clear").hidden = picked.size === 0;

    $("thead", host).innerHTML = `<tr>
      <th><input type="checkbox" id="all" aria-label="Chọn trang này"></th>
      ${visible.map(([, label]) => `<th scope="col">${label}</th>`).join("")}
      <th scope="col">Thao tác</th></tr>`;

    $("tbody", host).innerHTML = current.map((row) => {
      const id = escapeContent(row.id);
      const cells = visible.map(([key]) => {
        const value = escapeContent(valueFor(row, key));
        if (key === "status") {
          const group = row.status === "Active" ? 2 : 3;
          return `<td><span class="badge g${group}">${value}</span></td>`;
        }
        return `<td>${value}</td>`;
      }).join("");
      return `<tr data-id="${id}">
        <td><input type="checkbox" aria-label="Chọn ${id}" ${picked.has(row.id) ? "checked" : ""}></td>
        ${cells}
        <td>
          <button type="button" data-eye title="Xem chi tiết" aria-label="Xem ${id}"><i data-lucide="eye"></i></button>
          <button type="button" data-more title="Thao tác" aria-label="Thao tác ${id}"><i data-lucide="ellipsis"></i></button>
        </td></tr>`;
    }).join("") || `<tr><td colspan="${visible.length + 2}" class="empty">
      <b>Không tìm thấy nhân viên phù hợp</b><br>Thử từ khóa khác hoặc đặt lại bộ lọc.
      </td></tr>`;

    const all = $("#all");
    const selectedCount = current.filter((row) => picked.has(row.id)).length;
    all.disabled = !current.length;
    all.checked = current.length > 0 && selectedCount === current.length;
    all.indeterminate = selectedCount > 0 && selectedCount < current.length;

    const start = list.length ? (page - 1) * pageSize + 1 : 0;
    const end = Math.min(page * pageSize, list.length);
    $("#range").textContent = `Hiển thị ${start}–${end} / ${list.length} nhân viên`;
    $("#pages").innerHTML = `
      <button type="button" data-page="${page - 1}" ${page === 1 ? "disabled" : ""}>‹</button>
      ${Array.from({ length: maxPage }, (_, i) => pressedButton("page", i + 1, i + 1, page === i + 1)).join("")}
      <button type="button" data-page="${page + 1}" ${page === maxPage ? "disabled" : ""}>›</button>`;

    $("#visible").textContent = `Hiển thị ${visible.length}/${columns.length} cột dữ liệu`;
    renderIcons();
  }

  $("#filters").addEventListener("submit", (event) => {
    event.preventDefault();
    applyFilters();
  });

  $("#filters").addEventListener("reset", () => {
    setTimeout(applyFilters, 0);
  });

  $("#tabs").addEventListener("click", (event) => {
    const button = event.target.closest("[data-role]");
    if (!button) return;
    $("#service").value = button.dataset.role;
    $("#service").dispatchEvent(new Event("change"));
    applyFilters();
  });

  $("#stats").addEventListener("click", (event) => {
    const button = event.target.closest("[data-status]");
    if (!button) return;
    $("#method").value = button.dataset.status;
    $("#method").dispatchEvent(new Event("change"));
    applyFilters();
  });

  $("#pages").addEventListener("click", (event) => {
    const button = event.target.closest("[data-page]");
    if (!button || button.disabled) return;
    page = Number(button.dataset.page);
    draw();
  });

  host.addEventListener("change", (event) => {
    const input = event.target;
    if (input.id !== "all" && !input.matches("tbody input[type=checkbox]")) return;
    const ids = input.id === "all"
      ? currentRows().map((row) => row.id)
      : [input.closest("tr").dataset.id];
    ids.forEach((id) => input.checked ? picked.add(id) : picked.delete(id));
    draw();
  });

  $("#clear").addEventListener("click", () => {
    picked.clear();
    draw();
  });

  /* ==========================================
     07. THEM, SUA, XEM CHI TIET VA KHOA
  ========================================== */

  const form = $("#staffForm");

  function openStaffForm(row = null) {
    form.reset();
    $("#formError").textContent = "";
    $("#formTitle").textContent = row ? "Chỉnh sửa nhân viên" : "Thêm nhân viên";
    for (const key of ["id", "name", "email", "phone"]) {
      form.elements.namedItem(key).value = row?.[key] ?? "";
    }
    if (row) form.elements.namedItem("role").value = row.role;
    form.elements.namedItem("role").dispatchEvent(new Event("change"));
    openModal("staffFormModal");
  }

  $("#addStaff").addEventListener("click", () => openStaffForm());

  $("tbody", host).addEventListener("click", (event) => {
    const button = event.target.closest("[data-eye], [data-more]");
    if (!button) return;
    const row = rows.find((item) => item.id === button.closest("tr").dataset.id);
    if (!row) return;
    activeId = row.id;
    if (button.hasAttribute("data-eye")) {
      $("#code").textContent = row.id;
      $("#details dl").innerHTML = columns.slice(1).map(([key, label]) =>
        `<dt>${label}</dt><dd>${escapeContent(valueFor(row, key))}</dd>`
      ).join("");
      openModal("details");
    } else {
      const unlock = row.status !== "Active";
      $("#toggleStaff").dataset.unlock = String(unlock);
      $("#toggleStaff span").textContent = unlock ? "Mở khóa nhân viên" : "Khóa nhân viên";
      openModal("options");
    }
  });

  $("#editStaff").addEventListener("click", () => {
    const row = rows.find((item) => item.id === activeId);
    if (!row) return;
    $("#options").close();
    openStaffForm(row);
  });

  $("#toggleStaff").addEventListener("click", () => {
    const row = rows.find((item) => item.id === activeId);
    if (!row) return;
    $("#options").close();
    const action = row.status === "Active" ? "khóa" : "mở khóa";
    $("#question").textContent = `Bạn có chắc muốn ${action} nhân viên ${row.name}?`;
    openModal("toggleModal");
  });

  async function saveStaff(payload, modalId) {
    if (busy) return;
    busy = true;
    const submit = modalId === "staffFormModal"
      ? form.querySelector('[type="submit"]') : $("#confirmToggle");
    submit.disabled = true;
    try {
      const response = await fetch(host.dataset.url, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify(payload),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !Array.isArray(result.rows)) {
        throw new Error(Object.values(result.errors || {}).flat().join(" ")
          || "Không thể cập nhật. Hãy tải lại trang và thử lại.");
      }
      rows = result.rows;
      if (payload.action === "create") {
        form.reset();
        $("#filters").reset();
        applied = { query: "", role: "", status: "" };
        page = 1;
      }
      document.getElementById(modalId).close();
      draw();
      showToast("Đã cập nhật thành công.");
    } catch (error) {
      if (modalId === "staffFormModal") $("#formError").textContent = error.message;
      else {
        $("#toggleModal").close();
        showToast(error.message, true);
      }
    } finally {
      busy = false;
      submit.disabled = false;
    }
  }

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const payload = Object.fromEntries(new FormData(form));
    payload.action = payload.id ? "edit" : "create";
    saveStaff(payload, "staffFormModal");
  });

  $("#confirmToggle").addEventListener("click", () => {
    if (activeId) saveStaff({ action: "toggle", id: activeId }, "toggleModal");
  });

  /* ==========================================
     08. COT HIEN THI VA XUAT DANH SACH
  ========================================== */

  $("#choices").innerHTML = columns.map(([key, label]) =>
    `<label><input type="checkbox" value="${key}" checked ${["id", "name"].includes(key) ? "disabled" : ""}>${label}</label>`
  ).join("");

  $("#choices").addEventListener("change", (event) => {
    const input = event.target;
    if (!input.matches("input[type=checkbox]")) return;
    if (input.checked) hidden.delete(input.value);
    else hidden.add(input.value);
    draw();
  });

  $("#restore").addEventListener("click", () => {
    hidden.clear();
    $$("#choices input").forEach((input) => { input.checked = true; });
    draw();
  });

  function exportRows() {
    return $("#selected").checked ? rows.filter((row) => picked.has(row.id)) : list;
  }

  function previewExport() {
    const count = exportRows().length;
    $("#save").disabled = !count;
    $("#save").textContent = `Xuất ${count} nhân viên`;
  }

  $("#export").addEventListener("click", () => {
    $("#selected").disabled = !picked.size;
    $("#download [name=scope]").checked = true;
    $("#error").textContent = "";
    previewExport();
    openModal("download");
  });

  $("#download").addEventListener("change", previewExport);

  $("#save").addEventListener("click", async () => {
    if (!exportRows().length) return;
    const fields = columns.filter(([key]) => !$("#only").checked || !hidden.has(key));
    const matrix = [fields.map(([, label]) => label),
      ...exportRows().map((row) => fields.map(([key]) => valueFor(row, key)))];
    if ($("#pdf").checked) {
      const table = document.createElement("table");
      const head = table.createTHead();
      const body = table.createTBody();
      matrix.forEach((values, index) => {
        const tr = (index === 0 ? head : body).insertRow();
        values.forEach((value) => { tr.insertCell().textContent = value; });
      });
      $("#print").replaceChildren(table);
      $("#download").close();
      window.print();
      return;
    }
    try {
      $("#save").disabled = true;
      if (!window.XLSX) {
        await new Promise((resolve, reject) => {
          const script = document.createElement("script");
          script.src = "https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js";
          script.onload = resolve;
          script.onerror = reject;
          document.head.append(script);
        });
      }
      const book = XLSX.utils.book_new();
      const sheet = XLSX.utils.aoa_to_sheet(matrix);
      sheet["!cols"] = matrix[0].map((_, index) => ({
        wch: Math.min(50, Math.max(...matrix.map((row) => String(row[index]).length)) + 5),
      }));
      XLSX.utils.book_append_sheet(book, sheet, "Nhân viên");
      XLSX.writeFile(book, "Danh-sach-nhan-vien.xlsx");
      $("#download").close();
      showToast("Xuất danh sách thành công.");
    } catch {
      $("#error").textContent = "Không tải được thư viện Excel. Kiểm tra kết nối rồi thử lại.";
    } finally {
      previewExport();
    }
  });

  draw();
});
