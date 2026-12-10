const estimateOutput = document.getElementById("calorie-estimate");

if (estimateOutput) {
  const birthDateInput = document.getElementById("birth-date");
  const genderInput = document.getElementById("member-gender");
  const heightInput = document.getElementById("member-height");
  const weightInput = document.getElementById("member-weight");
  const activityInput = document.getElementById("member-activity");
  const budgetInput = document.getElementById("weekly-budget");
  const budgetCategory = document.getElementById("budget-category");
  const activityFactors = {
    sedentary: 1.2,
    light: 1.375,
    moderate: 1.55,
    very_active: 1.725
  };

  function updateCalorieEstimate() {
    if (!birthDateInput.value || !heightInput.value || !weightInput.value) {
      estimateOutput.textContent = "Isi tanggal lahir, tinggi, dan berat untuk melihat estimasi kebutuhan energi dewasa.";
      return;
    }

    const birthDate = new Date(`${birthDateInput.value}T00:00:00`);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const birthdayPending = today.getMonth() < birthDate.getMonth()
      || (today.getMonth() === birthDate.getMonth() && today.getDate() < birthDate.getDate());
    if (birthdayPending) age -= 1;

    if (age < 18) {
      estimateOutput.textContent = "Rumus Mifflin–St Jeor ditujukan untuk orang dewasa dan tidak digunakan untuk anak/remaja. Mintalah panduan tenaga kesehatan.";
      return;
    }
    if (genderInput.value === "unspecified") {
      estimateOutput.textContent = "Pilih jenis kelamin untuk menghitung estimasi Mifflin–St Jeor.";
      return;
    }

    const sexAdjustment = genderInput.value === "male" ? 5 : genderInput.value === "female" ? -161 : -78;
    const bmr = (10 * Number(weightInput.value))
      + (6.25 * Number(heightInput.value))
      - (5 * age)
      + sexAdjustment;
    const tdee = bmr * (activityFactors[activityInput.value] || 1.2);
    const format = new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 });

    estimateOutput.textContent = `Estimasi kebutuhan energi dasar: ${format.format(bmr)} kkal/hari; dengan aktivitas: sekitar ${format.format(tdee)} kkal/hari. Ini perkiraan umum, bukan target medis.`;
  }

  function updateBudget() {
    const budget = Number(budgetInput.value);
    if (!Number.isFinite(budget) || budget <= 0) {
      budgetCategory.textContent = "Masukkan nominal anggaran dalam Rupiah.";
      return;
    }

    const clamped = Math.min(2000000, Math.max(300000, Math.round(budget)));
    if (clamped !== budget) {
      budgetInput.value = String(clamped);
    }

    const format = new Intl.NumberFormat("id-ID");
    if (clamped < 500000) {
      budgetCategory.textContent = `Sangat hemat · Rp ${format.format(clamped)} per minggu.`;
    } else if (clamped <= 900000) {
      budgetCategory.textContent = `Hemat · Rp ${format.format(clamped)} per minggu.`;
    } else if (clamped <= 1500000) {
      budgetCategory.textContent = `Seimbang · Rp ${format.format(clamped)} per minggu.`;
    } else {
      budgetCategory.textContent = `Bebas · Rp ${format.format(clamped)} per minggu.`;
    }
  }

  [birthDateInput, genderInput, heightInput, weightInput, activityInput]
    .forEach(input => input.addEventListener("input", updateCalorieEstimate));
  [genderInput, activityInput].forEach(input => input.addEventListener("change", updateCalorieEstimate));
  budgetInput.addEventListener("change", updateBudget);
  updateCalorieEstimate();
  updateBudget();
}
