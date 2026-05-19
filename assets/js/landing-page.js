(() => {
  const form = document.querySelector("[data-landing-form]");
  if (!form) return;

  const fitSections = () => {
    const pageWidth = Math.min(720, form.clientWidth || window.innerWidth);
    const scale = pageWidth / 720;
    document.querySelectorAll(".lp-section").forEach((section) => {
      const canvas = section.querySelector(".lp-section-canvas");
      const baseHeight = Number(section.dataset.baseHeight || 0);
      section.style.height = `${baseHeight * scale}px`;
      canvas.style.transform = `scale(${scale})`;
    });
  };

  fitSections();
  window.addEventListener("resize", fitSections);

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const choices = form.querySelectorAll('input[name="choices[]"]:checked');
    if (!choices.length) {
      alert("시술 항목을 선택해주세요.");
      return;
    }

    const name = form.querySelector('input[name="name"]');
    const phone = form.querySelector('input[name="phone"]');
    if (!name?.value.trim()) {
      alert("이름을 입력해주세요.");
      name?.focus();
      return;
    }
    if (!phone?.value.trim()) {
      alert("전화번호를 입력해주세요.");
      phone?.focus();
      return;
    }

    const privacy = form.querySelector('input[name="agree_privacy"]');
    if (privacy && !privacy.checked) {
      alert("개인정보 수집 및 이용에 동의해주세요.");
      return;
    }

    const submit = form.querySelector(".lp-submit");
    submit?.setAttribute("disabled", "disabled");

    try {
      const response = await fetch(form.action, {
        method: "POST",
        body: new FormData(form),
        headers: { Accept: "application/json" },
      });
      const result = await response.json();
      alert(result.message || (result.result ? "신청이 완료되었습니다." : "처리 중 오류가 발생했습니다."));
      if (result.result) form.reset();
    } catch (error) {
      alert("처리 중 오류가 발생했습니다.");
    } finally {
      submit?.removeAttribute("disabled");
    }
  });
})();
