(() => {
  const root = document.querySelector("[data-landing-builder]");
  if (!root) return;

  const initialNode = document.querySelector("[data-initial-sections]");
  const state = {
    sections: JSON.parse(initialNode?.textContent || "[]"),
    activeSection: 0,
    selectedId: null,
    dragging: null,
  };

  const tabs = root.querySelector("[data-section-tabs]");
  const stage = root.querySelector("[data-stage]");
  const jsonInput = root.querySelector("[data-builder-json]");
  const sectionName = root.querySelector("[data-section-name]");
  const sectionHeight = root.querySelector("[data-section-height]");
  const bgInputs = [...root.querySelectorAll("[data-background-input]")];
  const bgTrigger = root.querySelector("[data-background-trigger]");
  const inspector = root.querySelector("[data-component-inspector]");

  const uid = (prefix) => `${prefix}_${Math.random().toString(16).slice(2, 8)}`;
  const active = () => state.sections[state.activeSection];
  const selected = () => active()?.components?.find((item) => item.id === state.selectedId) || null;

  const defaultComponent = (type) => {
    const base = { id: uid("comp"), type, x: 60, y: 60, w: 300, h: 80, props: {} };
    if (type === "text") return { ...base, w: 560, h: 90, props: { text: "텍스트", fontSize: 36, color: "#111111", align: "center" } };
    if (type === "choice") return { ...base, x: 36, w: 648, h: 132, props: { eyebrow: "설명 문구", title: "상품명", price: "00만원", value: "[분류]상품명_00", badge: "" } };
    if (type === "name") return { ...base, w: 580, h: 58, props: { label: "이름" } };
    if (type === "phone") return { ...base, w: 580, h: 58, props: { label: "전화번호" } };
    if (type === "privacy") return { ...base, w: 580, h: 72, props: { label: "개인정보 수집 및 이용에 동의[필수]", name: "agree_privacy" } };
    if (type === "submit") return { ...base, w: 580, h: 82, props: { text: "선착순 혜택받기" } };
    if (type === "live") return { ...base, w: 580, h: 130, props: {} };
    return base;
  };

  const saveJson = () => {
    jsonInput.value = JSON.stringify(state.sections);
  };

  const componentHtml = (component) => {
    const props = component.props || {};
    if (component.type === "choice") {
      return `
        <label class="lp-choice">
          <input type="checkbox">
          <span class="lp-choice-box"></span>
          ${props.badge ? `<em>${escapeHtml(props.badge)}</em>` : ""}
          <span><small>${escapeHtml(props.eyebrow || "")}</small><strong>${escapeHtml(props.title || "상품명")}</strong></span>
          <b>${escapeHtml(props.price || "")}</b>
        </label>`;
    }
    if (component.type === "name" || component.type === "phone") {
      return `<label class="lp-input"><span>${escapeHtml(props.label || "입력")}</span><input type="${component.type === "phone" ? "tel" : "text"}" disabled></label>`;
    }
    if (component.type === "privacy") {
      return `<label class="lp-privacy"><input type="checkbox" checked disabled><span>${escapeHtml(props.label || "동의 항목")}</span></label>`;
    }
    if (component.type === "submit") {
      return `<button class="lp-submit" type="button">${escapeHtml(props.text || "신청하기")}</button>`;
    }
    if (component.type === "live") {
      return `<div class="lp-live"><ul><li>김** (010 - **** - 1970) 신청했습니다~!</li><li>전** (010 - **** - 2355) 신청했습니다~!</li></ul></div>`;
    }
    return `<div class="lp-text" style="font-size:${Number(props.fontSize || 32)}px;color:${escapeAttr(props.color || "#111")};text-align:${escapeAttr(props.align || "center")}">${escapeHtml(props.text || "텍스트").replace(/\n/g, "<br>")}</div>`;
  };

  const render = () => {
    const section = active();
    tabs.innerHTML = state.sections.map((item, index) => `
      <button type="button" class="${index === state.activeSection ? "is-active" : ""}" data-section-index="${index}">
        ${escapeHtml(item.name || `섹션 ${index + 1}`)}
      </button>
    `).join("");

    if (!section) {
      stage.innerHTML = "";
      return;
    }

    section.components ||= [];
    stage.style.height = `${Number(section.height || 900)}px`;
    stage.style.backgroundImage = section.background ? `url(/${section.background.replace(/^\/+/, "")})` : "";
    stage.classList.toggle("has-background", Boolean(section.background));
    stage.innerHTML = section.components.map((component) => `
      <div class="lb-comp ${component.id === state.selectedId ? "is-selected" : ""}" data-component-id="${component.id}" data-type="${component.type}" style="left:${Number(component.x || 0)}px;top:${Number(component.y || 0)}px;width:${Number(component.w || 100)}px;height:${Number(component.h || 50)}px">
        ${componentHtml(component)}
        <i data-resize></i>
      </div>
    `).join("");

    sectionName.value = section.name || "";
    sectionHeight.value = section.height || 900;
    renderInspector();
    saveJson();
  };

  const renderInspector = () => {
    const item = selected();
    if (!item) {
      inspector.innerHTML = `<h2>선택 컴포넌트</h2><div class="lb-empty-mini">캔버스에서 컴포넌트를 선택하세요.</div>`;
      return;
    }

    const props = item.props || {};
    const common = `
      <h2>${labelOf(item.type)}</h2>
      <div class="lb-quad">
        <label>X<input type="number" data-prop="x" value="${Number(item.x || 0)}"></label>
        <label>Y<input type="number" data-prop="y" value="${Number(item.y || 0)}"></label>
        <label>W<input type="number" data-prop="w" value="${Number(item.w || 100)}"></label>
        <label>H<input type="number" data-prop="h" value="${Number(item.h || 50)}"></label>
      </div>
    `;

    let fields = "";
    if (item.type === "choice") {
      fields = `
        <label>상단 설명<input type="text" data-prop-key="eyebrow" value="${escapeAttr(props.eyebrow || "")}"></label>
        <label>상품명<input type="text" data-prop-key="title" value="${escapeAttr(props.title || "")}"></label>
        <label>가격<input type="text" data-prop-key="price" value="${escapeAttr(props.price || "")}"></label>
        <label>전송값<input type="text" data-prop-key="value" value="${escapeAttr(props.value || "")}"></label>
        <label>뱃지<input type="text" data-prop-key="badge" placeholder="best, hot, only" value="${escapeAttr(props.badge || "")}"></label>
      `;
    } else if (item.type === "text") {
      fields = `
        <label>문구<textarea data-prop-key="text">${escapeHtml(props.text || "")}</textarea></label>
        <label>글자 크기<input type="number" data-prop-key="fontSize" value="${Number(props.fontSize || 32)}"></label>
        <label>색상<input type="color" data-prop-key="color" value="${escapeAttr(props.color || "#111111")}"></label>
        <label>정렬<select data-prop-key="align"><option value="left">왼쪽</option><option value="center">가운데</option><option value="right">오른쪽</option></select></label>
      `;
    } else if (item.type === "submit") {
      fields = `<label>버튼 문구<input type="text" data-prop-key="text" value="${escapeAttr(props.text || "")}"></label>`;
    } else if (item.type === "privacy") {
      fields = `
        <label>동의 문구<input type="text" data-prop-key="label" value="${escapeAttr(props.label || "")}"></label>
        <label>필드명<input type="text" data-prop-key="name" value="${escapeAttr(props.name || "agree_privacy")}"></label>
      `;
    } else if (item.type === "name" || item.type === "phone") {
      fields = `<label>라벨<input type="text" data-prop-key="label" value="${escapeAttr(props.label || "")}"></label>`;
    } else {
      fields = `<p class="lb-help">신청 현황은 공개 페이지에서 샘플 롤링 목록으로 표시됩니다.</p>`;
    }

    inspector.innerHTML = `${common}${fields}<button type="button" class="lb-danger" data-delete-component>컴포넌트 삭제</button>`;
    const align = inspector.querySelector('[data-prop-key="align"]');
    if (align) align.value = props.align || "center";
  };

  stage.addEventListener("pointerdown", (event) => {
    const compEl = event.target.closest("[data-component-id]");
    if (!compEl) return;
    const component = active().components.find((item) => item.id === compEl.dataset.componentId);
    if (!component) return;

    state.selectedId = component.id;
    const isResize = event.target.matches("[data-resize]");
    state.dragging = {
      id: component.id,
      mode: isResize ? "resize" : "move",
      startX: event.clientX,
      startY: event.clientY,
      x: Number(component.x || 0),
      y: Number(component.y || 0),
      w: Number(component.w || 100),
      h: Number(component.h || 50),
    };
    compEl.setPointerCapture(event.pointerId);
    render();
  });

  stage.addEventListener("pointermove", (event) => {
    if (!state.dragging) return;
    const component = active().components.find((item) => item.id === state.dragging.id);
    if (!component) return;
    const dx = event.clientX - state.dragging.startX;
    const dy = event.clientY - state.dragging.startY;
    if (state.dragging.mode === "resize") {
      component.w = Math.max(40, state.dragging.w + dx);
      component.h = Math.max(36, state.dragging.h + dy);
    } else {
      component.x = Math.max(0, Math.min(720 - Number(component.w || 100), state.dragging.x + dx));
      component.y = Math.max(0, Math.min(Number(active().height || 900) - Number(component.h || 50), state.dragging.y + dy));
    }
    render();
  });

  stage.addEventListener("pointerup", () => {
    state.dragging = null;
  });

  tabs.addEventListener("click", (event) => {
    const button = event.target.closest("[data-section-index]");
    if (!button) return;
    state.activeSection = Number(button.dataset.sectionIndex);
    state.selectedId = null;
    render();
  });

  root.querySelector("[data-add-section]").addEventListener("click", () => {
    state.sections.push({ id: uid("section"), name: `섹션 ${state.sections.length + 1}`, background: "", height: 900, components: [] });
    state.activeSection = state.sections.length - 1;
    state.selectedId = null;
    render();
  });

  root.querySelector("[data-remove-section]").addEventListener("click", () => {
    if (state.sections.length <= 1 || !confirm("현재 섹션을 삭제할까요?")) return;
    state.sections.splice(state.activeSection, 1);
    state.activeSection = Math.max(0, state.activeSection - 1);
    state.selectedId = null;
    render();
  });

  root.querySelectorAll("[data-add-component]").forEach((button) => {
    button.addEventListener("click", () => {
      const section = active();
      section.components.push(defaultComponent(button.dataset.addComponent));
      state.selectedId = section.components[section.components.length - 1].id;
      render();
    });
  });

  sectionName.addEventListener("input", () => {
    active().name = sectionName.value;
    render();
  });

  sectionHeight.addEventListener("input", () => {
    active().height = Math.max(320, Number(sectionHeight.value || 900));
    render();
  });

  bgTrigger.addEventListener("click", () => {
    bgInputs[state.activeSection]?.click();
  });

  bgInputs.forEach((input) => input.addEventListener("change", () => {
    const file = input.files?.[0];
    if (!file) return;
    const section = state.sections[Number(input.dataset.backgroundInput)];
    if (!section) return;
    section.background = URL.createObjectURL(file);
    render();
  }));

  inspector.addEventListener("input", (event) => {
    const item = selected();
    if (!item) return;
    const target = event.target;
    if (target.matches("[data-prop]")) {
      item[target.dataset.prop] = Number(target.value || 0);
    }
    if (target.matches("[data-prop-key]")) {
      item.props ||= {};
      const key = target.dataset.propKey;
      item.props[key] = target.type === "number" ? Number(target.value || 0) : target.value;
    }
    render();
  });

  inspector.addEventListener("click", (event) => {
    if (!event.target.matches("[data-delete-component]")) return;
    const section = active();
    section.components = section.components.filter((item) => item.id !== state.selectedId);
    state.selectedId = null;
    render();
  });

  root.addEventListener("submit", () => {
    state.sections.forEach((section) => {
      if (section.background.startsWith("blob:")) {
        section.background = "";
      }
    });
    saveJson();
  });

  function labelOf(type) {
    return { text: "텍스트", choice: "상품 체크박스", name: "이름 입력", phone: "전화번호 입력", privacy: "동의 체크", submit: "신청 버튼", live: "신청 현황" }[type] || "컴포넌트";
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }[char]));
  }

  function escapeAttr(value) {
    return escapeHtml(value);
  }

  if (!state.sections.length) {
    state.sections = [{ id: uid("section"), name: "섹션 1", background: "", height: 900, components: [] }];
  }
  render();
})();
