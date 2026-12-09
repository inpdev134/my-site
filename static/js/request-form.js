(() => {
  "use strict";

  const PHONE_CALL_MESSAGE = "Поступит звонок с номера +7 (915) ***-**-91";
  let busy = false;

  function cloneFormData(source) {
    const copy = new FormData();
    for (const [key, value] of source.entries()) copy.append(key, value);
    return copy;
  }

  function clearError(form) {
    const old = form.querySelector(".form-error");
    if (old) old.remove();
  }

  function showError(form, message, errors = []) {
    clearError(form);
    const box = document.createElement("p");
    box.className = "form-error";
    box.setAttribute("role", "alert");
    box.textContent = [message].concat(errors).filter(Boolean).join(" ");
    form.appendChild(box);
  }

  async function postSnapshot(endpoint, snapshot) {
    const response = await fetch(endpoint, {
      method: "POST",
      body: snapshot,
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
    });

    let data = null;
    try {
      data = await response.json();
    } catch (_) {
      data = null;
    }

    if (!response.ok || !data || !data.ok) {
      const message = data && data.message ? data.message : "Не удалось отправить заявку.";
      const errors = data && Array.isArray(data.errors) ? data.errors : [];
      const err = new Error(message);
      err.errors = errors;
      throw err;
    }

    return data;
  }

  function makeLink(label, href, text, external = true) {
    const item = document.createElement("li");
    const name = document.createElement("span");
    name.textContent = label;
    const link = document.createElement("a");
    link.href = href;
    link.textContent = text;
    if (external) {
      link.target = "_blank";
      link.rel = "noopener";
    }
    item.append(name, link);
    return item;
  }

  function renderResult(form, data) {
    const wrap = document.createElement("div");
    wrap.className = "request-form-result";
    wrap.setAttribute("role", "status");

    const title = document.createElement("h3");
    title.textContent = "Заявка принята";
    const message = document.createElement("p");
    message.textContent = data.message || "Спасибо. Я посмотрю сообщение и отвечу.";

    if (data.message === PHONE_CALL_MESSAGE) message.className = "call-notice";
    wrap.append(title, message);

    if (data.showContacts && data.contacts) {
      message.textContent = data.message || "Мои контакты:";
      message.className = "";

      const list = document.createElement("ul");
      list.className = "contacts";
      const c = data.contacts;
      list.append(
        makeLink("Почта", "mailto:" + c.email, c.email, false),
        makeLink("Telegram", c.telegram_url, c.telegram_label),
        makeLink("MAX", c.max, c.max_label)
      );
      wrap.append(list);
    }

    form.replaceWith(wrap);
  }

  function renderError(form, error) {
    showError(form, error && error.message ? error.message : "Не удалось отправить заявку.", error && error.errors ? error.errors : []);
  }

  function askRecall() {
    return new Promise((resolve) => {
      const dialog = document.createElement("dialog");
      dialog.className = "recall-dialog";
      dialog.setAttribute("aria-labelledby", "recall-dialog-title");

      const title = document.createElement("p");
      title.id = "recall-dialog-title";
      title.className = "recall-dialog__question";
      title.textContent = "Хотите, чтобы я перезвонил по этому номеру?";

      const actions = document.createElement("div");
      actions.className = "recall-dialog__actions";

      const confirm = document.createElement("button");
      confirm.type = "button";
      confirm.className = "btn btn-accent";
      confirm.textContent = "Перезвонить";
      confirm.dataset.recallConfirm = "1";

      const cancel = document.createElement("button");
      cancel.type = "button";
      cancel.className = "btn btn-outline";
      cancel.textContent = "Отмена";
      cancel.dataset.recallCancel = "1";

      actions.append(confirm, cancel);
      dialog.append(title, actions);
      document.body.appendChild(dialog);

      let finished = false;
      function finish(value) {
        if (finished) return;
        finished = true;
        confirm.removeEventListener("click", onConfirm);
        cancel.removeEventListener("click", onCancel);
        dialog.removeEventListener("cancel", onCancelEvent);
        if (dialog.open) dialog.close();
        dialog.remove();
        resolve(value);
      }
      function onConfirm() { finish(true); }
      function onCancel() { finish(false); }
      function onCancelEvent(event) {
        event.preventDefault();
        finish(false);
      }

      confirm.addEventListener("click", onConfirm);
      cancel.addEventListener("click", onCancel);
      dialog.addEventListener("cancel", onCancelEvent);

      if (typeof dialog.showModal === "function") dialog.showModal();
      else dialog.setAttribute("open", "");
      confirm.focus();
    });
  }

  window.inpdevRequestForm = async function inpdevRequestForm(form, snapshot, endpoint) {
    if (busy) return;
    busy = true;
    clearError(form);

    const submit = form.querySelector('[type="submit"]');
    if (submit) submit.disabled = true;

    try {
      let result = await postSnapshot(endpoint, snapshot);

      if (result.needsRecall && result.contactType === "phone") {
        const recall = await askRecall();
        const finalSnapshot = cloneFormData(snapshot); // все поля на момент первого нажатия
        finalSnapshot.set("recall", recall ? "1" : "0");
        result = await postSnapshot(endpoint, finalSnapshot);
      }

      renderResult(form, result);
    } catch (error) {
      renderError(form, error);
    } finally {
      busy = false;
      if (submit) submit.disabled = false;
    }
  };
})();
