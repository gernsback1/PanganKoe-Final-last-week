const chatForm = document.getElementById("chat-form");

if (chatForm) {
  const chatInput = document.getElementById("chat-input");
  const chatMessages = document.getElementById("chat-messages");
  const chatError = document.getElementById("chat-error");
  const chatSend = document.getElementById("chat-send");
  const quota = document.getElementById("chat-quota");
  const csrf = document.getElementById("chat-csrf").value;

  function appendMessage(role, text) {
    const message = document.createElement("article");
    message.className = `chat-message ${role === "user" ? "message-user" : "message-assistant"}`;
    const label = document.createElement("span");
    label.textContent = role === "user" ? "Kamu" : "PanganKoe · Panduan dasar";
    const content = document.createElement("p");
    content.textContent = text;
    message.append(label, content);
    chatMessages.append(message);
    message.scrollIntoView({ block: "nearest", behavior: "smooth" });
  }

  async function sendMessage(message) {
    chatError.hidden = true;
    chatError.textContent = "";
    chatSend.disabled = true;
    appendMessage("user", message);
    chatInput.value = "";

    try {
      const response = await fetch("api/chat.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrf,
          Accept: "application/json"
        },
        body: JSON.stringify({ message })
      });
      const payload = await response.json();
      if (!response.ok) {
        if (response.status === 429) {
          quota.textContent = "0";
          chatSend.disabled = true;
        }
        throw new Error(payload.error || "Pesan belum dapat dikirim.");
      }
      appendMessage("assistant", payload.answer);
      quota.textContent = String(payload.remaining);
      chatSend.disabled = payload.remaining <= 0;
    } catch (error) {
      chatError.textContent = error.message || "Terjadi kendala jaringan.";
      chatError.hidden = false;
      chatSend.disabled = false;
    }
  }

  chatForm.addEventListener("submit", event => {
    event.preventDefault();
    const message = chatInput.value.trim();
    if (message) {
      sendMessage(message);
    }
  });

  document.querySelectorAll("[data-prompt]").forEach(button => {
    button.addEventListener("click", () => {
      if (!chatSend.disabled) {
        sendMessage(button.dataset.prompt);
      }
    });
  });
}
