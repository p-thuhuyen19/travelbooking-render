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
       03. MENU TÀI KHOẢN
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
     05. MA TRẬN PHÂN QUYỀN
  ========================================== */

  const host = $(".permissions-content");
  const roles = JSON.parse(host.dataset.roles);
  const matrix = JSON.parse(host.dataset.matrix);
  const versions = JSON.parse(host.dataset.versions);
  const reserved = JSON.parse(host.dataset.reserved);
  let memberRole = null;
  let pendingRole = null;
  const inputs = $$(".permission-table input[type=checkbox]");
  const resetButton = $("#resetPermissions");
  const saveButton = $("#savePermissions");
  const notice = $("#permissionNotice");

  let currentRole = "admin";
  let busy = false;

  const defaults = JSON.parse(host.dataset.defaults);
  function defaultChecked(input) {
    return input.dataset.action === "view" && defaults[currentRole].includes(input.dataset.function);
  }

  function isDirty() {
    return inputs.some((input) => {
      const { function: key, action } = input.dataset;
      return input.checked !== matrix[currentRole][key][action];
    });
  }

  function updateButtons() {
    const editable = currentRole !== "admin";
    const dirty = isDirty();
    resetButton.disabled = busy || !editable || !inputs.some(input => input.checked !== defaultChecked(input));
    saveButton.disabled = busy || !editable || !dirty;
    inputs.forEach((input) => {
      input.disabled = busy || !editable || reserved.includes(input.dataset.function);
    });
    notice.textContent = !editable
      ? "Quản trị viên có toàn quyền và không thể bị thu hồi quyền tại đây."
      : dirty ? "Có thay đổi chưa lưu" : "";
  }

  function renderMatrix() {
    $("#permissionTitle").textContent = "Quyền của vai trò " + roles[currentRole].label;
    $$("[data-role]", host).forEach((button) => {
      const selected = button.dataset.role === currentRole;
      button.setAttribute("aria-pressed", String(selected));
      button.closest(".permission-role").classList.toggle("is-active", selected);
    });
    inputs.forEach((input) => {
      const { function: key, action } = input.dataset;
      input.checked = matrix[currentRole][key][action];
    });
    updateButtons();
  }

  // Chọn vai trò và xem danh sách là hai thao tác độc lập.
  $$("[data-role]", host).forEach((button) => {
    button.addEventListener("click", () => {
      if (busy || button.dataset.role === currentRole) return;
      if (isDirty()) {
        pendingRole = button.dataset.role;
        openModal("unsavedPermissionModal");
        return;
      }
      currentRole = button.dataset.role;
      renderMatrix();
    });
  });

  $("#discardPermissions").addEventListener("click", () => {
    if (busy || !pendingRole) return;
    currentRole = pendingRole;
    $("#unsavedPermissionModal").close();
    renderMatrix();
  });

  $("#unsavedPermissionModal").addEventListener("close", () => {
    pendingRole = null;
  });

  inputs.forEach((input) => {
    input.addEventListener("change", () => {
      if (busy || input.disabled) return;
      const row = inputs.filter((item) => item.dataset.function === input.dataset.function);
      const view = row.find((item) => item.dataset.action === "view");
      if (input.dataset.action === "view" && !input.checked) {
        row.forEach((item) => { item.checked = false; });
      } else if (input.checked) {
        view.checked = true;
      }
      updateButtons();
    });
  });

  resetButton.addEventListener("click", () => {
    if (busy || currentRole === "admin") return;
    inputs.forEach(input => { input.checked = defaultChecked(input); });
    updateButtons();
    showToast(isDirty() ? "Đã khôi phục quyền mặc định. Hãy lưu để áp dụng." : "Đã trở về quyền mặc định.");
  });

  /* ==========================================
     06. LƯU THAY ĐỔI
  ========================================== */

  saveButton.addEventListener("click", () => {
    if (busy || currentRole === "admin" || !isDirty()) return;
    $("#savePermissionMessage").textContent =
      "Quyền mới sẽ áp dụng cho tất cả nhân viên thuộc vai trò " + roles[currentRole].label + ".";
    openModal("savePermissionModal");
  });

  $("#confirmSavePermissions").addEventListener("click", async () => {
    if (busy || currentRole === "admin" || !isDirty()) return;
    $("#savePermissionModal").close();
    const role = currentRole;
    const permissions = {};
    inputs.forEach((input) => {
      const { function: key, action } = input.dataset;
      permissions[key] ??= {};
      permissions[key][action] = input.checked;
    });
    busy = true;
    updateButtons();
    try {
      const response = await fetch(host.dataset.url, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify({ role, permissions, version: versions[role] }),
      });
      const result = await readResponse(response);
      versions[role] = result.version;
      matrix[role] = result.permissions;
      renderMatrix();
      showToast("Đã lưu thay đổi phân quyền.");
    } catch (error) {
      showToast(error.message, true);
    } finally {
      busy = false;
      updateButtons();
    }
  });

  /* ==========================================
     07. XEM NHÂN VIÊN THEO VAI TRÒ
  ========================================== */

  async function readResponse(response) {
    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
      const errors = Object.values(result.errors || {}).flat();
      const messages = {
        401: "Phiên đăng nhập đã hết hạn. Hãy đăng nhập lại.",
        403: "Bạn không có quyền hoặc tài khoản đã bị khóa.",
        409: "Dữ liệu đã thay đổi ở nơi khác. Hãy tải lại trang.",
        419: "Phiên làm việc đã hết hạn. Hãy tải lại trang.",
        429: "Thao tác quá nhanh. Hãy thử lại sau.",
      };
      throw new Error(errors[0] || messages[response.status] || (response.status === 422 ? result.message : "Không thể lưu dữ liệu."));
    }
    if (!response.headers.get("content-type")?.includes("application/json")) {
      throw new Error("Phiên đăng nhập không còn hợp lệ. Hãy tải lại trang.");
    }
    return result;
  }

  function renderMembers() {
    const role = roles[memberRole];
    $("#membersRole").textContent = role.label;
    const list = $("#membersList");
    list.replaceChildren();
    if (!role.members.length) {
      const cell = list.insertRow().insertCell();
      cell.colSpan = 4;
      cell.textContent = "Chưa có nhân viên thuộc vai trò này.";
      return;
    }
    for (const member of role.members) {
      const row = list.insertRow();
      row.insertCell().textContent = member.code || "—";
      row.insertCell().textContent = member.name;
      row.insertCell().textContent = member.email || "—";
      const status = document.createElement("span");
      const active = member.status === "Active";
      status.className = active ? "staff-active" : "staff-locked";
      status.textContent = active ? "Đang hoạt động" : "Đã khóa";
      row.insertCell().append(status);
    }
  }

  $$("[data-members]", host).forEach((button) => {
    button.addEventListener("click", () => {
      if (busy) return;
      memberRole = button.dataset.members;
      renderMembers();
      openModal("membersModal");
    });
  });

  window.addEventListener("beforeunload", (event) => {
    if (isDirty()) { event.preventDefault(); event.returnValue = ""; }
  });
  renderMatrix();
});
