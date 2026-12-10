const authOnlyLinks = document.querySelectorAll("[data-auth-only]");
const anonymousLinks = document.querySelectorAll("[data-auth-anonymous]");

if (authOnlyLinks.length > 0 || anonymousLinks.length > 0) {
  fetch("auth-status.php", {
    credentials: "same-origin",
    headers: { Accept: "application/json" }
  })
    .then(response => {
      if (!response.ok) {
        throw new Error(`Pemeriksaan sesi gagal: HTTP ${response.status}`);
      }
      return response.json();
    })
    .then(session => {
      if (session.is_authenticated === true) {
        authOnlyLinks.forEach(link => link.removeAttribute("hidden"));
        anonymousLinks.forEach(link => link.setAttribute("hidden", ""));
      } else {
        anonymousLinks.forEach(link => link.removeAttribute("hidden"));
      }
    })
    .catch(error => {
      console.error("Tautan laporan tetap disembunyikan.", error);
    });
}
