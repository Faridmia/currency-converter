// wccc-modules.js
const WCCC = (function () {
  // private/helper functions
  function formatNumber(num) {
    try {
      return new Intl.NumberFormat(undefined, {
        maximumFractionDigits: 6,
      }).format(num);
    } catch {
      return String(num);
    }
  }

  function renderResult(node, text) {
    node.innerHTML = `<div class="wccc-status">${text}</div>`;
  }

  function swapValues(fromEl, toEl) {
    const temp = fromEl.value;
    fromEl.value = toEl.value;
    toEl.value = temp;
  }

  async function handleConversion(card, endpoint, nonce) {
    const amount = parseFloat(card.querySelector(".wccc-amount").value || "0");
    const from = card.querySelector(".wccc-from").value;
    const to = card.querySelector(".wccc-to").value;
    const result = card.querySelector(".wccc-result");

    renderResult(result, "Please wait...");

    try {
      const res = await fetch(endpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-WP-Nonce": nonce,
        },
        body: JSON.stringify({ from, to, amount }),
      });

      const data = await res.json();

      if (data.status === 2) {
        renderResult(
          result,
          `You will get: <strong>${Number(data.converted).toFixed(
            2
          )}</strong> (rate: ${Number(data.rate).toFixed(2)})`
        );
      } else {
        renderResult(result, "Unable to fetch rate. Please try again later.");
      }
    } catch {
      renderResult(result, "Network error. Please try again.");
    }
  }

  // public init function
  function init({ endpoint, nonce }) {
    document.addEventListener("click", (e) => {
      const card = e.target.closest(".wccc-card");
      if (!card) return;

      if (e.target.classList.contains("wccc-submit")) {
        handleConversion(card, endpoint, nonce);
      }

      if (e.target.classList.contains("wccc-swap")) {
        swapValues(
          card.querySelector(".wccc-from"),
          card.querySelector(".wccc-to")
        );
      }
    });
  }

  // expose only init
  return {
    init,
  };
})();

WCCC.init({
  endpoint: window.wcccRest.endpoint,
  nonce: window.wcccRest.nonce,
});
