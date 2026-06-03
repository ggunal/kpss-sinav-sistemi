const form = document.querySelector('[data-exam-form]');

if (form) {
  const attemptId = form.dataset.attemptId;
  const deadline = Number(form.dataset.deadline) * 1000;
  const timer = document.querySelector('[data-timer]');
  const palette = document.querySelectorAll('[data-palette]');
  const finishUrl = form.dataset.finishUrl;
  const saveUrl = form.dataset.saveUrl;

  function updateTimer() {
    const remaining = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
    const minutes = Math.floor(remaining / 60).toString().padStart(2, '0');
    const seconds = (remaining % 60).toString().padStart(2, '0');
    timer.textContent = `${minutes}:${seconds}`;
    if (remaining <= 0) {
      form.action = finishUrl;
      form.submit();
    }
  }

  function syncPalette() {
    palette.forEach((button) => {
      const qid = button.dataset.palette;
      const checked = form.querySelector(`input[name="answers[${qid}]"]:checked`);
      const marked = form.querySelector(`input[name="marked[${qid}]"]`);
      button.classList.toggle('answered', Boolean(checked));
      button.classList.toggle('marked', Boolean(marked && marked.checked));
    });
  }

  async function autosave() {
    const body = new FormData(form);
    body.append('attempt_id', attemptId);
    await fetch(saveUrl, { method: 'POST', body });
  }

  form.addEventListener('change', syncPalette);
  document.querySelectorAll('[data-jump]').forEach((button) => {
    button.addEventListener('click', () => {
      document.getElementById(`q-${button.dataset.jump}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  setInterval(updateTimer, 1000);
  setInterval(autosave, 30000);
  updateTimer();
  syncPalette();
}
