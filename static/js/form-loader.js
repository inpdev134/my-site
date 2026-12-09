(() => {
  "use strict";

  const form = document.querySelector(".request-form");
  if (!form) return;

  let ready = null;

  function loadRequestForm() {
    if (ready) return ready;

    ready = new Promise((resolve, reject) => {
      const script = document.createElement("script");
      script.src = "/js/request-form.js";
      script.async = true;
      script.onload = () => resolve();
      script.onerror = () => reject(new Error("Не удалось загрузить скрипт отправки."));
      document.head.appendChild(script);
    });

    return ready;
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    // Снимок полей ровно в момент нажатия кнопки «Отправить».
    const snapshot = new FormData(form);
    const endpoint = form.dataset.recallEndpoint || "/recall.php";

    try {
      await loadRequestForm();
      if (typeof window.inpdevRequestForm !== "function") {
        throw new Error("Обработчик формы не загружен.");
      }
      await window.inpdevRequestForm(form, snapshot, endpoint);
    } catch (error) {
      const box = document.createElement("p");
      box.className = "form-error";
      box.setAttribute("role", "alert");
      box.textContent = error && error.message ? error.message : "Не удалось отправить заявку.";
      form.appendChild(box);
    }
  });
})();
