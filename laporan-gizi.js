const chartElement = document.getElementById("report-chart");
const chartDataElement = document.getElementById("chart-data");
const metricSelect = document.getElementById("metric");

if (chartElement && chartDataElement && metricSelect) {
  const chartData = JSON.parse(chartDataElement.textContent);
  const metricConfig = {
    calories: { unit: "kkal", format: value => Math.round(value).toLocaleString("id-ID") },
    protein: { unit: "g", format: value => value.toLocaleString("id-ID", { maximumFractionDigits: 1 }) },
    budget: { unit: "Rp", format: value => Math.round(value).toLocaleString("id-ID") }
  };

  function renderChart() {
    const metric = metricSelect.value;
    const config = metricConfig[metric];
    const maximum = Math.max(...chartData.map(item => item[metric]), 0);

    chartElement.replaceChildren();
    chartData.forEach(item => {
      const column = document.createElement("div");
      column.className = "chart-column";

      const value = document.createElement("span");
      value.className = "chart-value";
      value.textContent = `${config.format(item[metric])} ${config.unit}`;

      const track = document.createElement("div");
      track.className = "chart-track";
      track.setAttribute("aria-hidden", "true");

      const bar = document.createElement("div");
      bar.className = "chart-bar";
      bar.style.height = maximum > 0 ? `${Math.max((item[metric] / maximum) * 100, 2)}%` : "0%";
      track.append(bar);

      const label = document.createElement("span");
      label.className = "chart-label";
      label.textContent = item.label;

      column.append(value, track, label);
      chartElement.append(column);
    });

    chartElement.setAttribute(
      "aria-label",
      `Grafik ${config.unit} per ${chartData.length === 1 ? "tanggal" : "hari"}`
    );
  }

  metricSelect.addEventListener("change", renderChart);
  renderChart();
}
