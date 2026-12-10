document.querySelectorAll(".complete-form").forEach(form => {
  form.addEventListener("submit", () => {
    const button = form.querySelector("button");
    if (button) {
      button.disabled = true;
      button.textContent = "Menyimpan…";
    }
  });
});

const manualPlanForm = document.querySelector(".manual-plan-form");

if (manualPlanForm) {
  const budget = Number(manualPlanForm.dataset.budget);
  const servings = Number(manualPlanForm.dataset.servings);
  const budgetPreview = document.getElementById("manual-budget-preview");
  const formatter = new Intl.NumberFormat("id-ID");

  function updateManualBudget() {
    const total = [...manualPlanForm.querySelectorAll("[data-manual-recipe]")].reduce((sum, select) => {
      const selectedOption = select.options[select.selectedIndex];
      return sum + Number(selectedOption.dataset.cost || 0) * servings;
    }, 0);

    const status = total > budget ? "Melebihi budget mingguan." : "Masih dalam budget mingguan.";
    budgetPreview.textContent =
      `Estimasi pilihan: Rp ${formatter.format(total)} dari budget mingguan Rp ${formatter.format(budget)} untuk ${servings} anggota. ${status}`;
    budgetPreview.classList.toggle("is-over-budget", total > budget);
  }

  manualPlanForm.addEventListener("change", event => {
    if (event.target.matches("[data-manual-recipe]")) {
      updateManualBudget();
    }
  });

  manualPlanForm.querySelectorAll("[data-use-suggestion]").forEach(button => {
    button.addEventListener("click", () => {
      const target = document.getElementById(button.dataset.target);
      if (target) {
        target.value = button.dataset.recipe;
        target.dispatchEvent(new Event("change", { bubbles: true }));
      }
    });
  });

  updateManualBudget();
}
