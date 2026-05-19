document.addEventListener('DOMContentLoaded', () => {
  const contractStart = document.querySelector('[data-contract-start]');
  const contractEnd = document.querySelector('[data-contract-end]');
  if (contractStart && contractEnd) {
    const syncContractDates = (source) => {
      contractEnd.min = contractStart.value || '';
      contractStart.max = contractEnd.value || '';
      if (contractStart.value && contractEnd.value && contractStart.value > contractEnd.value) {
        if (source === contractStart) {
          contractEnd.value = contractStart.value;
        } else {
          contractStart.value = contractEnd.value;
        }
      }
      contractEnd.min = contractStart.value || '';
      contractStart.max = contractEnd.value || '';
    };

    contractStart.addEventListener('change', () => syncContractDates(contractStart));
    contractEnd.addEventListener('change', () => syncContractDates(contractEnd));
    syncContractDates();
  }

  const setInputFile = (input, blob, fileName) => {
    const file = new File([blob], fileName, { type: blob.type || 'image/jpeg' });
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
  };

  const setPreview = (input, url) => {
    const holder = input.closest('[data-edit-image-card], .image-field');
    if (!holder) return;
    const preview = holder.querySelector('img');
    const empty = holder.querySelector('.edit-image-empty');

    if (preview) {
      preview.src = url;
      return;
    }

    const img = document.createElement('img');
    img.src = url;
    img.alt = '';
    if (empty) {
      empty.replaceWith(img);
      return;
    }

    const fileButton = holder.querySelector('.edit-file-button');
    if (fileButton) {
      holder.insertBefore(img, fileButton);
    } else {
      holder.appendChild(img);
    }
  };

  document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const mainSlider = gallery.querySelector('[data-gallery-main]');
    const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
    const effect = gallery.dataset.galleryEffect || 'slide';
    const safeEffect = ['slide', 'fade', 'cube', 'flip', 'creative'].includes(effect) ? effect : 'slide';
    const mobileSafeEffect = window.matchMedia('(max-width: 820px)').matches && !['slide', 'fade'].includes(safeEffect)
      ? 'slide'
      : safeEffect;
    const slides = Array.from(gallery.querySelectorAll('.swiper-slide'));

    const setActiveThumb = (activeIndex) => {
      thumbs.forEach((item, index) => {
        const isActive = index === activeIndex;
        item.classList.toggle('is-active', isActive);
        item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
    };

    const fallbackTransform = (index, activeIndex) => {
      const delta = index - activeIndex;
      if (delta === 0) return 'translate3d(0, 0, 0) scale(1) rotateY(0deg)';
      if (mobileSafeEffect === 'fade') return 'translate3d(0, 0, 0) scale(1.025) rotateY(0deg)';
      if (mobileSafeEffect === 'cube' || mobileSafeEffect === 'flip') {
        return `translate3d(${delta > 0 ? 10 : -10}%, 0, 0) scale(.98) rotateY(${delta > 0 ? -12 : 12}deg)`;
      }
      if (mobileSafeEffect === 'creative') {
        return `translate3d(${delta > 0 ? 18 : -18}%, 0, 0) scale(.96) rotateY(0deg)`;
      }
      return `translate3d(${delta > 0 ? 100 : -100}%, 0, 0) scale(1) rotateY(0deg)`;
    };

    const applyFallbackSlide = (activeIndex) => {
      gallery.dataset.fallbackActive = String(activeIndex);
      slides.forEach((slide, index) => {
        const isActive = index === activeIndex;
        slide.classList.toggle('is-active', isActive);
        slide.style.opacity = isActive ? '1' : '0';
        slide.style.pointerEvents = isActive ? 'auto' : 'none';
        slide.style.zIndex = isActive ? '2' : '1';
        slide.style.transform = fallbackTransform(index, activeIndex);
      });
      setActiveThumb(activeIndex);
    };

    let swiper = null;
    if (mainSlider && window.Swiper) {
      swiper = new Swiper(mainSlider, {
        effect: mobileSafeEffect,
        speed: 520,
        loop: false,
        grabCursor: true,
        slidesPerView: 1,
        centeredSlides: true,
        observer: true,
        observeParents: true,
        resizeObserver: true,
        watchSlidesProgress: true,
        fadeEffect: {
          crossFade: true
        },
        cubeEffect: {
          shadow: false,
          slideShadows: false
        },
        flipEffect: {
          slideShadows: false,
          limitRotation: true
        },
        creativeEffect: {
          prev: {
            shadow: false,
            translate: ['-18%', 0, -120],
            opacity: 0
          },
          next: {
            shadow: false,
            translate: ['18%', 0, -120],
            opacity: 0
          }
        },
        on: {
          slideChange(instance) {
            setActiveThumb(instance.activeIndex);
          }
        }
      });
    } else if (mainSlider && slides.length) {
      gallery.classList.add('is-fallback-gallery');
      applyFallbackSlide(0);
    }

    thumbs.forEach((thumb) => {
      thumb.addEventListener('click', () => {
        const index = Number.parseInt(thumb.dataset.slideIndex || '0', 10);
        if (swiper) {
          swiper.slideTo(index);
          return;
        }

        applyFallbackSlide(index);
      });
    });
  });

  const sortableList = document.querySelector('[data-sortable-list]');
  const sortOrderInput = document.querySelector('#sortOrder');
  let draggedRow = null;

  const updateOrder = () => {
    if (!sortableList || !sortOrderInput) return;
    sortOrderInput.value = Array.from(sortableList.querySelectorAll('[data-sort-id]'))
      .map((row) => row.dataset.sortId)
      .join(',');
  };

  if (sortableList) {
    sortableList.addEventListener('dragstart', (event) => {
      draggedRow = event.target.closest('[data-sort-id]');
      if (!draggedRow) return;
      draggedRow.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
    });

    sortableList.addEventListener('dragend', () => {
      if (draggedRow) draggedRow.classList.remove('is-dragging');
      draggedRow = null;
      updateOrder();
    });

    sortableList.addEventListener('dragover', (event) => {
      event.preventDefault();
      const row = event.target.closest('[data-sort-id]');
      if (!draggedRow || !row || row === draggedRow) return;

      const rect = row.getBoundingClientRect();
      const insertAfter = event.clientY > rect.top + rect.height / 2;
      sortableList.insertBefore(draggedRow, insertAfter ? row.nextSibling : row);
    });

    updateOrder();
  }

  const imageSort = document.querySelector('[data-edit-image-sort]');
  let draggedImageCard = null;

  const updateImageBadges = () => {
    if (!imageSort) return;
    imageSort.querySelectorAll('[data-edit-image-card]').forEach((card, index) => {
      const badge = card.querySelector('.edit-image-card__badge');
      if (badge) badge.textContent = index === 0 ? '메인' : `이미지 ${index + 1}`;
    });
  };

  if (imageSort) {
    const clearDropTargets = () => {
      imageSort.querySelectorAll('.is-drop-target').forEach((card) => {
        card.classList.remove('is-drop-target');
      });
    };

    imageSort.addEventListener('dragstart', (event) => {
      draggedImageCard = event.target.closest('[data-edit-image-card]');
      if (!draggedImageCard) return;
      draggedImageCard.classList.add('is-dragging');
      imageSort.classList.add('is-sorting');
      event.dataTransfer.effectAllowed = 'move';
    });

    imageSort.addEventListener('dragend', () => {
      if (draggedImageCard) draggedImageCard.classList.remove('is-dragging');
      draggedImageCard = null;
      imageSort.classList.remove('is-sorting');
      clearDropTargets();
      updateImageBadges();
    });

    imageSort.addEventListener('dragover', (event) => {
      event.preventDefault();
      const card = event.target.closest('[data-edit-image-card]');
      if (!draggedImageCard || !card || card === draggedImageCard) return;

      clearDropTargets();
      card.classList.add('is-drop-target');
      const rect = card.getBoundingClientRect();
      const insertAfter = event.clientX > rect.left + rect.width / 2;
      imageSort.insertBefore(draggedImageCard, insertAfter ? card.nextSibling : card);
    });

    imageSort.addEventListener('dragleave', (event) => {
      if (!imageSort.contains(event.relatedTarget)) {
        clearDropTargets();
      }
    });

    imageSort.addEventListener('change', (event) => {
      const input = event.target.closest('input[type="file"]');
      if (!input || input.dataset.cropAspect || !input.files || !input.files[0]) return;
      const card = input.closest('[data-edit-image-card], .image-field');
      if (!card) return;
      const preview = card.querySelector('img');
      const empty = card.querySelector('.edit-image-empty');
      const url = URL.createObjectURL(input.files[0]);

      if (preview) {
        preview.src = url;
      } else {
        const img = document.createElement('img');
        img.src = url;
        img.alt = '';
        if (empty) {
          empty.replaceWith(img);
        } else {
          const fileButton = card.querySelector('.edit-file-button');
          if (fileButton) {
            card.insertBefore(img, fileButton);
          } else {
            card.appendChild(img);
          }
        }
      }
    });
  }

  document.querySelectorAll('.image-field input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
      if (input.dataset.cropAspect || !input.files || !input.files[0]) return;
      const field = input.closest('.image-field');
      if (!field) return;
      const preview = field.querySelector('img');
      const url = URL.createObjectURL(input.files[0]);
      if (preview) {
        preview.src = url;
      } else {
        const img = document.createElement('img');
        img.src = url;
        img.alt = '';
        const fileButton = field.querySelector('.edit-file-button');
        if (fileButton) {
          field.insertBefore(img, fileButton);
        } else {
          field.appendChild(img);
        }
      }
    });
  });

  document.querySelectorAll('.surgery-picker label').forEach((field) => {
    const categorySelect = field.querySelector('[data-surgery-category]');
    const nameSelect = field.querySelector('[data-surgery-name]');
    const customInput = field.querySelector('input[type="text"]');
    if (!categorySelect || !nameSelect || !customInput) return;

    const syncNameOptions = () => {
      const selectedCategory = categorySelect.value;
      let selectedStillVisible = nameSelect.value === '';

      Array.from(nameSelect.options).forEach((option) => {
        if (!option.value) {
          option.hidden = false;
          return;
        }
        const isVisible = !selectedCategory || option.dataset.category === selectedCategory;
        option.hidden = !isVisible;
        if (option.selected && isVisible) {
          selectedStillVisible = true;
        }
      });

      Array.from(nameSelect.querySelectorAll('optgroup')).forEach((group) => {
        group.hidden = Boolean(selectedCategory) && group.dataset.category !== selectedCategory;
      });

      if (!selectedStillVisible) {
        nameSelect.value = '';
      }
    };

    categorySelect.addEventListener('change', syncNameOptions);

    nameSelect.addEventListener('change', () => {
      const selected = nameSelect.options[nameSelect.selectedIndex];
      const rawValue = nameSelect.value || '';
      customInput.value = rawValue ? selected.textContent.trim() : '';
      if (rawValue.includes('|')) {
        categorySelect.value = rawValue.split('|')[0];
        syncNameOptions();
      }
      customInput.focus();
    });

    if (!categorySelect.value && nameSelect.value.includes('|')) {
      categorySelect.value = nameSelect.value.split('|')[0];
    }
    syncNameOptions();
  });

  const cropModal = document.querySelector('[data-crop-modal]');
  if (cropModal) {
    const cropDialog = cropModal.querySelector('.crop-dialog');
    const stage = cropModal.querySelector('[data-crop-stage]');
    const cropImage = cropModal.querySelector('[data-crop-image]');
    const cropFrame = cropModal.querySelector('[data-crop-frame]');
    const zoomInput = cropModal.querySelector('[data-crop-zoom]');
    const freeInput = cropModal.querySelector('[data-crop-free]');
    const ratioLabel = cropModal.querySelector('[data-crop-ratio-label]');
    let activeInput = null;
    let sourceImage = null;
    let sourceCanvas = null;
    let objectUrl = '';
    let aspect = 1;
    let outputWidth = 800;
    let outputHeight = 800;
    let scale = 1;
    let minScale = 1;
    let offsetX = 0;
    let offsetY = 0;
    let rotation = 0;
    let dragStart = null;
    let cropRect = null;

    const clampOffsets = () => {
      if (!sourceImage || !cropRect) return;
      if (freeInput.checked) return;
      const drawnWidth = sourceImage.width * scale;
      const drawnHeight = sourceImage.height * scale;
      const minX = cropRect.x + cropRect.width - drawnWidth;
      const maxX = cropRect.x;
      const minY = cropRect.y + cropRect.height - drawnHeight;
      const maxY = cropRect.y;
      offsetX = drawnWidth <= cropRect.width ? cropRect.x + (cropRect.width - drawnWidth) / 2 : Math.min(maxX, Math.max(minX, offsetX));
      offsetY = drawnHeight <= cropRect.height ? cropRect.y + (cropRect.height - drawnHeight) / 2 : Math.min(maxY, Math.max(minY, offsetY));
    };

    const renderCrop = () => {
      if (!sourceImage || !cropRect) return;
      clampOffsets();
      cropImage.style.width = `${sourceImage.width * scale}px`;
      cropImage.style.height = `${sourceImage.height * scale}px`;
      cropImage.style.transform = `translate(${offsetX}px, ${offsetY}px)`;
      cropFrame.style.left = `${cropRect.x}px`;
      cropFrame.style.top = `${cropRect.y}px`;
      cropFrame.style.width = `${cropRect.width}px`;
      cropFrame.style.height = `${cropRect.height}px`;
    };

    const buildCropRect = () => {
      const rect = stage.getBoundingClientRect();
      const padding = 36;
      let width = rect.width - padding * 2;
      let height = width / aspect;
      if (height > rect.height - padding * 2) {
        height = rect.height - padding * 2;
        width = height * aspect;
      }
      cropRect = {
        x: (rect.width - width) / 2,
        y: (rect.height - height) / 2,
        width,
        height
      };
    };

    const resetCrop = () => {
      if (!sourceImage || !cropRect) return;
      minScale = Math.max(cropRect.width / sourceImage.width, cropRect.height / sourceImage.height);
      scale = minScale;
      zoomInput.min = String(minScale);
      zoomInput.max = String(minScale * 3);
      zoomInput.step = String(minScale / 100);
      zoomInput.value = String(scale);
      offsetX = cropRect.x + (cropRect.width - sourceImage.width * scale) / 2;
      offsetY = cropRect.y + (cropRect.height - sourceImage.height * scale) / 2;
      renderCrop();
    };

    const closeCrop = (clearInput = false) => {
      cropModal.hidden = true;
      document.body.classList.remove('is-crop-open');
      if (objectUrl) URL.revokeObjectURL(objectUrl);
      objectUrl = '';
      cropImage.src = '';
      cropImage.removeAttribute('style');
      cropFrame.removeAttribute('style');
      cropModal.classList.remove('is-circle-crop');
      if (clearInput && activeInput) activeInput.value = '';
      cropModal._baseImage = null;
      activeInput = null;
      sourceImage = null;
      sourceCanvas = null;
      cropRect = null;
      rotation = 0;
      freeInput.checked = false;
    };

    const buildRotatedSource = (image, degrees) => {
      const normalized = ((degrees % 360) + 360) % 360;
      const canvas = document.createElement('canvas');
      const swaps = normalized === 90 || normalized === 270;
      canvas.width = swaps ? image.naturalHeight : image.naturalWidth;
      canvas.height = swaps ? image.naturalWidth : image.naturalHeight;
      const ctx = canvas.getContext('2d');
      ctx.translate(canvas.width / 2, canvas.height / 2);
      ctx.rotate(normalized * Math.PI / 180);
      ctx.drawImage(image, -image.naturalWidth / 2, -image.naturalHeight / 2);
      return canvas;
    };

    const loadSourceFromRotation = (baseImage) => {
      sourceCanvas = buildRotatedSource(baseImage, rotation);
      sourceImage = {
        width: sourceCanvas.width,
        height: sourceCanvas.height,
        element: sourceCanvas
      };
      cropImage.src = sourceCanvas.toDataURL('image/jpeg', 0.92);
      window.requestAnimationFrame(() => {
        buildCropRect();
        resetCrop();
      });
    };

    const openCrop = (input) => {
      const file = input.files && input.files[0];
      if (!file) return;
      closeCrop(false);
      activeInput = input;
      aspect = parseFloat(input.dataset.cropAspect || '1') || 1;
      outputWidth = parseInt(input.dataset.cropWidth || '800', 10);
      outputHeight = parseInt(input.dataset.cropHeight || String(Math.round(outputWidth / aspect)), 10);
      ratioLabel.textContent = aspect === 1 ? '권장 비율 1:1' : '권장 비율 3:4';
      cropModal.classList.toggle('is-circle-crop', aspect === 1);
      freeInput.checked = false;
      rotation = 0;
      objectUrl = URL.createObjectURL(file);
      const baseImage = new Image();
      baseImage.onload = () => {
        cropModal.hidden = false;
        document.body.classList.add('is-crop-open');
        cropModal._baseImage = baseImage;
        loadSourceFromRotation(baseImage);
      };
      baseImage.src = objectUrl;
    };

    document.querySelectorAll('input[type="file"][data-crop-aspect]').forEach((input) => {
      input.addEventListener('change', () => openCrop(input));
    });

    zoomInput.addEventListener('input', () => {
      if (!sourceImage || !cropRect) return;
      const previousScale = scale;
      const centerX = cropRect.x + cropRect.width / 2;
      const centerY = cropRect.y + cropRect.height / 2;
      scale = parseFloat(zoomInput.value);
      offsetX = centerX - ((centerX - offsetX) / previousScale) * scale;
      offsetY = centerY - ((centerY - offsetY) / previousScale) * scale;
      renderCrop();
    });

    stage.addEventListener('pointerdown', (event) => {
      if (!sourceImage) return;
      dragStart = { x: event.clientX, y: event.clientY, offsetX, offsetY };
      stage.setPointerCapture(event.pointerId);
      stage.classList.add('is-panning');
    });

    stage.addEventListener('pointermove', (event) => {
      if (!dragStart) return;
      offsetX = dragStart.offsetX + event.clientX - dragStart.x;
      offsetY = dragStart.offsetY + event.clientY - dragStart.y;
      renderCrop();
    });

    stage.addEventListener('pointerup', (event) => {
      dragStart = null;
      stage.releasePointerCapture(event.pointerId);
      stage.classList.remove('is-panning');
    });

    cropModal.querySelectorAll('[data-crop-cancel]').forEach((button) => {
      button.addEventListener('click', () => closeCrop(true));
    });

    cropModal.querySelector('[data-crop-reset]').addEventListener('click', () => resetCrop());

    freeInput.addEventListener('change', () => renderCrop());

    cropModal.querySelector('[data-crop-rotate-left]').addEventListener('click', () => {
      const baseImage = cropModal._baseImage;
      if (!baseImage) return;
      rotation -= 90;
      loadSourceFromRotation(baseImage);
    });

    cropModal.querySelector('[data-crop-rotate-right]').addEventListener('click', () => {
      const baseImage = cropModal._baseImage;
      if (!baseImage) return;
      rotation += 90;
      loadSourceFromRotation(baseImage);
    });

    cropModal.querySelector('[data-crop-apply]').addEventListener('click', () => {
      if (!sourceImage || !activeInput || !cropRect) return;
      const canvas = document.createElement('canvas');
      canvas.width = outputWidth;
      canvas.height = outputHeight;
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, outputWidth, outputHeight);
      const sourceX = (cropRect.x - offsetX) / scale;
      const sourceY = (cropRect.y - offsetY) / scale;
      const sourceW = cropRect.width / scale;
      const sourceH = cropRect.height / scale;
      ctx.drawImage(sourceImage.element, sourceX, sourceY, sourceW, sourceH, 0, 0, outputWidth, outputHeight);
      canvas.toBlob((blob) => {
        if (!blob) return;
        const baseName = (activeInput.files[0]?.name || 'cropped-image').replace(/\.[^.]+$/, '');
        setInputFile(activeInput, blob, `${baseName}_crop.jpg`);
        setPreview(activeInput, URL.createObjectURL(blob));
        closeCrop(false);
      }, 'image/jpeg', 0.92);
    });

    window.addEventListener('resize', () => {
      if (cropModal.hidden || !sourceImage) return;
      buildCropRect();
      resetCrop();
    });

    cropDialog.addEventListener('click', (event) => event.stopPropagation());
    cropModal.addEventListener('click', () => closeCrop(true));
  }
});
