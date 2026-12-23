"use strict";

/* ==========================================
   01. KHỞI TẠO
========================================== */

document.addEventListener("DOMContentLoaded", () => {
  const $ = (selector, parent = document) => parent.querySelector(selector);

  const $$ = (selector, parent = document) => [
    ...parent.querySelectorAll(selector),
  ];

  const updateUrl = document.body.dataset.updateUrl;

  const csrfToken = $('meta[name="csrf-token"]').content;

  const sampleName = document.body.dataset.sampleName;

  const toast = $("#adminToast");
  const toastMessage = $("#toastMessage");




  let toastTimer;

  let savedName = $(".js-admin-name").textContent.trim();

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

    icon.dataset.lucide = isError ? "circle-alert" : "check";

    toast.firstElementChild.replaceWith(icon);

    toast.hidden = false;

    renderIcons();

    toastTimer = setTimeout(hideToast, 3000);
  }

  $("#closeToast").addEventListener("click", hideToast);

  /* ==========================================
       03. MENU TÀI KHOẢN
    ========================================== */

  $$("[data-pending]").forEach((link) => {
    link.addEventListener("click", (event) => {
      event.preventDefault();
      showToast(link.textContent.trim() + " đang được phát triển.");
    });
  });

  /* ==========================================
       04. ĐÓNG MỞ POPUP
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
  const host = $(".payments"),
    rows = JSON.parse(host.dataset.rows);
  const actions=JSON.parse(host.dataset.actions);
  const escapeContent = value => String(value ?? '').replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const labels = [
    "Mã giao dịch",
    "Mã đặt vé",
    "Khách hàng",
    "Dịch vụ",
    "Phương thức",
    "Số tiền",
    "Thời gian thanh toán",
    "Trạng thái",
    "Thao tác",
  ];
  const services = [
    "Tất cả",
    "Xe khách",
    "Tàu hỏa",
    "Máy bay",
  ];
  const states = [
    "Tất cả",
    "Chờ thanh toán",
    "Thành công",
    "Thất bại / Đã hủy",
  ];
  const icons = ["grid", "clock", "check-circle", "pause-circle"];
  const picked = new Set();
  let page = 1,
    state = 0,
    list = [],
    busy = false,
    active;
  const group = (r) => (["Chờ thanh toán","Đang xử lý"].includes(r[7]) ? 1 : r[7] === states[2] ? 2 : 3);
  const norm = (s) =>
    s
      .toLowerCase()
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .replaceAll("đ", "d")
      .trim();
  const date = (r) => (r[6] === "—" ? "Chưa thanh toán" : r[6].split(" ")[0]);
  function options(id, values) {
    $(id).replaceChildren(
      ...Array.from(new Set(values), (v) => new Option(v, v)),
    );
  }
  options("#service", [
    "Tất cả",
    "Xe khách",
    "Máy bay",
    "Tàu hỏa",
  ]);
  options("#method", ["Tất cả", ...rows.map((r) => r[4])]);
  function dates() {
    const prev = $("#date").value;
    options("#date", ["Tất cả ngày", ...rows.map(date)]);
    if (prev && rows.some((r) => date(r) === prev)) $("#date").value = prev;
  }
  dates();
  $("#choices").innerHTML = labels
    .map(
      (v, i) =>
        '<label><input type="checkbox" checked ' +
        (i === 1 ? 'id="booking"' : "disabled") +
        ">" +
        v +
        ([0, 8].includes(i) ? " <small>Cố định</small>" : "") +
        "</label>",
    )
    .join("");
  const visible = (i) => i !== 1 || $("#booking").checked;
  const btn = (id, value, label, on) =>
    "<button data-" +
    id +
    '="' +
    value +
    '" aria-pressed="' +
    on +
    '">' +
    label +
    "</button>";
  const current = () => list.slice((page - 1) * 7, page * 7);
  function draw() {
    $("#options").hidden = true;
    $("#visible").textContent =
      "Hiển thị " +
      labels.slice(0, 8).filter((_, i) => visible(i)).length +
      "/8 cột";
    $("#tabs").innerHTML = services
      .map((v, i) => btn("tab", i, v, v === $("#service").value))
      .join("");
    $("#stats").innerHTML = states
      .map((v, i) =>
        btn(
          "state",
          i,
          '<span class="payment-stat-icon"><i data-lucide="' +
            icons[i] +
            '"></i></span>' +
            v +
            "<b>" +
            rows.filter((r) => !i || group(r) === i).length +
            "</b>",
          i === state,
        ),
      )
      .join("");
    const n = list.length,
      max = Math.max(1, Math.ceil(n / 7));
    page = Math.min(page, max);
    $("#total").textContent = n + " giao dịch";
    $("#count").textContent = "Đã chọn " + picked.size + " giao dịch";
    $("thead").innerHTML =
      '<tr><th><input type="checkbox" id="all" aria-label="Chọn trang này"></th>' +
      labels.map((v, i) => (visible(i) ? "<th>" + v + "</th>" : "")).join("") +
      "</tr>";
    const count = current().filter((r) => picked.has(r[0])).length;
    $("#all").disabled = !n;
    $("#all").checked = count > 0 && count === current().length;
    $("#all").indeterminate = count > 0 && count < current().length;
    $("tbody").innerHTML =
      current()
        .map(
          (r) =>
            '<tr data-id="' +
            r[0] +
            '"><td><input type="checkbox" aria-label="Chọn ' +
            r[0] +
            '" ' +
            (picked.has(r[0]) ? "checked" : "") +
            "></td>" +
            r
              .map((v, i) =>
                visible(i)
                  ? "<td>" +
                    (i === 7
                      ? '<span class="badge g' + group(r) + '">' + escapeContent(v) + "</span>"
                      : escapeContent(v)) +
                    "</td>"
                  : "",
              )
              .join("") +
            '<td><button data-eye aria-label="Xem chi tiết ' +
            r[0] +
            '"><i data-lucide="eye"></i></button><button data-more aria-label="Thêm tùy chọn ' +
            r[0] +
            '" ' +
            (busy || !actions[r[0]]?.length ? "disabled" : "") +
            '><i data-lucide="ellipsis"></i></button></td></tr>',
        )
        .join("") ||
      '<tr><td colspan="10" class="empty"><b>Không có kết quả phù hợp</b><br>Thử thay đổi từ khóa hoặc xóa bộ lọc.</td></tr>';
    $("#range").textContent =
      "Hiển thị " +
      (n ? (page - 1) * 7 + 1 : 0) +
      "–" +
      Math.min(page * 7, n) +
      " / " +
      n +
      " giao dịch";
    $("#pages").innerHTML =
      '<button data-page="' +
      (page - 1) +
      '" ' +
      (page === 1 ? "disabled" : "") +
      ">‹</button>" +
      Array.from({ length: max }, (_, i) =>
        btn("page", i + 1, i + 1, page === i + 1),
      ).join("") +
      '<button data-page="' +
      (page + 1) +
      '" ' +
      (page === max ? "disabled" : "") +
      ">›</button>";
    renderIcons();
  }
  // Gợi ý theo dữ liệu và bộ lọc đang chọn, kể cả các trang sau.
  const query = $("#query");
  query.removeAttribute("list");
  query.autocomplete = "off";
  const box = document.createElement("div");
  box.id = "query-options";
  box.setAttribute("role", "listbox");
  box.setAttribute("aria-label", "Gợi ý tìm kiếm");
  box.style.cssText =
    "position:fixed;z-index:2000;background:white;border:1px solid #bfd5df;border-radius:10px;padding:4px;overflow:auto;box-shadow:0 6px 18px #17365320;font:inherit;color:#15294a";
  document.body.append(box);
  query.setAttribute("role", "combobox");
  query.setAttribute("aria-controls", box.id);
  query.setAttribute("aria-autocomplete", "list");
  let cursor = -1;
  function dismiss() {
    cursor = -1;
    box.hidden = true;
    query.setAttribute("aria-expanded", "false");
    query.removeAttribute("aria-activedescendant");
  }
  dismiss();
  function positionBox() {
    if (box.hidden) return;
    const rect = query.getBoundingClientRect();
    const below = innerHeight - rect.bottom - 12;
    const above = false;
    Object.assign(box.style, {
      left: rect.left + "px",
      width: rect.width + "px",
      maxHeight: Math.min(260, above ? rect.top - 12 : below) + "px",
      top: above ? "auto" : rect.bottom + 5 + "px",
      bottom: above ? innerHeight - rect.top + 5 + "px" : "auto",
    });
  }
  function highlight(index) {
    cursor = index;
    Array.from(box.children).forEach((item, i) => {
      item.style.background = i === index ? "#e1f3f4" : "white";
      item.setAttribute("aria-selected", String(i === index));
    });
    query.setAttribute("aria-activedescendant", box.children[index].id);
  }
  function suggest() {
    dismiss();
    box.replaceChildren();
    if (!norm(query.value)) return;
    for (const row of matchingRows().slice(0, 8)) {
      const item = document.createElement("div");
      item.id = "option-" + row[0];
      item.setAttribute("role", "option");
      item.style.cssText =
        "cursor:pointer;padding:11px 12px;border-radius:6px;font-size:15px;line-height:1.45";
      item.textContent = row.slice(0, 3).join(" · ");
      const index = box.childElementCount;
      item.onmouseenter = () => highlight(index);
      item.onmousedown = (e) => e.preventDefault();
      item.onclick = () => {
        query.value = row[0];
        filter();
      };
      box.append(item);
    }
    if (!box.childElementCount) return;
    box.hidden = false;
    box.scrollTop = 0;
    query.setAttribute("aria-expanded", "true");
    positionBox();
  }
  query.addEventListener("input", suggest);
  query.addEventListener("focus", suggest);
  query.addEventListener("click", suggest);
  query.addEventListener("blur", dismiss);
  query.form.addEventListener("reset", dismiss);
  window.addEventListener("resize", positionBox);
  document.addEventListener(
    "scroll",
    (e) => {
      if (e.target !== box) dismiss();
    },
    true,
  );
  query.addEventListener("keydown", (e) => {
    if (e.isComposing) return;
    if (e.key === "ArrowDown" || e.key === "ArrowUp") {
      if (box.hidden) suggest();
      const n = box.childElementCount;
      if (!n) return;
      e.preventDefault();
      highlight(
        e.key === "ArrowDown"
          ? (cursor + 1) % n
          : cursor <= 0
            ? n - 1
            : cursor - 1,
      );
      box.children[cursor].scrollIntoView({ block: "nearest" });
    } else if (!box.hidden && e.key === "Escape") {
      e.preventDefault();
      dismiss();
    } else if (!box.hidden && e.key === "Enter" && cursor >= 0) {
      e.preventDefault();
      box.children[cursor].click();
    }
  });
  function matchingRows() {
    const match = (id, v) => !$(id).selectedIndex || $(id).value === v;
    return rows.filter(
      (r) =>
        (!state || group(r) === state) &&
        match("#service", r[3]) &&
        match("#date", date(r)) &&
        match("#method", r[4]) &&
        norm(r.slice(0, 3).join(" ")).includes(norm($("#query").value)),
    );
  }
  function filter(reset = true) {
    dismiss();
    list = matchingRows();
    if (reset) {
      page = 1;
      picked.clear();
    }
    draw();
  }
  filter();
  $("#filters").onsubmit = (e) => {
    e.preventDefault();
    filter();
  };
  $("#filters").onreset = () => {
    if (new URLSearchParams(location.search).get("dashboard") === "payment") {
      location.assign(location.pathname);
      return;
    }
    state = 0;
    setTimeout(() => filter(), 0);
  };
  $("#booking").onchange = draw;
  $("#restore").onclick = () => {
    $("#booking").checked = true;
    draw();
  };
  host.onchange = (e) => {
    if (e.target.id === "all" || e.target.matches("tbody input")) {
      const ids =
        e.target.id === "all"
          ? current().map((r) => r[0])
          : [e.target.closest("tr").dataset.id];
      ids.forEach((id) =>
        e.target.checked ? picked.add(id) : picked.delete(id),
      );
      draw();
    }
  };
  const menu = $("#options");
  // Mở ngay dưới nút ba chấm; hết chỗ thì mở lên trên, không tràn khỏi màn hình.
  function placeMenu(button) {
    const r = button.getBoundingClientRect();
    const below = r.bottom + 4;
    const fits = below + menu.offsetHeight <= innerHeight - 8;
    menu.style.top = (fits ? below : Math.max(8, r.top - menu.offsetHeight - 4)) + "px";
    menu.style.left = Math.max(8, Math.min(r.right - menu.offsetWidth, innerWidth - menu.offsetWidth - 8)) + "px";
  }
  document.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!e.target.closest("#options,[data-more]")) menu.hidden = true;
    if (!b) return;
    const d = b.dataset;
    if ("tab" in d) {
      $("#service").value = services[Number(d.tab)];
      filter();
    }
    if ("state" in d) {
      state = +d.state;
      filter();
    }
    if ("page" in d) {
      page = +d.page;
      draw();
    }
    if ("eye" in d || "more" in d) {
      const r = rows.find((x) => x[0] === b.closest("tr").dataset.id);
      if ("eye" in d) {
        $("#code").textContent = r[0];
        $("dl").innerHTML = r
          .slice(1)
          .map(
            (v, i) =>
              "<dt>" +
              (["Mã đặt dịch vụ", "Khách hàng", "Loại dịch vụ"][i] ||
                labels[i + 1]) +
              "</dt><dd>" +
              escapeContent(v) +
              "</dd>",
          )
          .join("");
        openModal("details");
      } else {
        const wasOpen = !menu.hidden && active === r;
        active = r;
        menu.querySelectorAll("[data-action]").forEach(b=>b.hidden=!actions[r[0]]?.includes(b.dataset.action));
        menu.hidden = wasOpen;
        if (!wasOpen) {
          placeMenu(b);
          menu.querySelector('button:not([hidden])')?.focus({preventScroll:true});
        }
      }
    }
  });
  window.addEventListener("scroll", () => (menu.hidden = true), true);
  window.addEventListener("resize", () => (menu.hidden = true));
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") menu.hidden = true;
  });
  menu.onclick = async (e) => {
    const action = e.target.closest("button")?.dataset.action;
    if (!action || busy || !active || !actions[active[0]]?.includes(action)) return;
    let refundReference;
    if(action==='refund_done'){
      refundReference=window.prompt('Nhập mã đối soát hoàn tiền đã thực hiện:');
      if(!refundReference?.trim())return;
    }
    if(!window.confirm('Xác nhận thao tác cho giao dịch '+active[0]+'?'))return;
    const row = active;
    busy = true;
    draw();
    try {
      const res = await fetch(host.dataset.url, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify({ id: row[0], action, MaGiaoDichHoanTien:refundReference }),
      });
      const data = await res.json();
      if (!res.ok) throw Error(data.message || "Không thể cập nhật giao dịch.");
      row[6] = data.paid;
      row[7] = data.status;
      actions[row[0]]=data.actions;
      picked.delete(row[0]);
      dates();
      showToast(row[0] + " · " + row[7]);
    } catch (error) {
      showToast(error.message || "Không thể cập nhật. Hãy tải lại trang và thử lại.", true);
    } finally {
      busy = false;
      filter(false);
    }
  };
  const scope = () =>
    $("#selected").checked ? rows.filter((r) => picked.has(r[0])) : list;
  function preview() {
    $("#save").disabled = !scope().length;
    $("#save").textContent = "Xuất " + scope().length + " giao dịch";
  }
  $("#download").onchange = preview;
  $("#export").onclick = () => {
    $("#selected").disabled = !picked.size;
    $("[name=scope]").checked = true;
    $("#qty").textContent = picked.size + " dòng";
    $("#error").textContent = "";
    preview();
    openModal("download");
  };
  $("#save").onclick = async () => {
    if (!scope().length) return;
    const matrix = [labels, ...scope()].map((r) =>
      r.filter((_, i) => i < 8 && (!$("#only").checked || visible(i))),
    );
    if ($("#pdf").checked) {
      const table = document.createElement("table");
      const head = table.createTHead();
      const body = table.createTBody();
      for (const [index, row] of matrix.entries()) {
        const tr = (index === 0 ? head : body).insertRow();
        for (const val of row) tr.insertCell().textContent = val;
      }
      $("#print").replaceChildren(table);
      $("#download").close();
      window.print();
      return;
    }
    try {
      $("#save").disabled = true;
      if (!window.XLSX)
        await new Promise((resolve, reject) => {
          const s = document.createElement("script");
          s.src =
            "https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js";
          s.onload = resolve;
          s.onerror = reject;
          document.head.append(s);
        });
      const book = XLSX.utils.book_new(),
        sheet = XLSX.utils.aoa_to_sheet(matrix);
      sheet["!cols"] = matrix[0].map((_, i) => ({
        wch: Math.max(...matrix.map((r) => r[i].length)) + 5,
      }));
      XLSX.utils.book_append_sheet(book, sheet, "Thanh toán");
      XLSX.writeFile(book, "Thanh-toan.xlsx");
      $("#download").close();
      showToast("Xuất danh sách thành công.");
    } catch {
      $("#error").textContent =
        "Không tải được thư viện Excel. Kiểm tra kết nối rồi thử lại.";
    } finally {
      preview();
    }
  };
});

