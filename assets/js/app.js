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
