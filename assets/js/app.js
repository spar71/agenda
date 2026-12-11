(function () {
  if ("serviceWorker" in navigator) {
    navigator.serviceWorker.register("sw.js").catch(function () {});
  }

  var main = document.getElementById("main");
  var startX = null;
  var startY = null;
  var swiped = false;

  if (main) {
    main.addEventListener("touchstart", function (event) {
      if (event.touches.length !== 1) return;
      startX = event.touches[0].clientX;
      startY = event.touches[0].clientY;
    }, { passive: true });

    main.addEventListener("touchend", function (event) {
      if (startX === null) return;
      var touch = event.changedTouches[0];
      var dx = touch.clientX - startX;
      var dy = touch.clientY - startY;
      startX = null;
      startY = null;
      if (Math.abs(dx) < 64 || Math.abs(dx) < Math.abs(dy) * 1.4) return;
      var url = dx < 0 ? main.dataset.next : main.dataset.prev;
      if (!url) return;
      swiped = true;
      window.location.href = url;
    }, { passive: true });
  }

  document.addEventListener("click", function (event) {
    if (!swiped) return;
    event.preventDefault();
    event.stopPropagation();
    swiped = false;
  }, true);

  document.addEventListener("keydown", function (event) {
    if (!main) return;
    if (event.target.closest("input, textarea, select, button")) return;
    if (event.key === "ArrowLeft" && main.dataset.prev) window.location.href = main.dataset.prev;
    if (event.key === "ArrowRight" && main.dataset.next) window.location.href = main.dataset.next;
  });

  function syncEventForm() {
    var form = document.getElementById("event-form");
    if (!form) return;
    var allDay = form.querySelector('[name="all_day"]');
    var times = document.getElementById("times");
    var recurrence = form.querySelector('[name="recurrence"]');
    var until = document.getElementById("until");
    if (allDay && times) times.hidden = allDay.checked;
    if (recurrence && until) until.hidden = recurrence.value === "none";
    var me = form.getAttribute("data-user-id") || "";
    var names = {};
    try { names = JSON.parse(form.getAttribute("data-names") || "{}"); } catch (error) { names = {}; }
    var existing = (form.getAttribute("data-existing-people") || "").split(",").filter(Boolean);
    var checked = [];
    form.querySelectorAll('[name="people[]"]:checked').forEach(function (box) { checked.push(box.value); });
    var others = checked.filter(function (id) {
      return id !== me && existing.indexOf(id) === -1;
    });
    var notice = document.getElementById("request-notice");
    var submit = document.getElementById("event-submit");
    if (notice && submit) {
      if (others.length) {
        var label = others.map(function (id) { return names[id] || ""; }).filter(Boolean);
        notice.hidden = false;
        notice.textContent = "Sera envoyé en demande à " + label.join(" et ");
        submit.textContent = "Envoyer la demande";
      } else {
        notice.hidden = true;
        notice.textContent = "";
        submit.textContent = "Enregistrer";
      }
    }
  }

  document.addEventListener("change", syncEventForm);
  syncEventForm();

  var copyButton = document.getElementById("copy-webcal");
  if (copyButton) {
    copyButton.addEventListener("click", function () {
      var url = copyButton.getAttribute("data-url") || "";
      var previous = copyButton.textContent;
      var done = function () {
        copyButton.textContent = "Lien copié";
        window.setTimeout(function () {
          copyButton.textContent = previous;
        }, 1600);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(done).catch(selectUrl);
      } else {
        selectUrl();
      }
      function selectUrl() {
        var box = document.getElementById("webcal-url");
        if (!box) return;
        box.focus();
        box.select();
      }
    });
  }

  function syncDriver() {
    var chosen = document.querySelector('[name="driver"]:checked');
    var mysql = document.getElementById("mysql-fields");
    if (!mysql || !chosen) return;
    mysql.hidden = chosen.value !== "mysql";
  }

  document.querySelectorAll('[name="driver"]').forEach(function (input) {
    input.addEventListener("change", syncDriver);
  });
  syncDriver();

  var qrBox = document.getElementById("qr");
  if (qrBox && typeof qrcode === "function") {
    var qr = qrcode(0, "M");
    qr.addData(qrBox.getAttribute("data-url") || "");
    qr.make();
    qrBox.innerHTML = qr.createSvgTag(4, 2);
  }
  var copyPublic = document.getElementById("copy-public");
  if (copyPublic) {
    copyPublic.addEventListener("click", function () {
      var url = copyPublic.getAttribute("data-url") || "";
      var previous = copyPublic.textContent;
      var done = function () {
        copyPublic.textContent = "Lien copié";
        window.setTimeout(function () { copyPublic.textContent = previous; }, 1600);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(done).catch(function () {});
      }
    });
  }

  function syncBookableSlots() {
    var boxes = document.querySelectorAll('input[name="people[]"]');
    var slots = document.querySelectorAll(".slot[data-free]");
    if (!boxes.length || !slots.length) return;
    var checked = [];
    boxes.forEach(function (box) {
      if (box.checked) checked.push(box.value);
    });
    slots.forEach(function (label) {
      var free = (label.getAttribute("data-free") || "").split(",").filter(Boolean);
      var ok = checked.length > 0 && checked.every(function (id) { return free.indexOf(id) !== -1; });
      label.hidden = !ok;
      var input = label.querySelector("input");
      if (!ok && input) input.checked = false;
    });
    document.querySelectorAll(".slot-day").forEach(function (day) {
      var visible = day.querySelectorAll(".slot:not([hidden])");
      day.hidden = visible.length === 0;
    });
  }
  document.querySelectorAll('input[name="people[]"]').forEach(function (box) {
    box.addEventListener("change", syncBookableSlots);
  });
  syncBookableSlots();

  var codeForm = document.getElementById("code-form");
  var codeField = document.getElementById("code-value");
  var keypad = document.getElementById("keypad");
  if (codeForm && codeField && keypad) {
    codeField.readOnly = true;
    keypad.addEventListener("click", function (event) {
      var button = event.target.closest("button");
      if (!button || button.type === "submit") return;
      var digit = button.getAttribute("data-digit");
      if (digit && codeField.value.length < 8) {
        codeField.value += digit;
      }
      if (button.getAttribute("data-key") === "clear") {
        codeField.value = codeField.value.slice(0, -1);
      }
    });
    codeForm.addEventListener("submit", function (event) {
      if (codeField.value.length < 4) {
        event.preventDefault();
      }
    });
  }
})();
