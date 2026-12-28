/**
 * Skillam — Public Website Interactive Controller
 * Handles hero track switcher, stat counters, course filters, accordions,
 * testimonial carousel, batch countdown, gallery filter + lightbox, and
 * Admission Enquiry submission (DB API + Google Apps Script sync).
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    initHeroTracks();
    initStatCounters();
    initCourseTabs();
    initAccordions();
    initTestimonials();
    initCountdown();
    initGallery();
    initEnquiryForms();
    initEnquireButtons();
    initAviationCareers();
    initScrollReveal();
  });

  function initStatCounters() {
    const statEls = document.querySelectorAll('.pub-stat-value');
    if (!statEls.length) return;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) return;

    function animateValue(el) {
      if (el.dataset.counted === '1') return;
      el.dataset.counted = '1';
      const raw = el.textContent.trim();
      const match = raw.match(/^([^\d]*)(\d[\d,]*)(.*)$/);
      if (!match) return;

      const prefix = match[1];
      const target = parseInt(match[2].replace(/,/g, ''), 10);
      const suffix = match[3];
      if (!target || target <= 1) return;

      const hasComma = match[2].includes(',');
      const duration = 900;
      const start = performance.now();

      function frame(now) {
        const elapsed = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        const val = Math.round(target * eased);
        el.textContent = prefix + (hasComma ? val.toLocaleString('en-IN') : String(val)) + suffix;
        if (elapsed < 1) {
          requestAnimationFrame(frame);
        } else {
          el.textContent = raw;
        }
      }
      requestAnimationFrame(frame);
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          animateValue(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.35 });

    statEls.forEach(function (el) { observer.observe(el); });
  }

  function initHeroTracks() {
    const buttons = document.querySelectorAll('.pub-track-btn[data-track]');
    const rotator = document.getElementById('heroRotator');
    const previewImg = document.getElementById('heroPreviewImg');
    const floatTitle = document.getElementById('heroFloatTitle');
    const floatDesc = document.getElementById('heroFloatDesc');
    const floatLink = document.getElementById('heroFloatLink');

    if (!buttons.length || !rotator) return;

    const tracks = {
      cabin: {
        label: 'Cabin Crew & Air Hostess',
        img: previewImg ? previewImg.getAttribute('data-img-cabin') : '',
        title: 'Pay After Placement Available',
        desc: 'Cabin Crew, Ground Staff & AO/CS Programs',
        href: floatLink ? (floatLink.getAttribute('data-url-cabin') || floatLink.getAttribute('data-url-aviation')) : '#'
      },
      ground: {
        label: 'Airport Ground Staff & AO/CS',
        img: previewImg ? previewImg.getAttribute('data-img-ground') : '',
        title: 'Airport Operations & Customer Service',
        desc: 'Check-in, Boarding, Security & Hospitality',
        href: floatLink ? (floatLink.getAttribute('data-url-ground') || floatLink.getAttribute('data-url-aviation')) : '#'
      },
      aocs: {
        label: 'AO/CS & Airline Hospitality',
        img: previewImg ? previewImg.getAttribute('data-img-aocs') : '',
        title: 'Airport Operations & Customer Service',
        desc: 'Ticketing, Security & Passenger Assistance',
        href: floatLink ? (floatLink.getAttribute('data-url-aocs') || floatLink.getAttribute('data-url-aviation')) : '#'
      },
      aviation: {
        label: 'Complete Aviation Training',
        img: previewImg ? previewImg.getAttribute('data-img-aviation') : '',
        title: 'Flagship Aviation Program',
        desc: 'In-flight Safety, Grooming & Placement Support',
        href: floatLink ? floatLink.getAttribute('data-url-aviation') : '#'
      },
      english: {
        label: 'Spoken English & Personality',
        img: previewImg ? previewImg.getAttribute('data-img-english') : '',
        title: 'Fluent Communication & Confidence',
        desc: 'Spoken English, GD & Interview Readiness',
        href: floatLink ? floatLink.getAttribute('data-url-english') : '#'
      },
      computer: {
        label: 'Basic & Advanced Computer',
        img: previewImg ? previewImg.getAttribute('data-img-computer') : '',
        title: '100% Practical Computer Lab',
        desc: 'MS Office, Advanced Excel & IT Skills',
        href: floatLink ? floatLink.getAttribute('data-url-computer') : '#'
      }
    };

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const key = btn.getAttribute('data-track');
        const info = tracks[key];
        if (!info) return;

        buttons.forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');

        rotator.textContent = info.label;
        if (previewImg && info.img) {
          previewImg.classList.add('is-switching');
          setTimeout(function () {
            previewImg.src = info.img;
            previewImg.classList.remove('is-switching');
          }, 120);
        }
        if (floatTitle) floatTitle.textContent = info.title;
        if (floatDesc) floatDesc.textContent = info.desc;
        if (floatLink && info.href) floatLink.href = info.href;
      });
    });
  }

  function initCourseTabs() {
    const tabGroups = document.querySelectorAll('[data-filter-group="courses"]');
    tabGroups.forEach(function (group) {
      const buttons = group.querySelectorAll('[data-course-cat]');
      const targetSelector = group.getAttribute('data-target') || '.pub-course-card';
      const cards = document.querySelectorAll(targetSelector);

      buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          const cat = btn.getAttribute('data-course-cat');
          buttons.forEach(function (b) { b.classList.remove('is-active'); });
          btn.classList.add('is-active');

          cards.forEach(function (card) {
            const cardCat = card.getAttribute('data-course-cat');
            const show = cat === 'all' || cardCat === cat;
            card.style.display = show ? '' : 'none';
            if (show) {
              card.classList.remove('is-tab-entering');
              void card.offsetWidth;
              card.classList.add('is-tab-entering');
            }
          });
        });
      });
    });
  }

  function initAccordions() {
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.pub-accordion-btn');
      if (!btn) return;
      const item = btn.closest('.pub-accordion-item');
      if (!item) return;

      const isOpen = item.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  function initTestimonials() {
    const card = document.getElementById('testimonialCard');
    if (!card || !Array.isArray(window.SKILLAM_TESTIMONIALS) || !window.SKILLAM_TESTIMONIALS.length) return;

    const list = window.SKILLAM_TESTIMONIALS;
    let idx = 0;

    const avatar = document.getElementById('testiAvatar');
    const name = document.getElementById('testiName');
    const role = document.getElementById('testiRole');
    const quote = document.getElementById('testiQuote');
    const indicator = document.getElementById('testiIndicator');
    const prevBtn = document.getElementById('testiPrev');
    const nextBtn = document.getElementById('testiNext');

    function render() {
      const item = list[idx];
      if (avatar && item.image) avatar.src = item.image;
      if (name) name.textContent = item.name;
      if (role) role.textContent = item.role;
      if (quote) quote.textContent = '"' + item.quote + '"';
      if (indicator) indicator.textContent = (idx + 1) + ' / ' + list.length;
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        idx = (idx - 1 + list.length) % list.length;
        render();
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        idx = (idx + 1) % list.length;
        render();
      });
    }
  }

  function initCountdown() {
    const cdDays = document.getElementById('cdDays');
    const cdHours = document.getElementById('cdHours');
    const cdMins = document.getElementById('cdMinutes');
    const cdSecs = document.getElementById('cdSeconds');
    if (!cdDays || !cdHours || !cdMins || !cdSecs) return;

    const targetAttr = cdDays.getAttribute('data-target-date');
    let targetDate = targetAttr ? new Date(targetAttr) : null;
    if (!targetDate || isNaN(targetDate.getTime()) || targetDate <= new Date()) {
      const now = new Date();
      targetDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 10, 10, 0, 0);
    }

    function tick() {
      const diff = Math.max(0, targetDate.getTime() - Date.now());
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);

      cdDays.textContent = String(d).padStart(2, '0');
      cdHours.textContent = String(h).padStart(2, '0');
      cdMins.textContent = String(m).padStart(2, '0');
      cdSecs.textContent = String(s).padStart(2, '0');
    }

    tick();
    setInterval(tick, 1000);
  }

  function initGallery() {
    const filterBtns = document.querySelectorAll('[data-gallery-filter]');
    const items = Array.from(document.querySelectorAll('.pub-gallery-item'));
    const lightbox = document.getElementById('pubLightbox');
    const lbImg = document.getElementById('pubLightboxImg');
    const lbClose = document.getElementById('pubLightboxClose');
    const lbPrev = document.getElementById('pubLightboxPrev');
    const lbNext = document.getElementById('pubLightboxNext');

    if (filterBtns.length && items.length) {
      filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          const cat = btn.getAttribute('data-gallery-filter');
          filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
          btn.classList.add('is-active');

          items.forEach(function (item) {
            const itemCat = item.getAttribute('data-category');
            const show = cat === 'all' || itemCat === cat;
            item.style.display = show ? '' : 'none';
            if (show) {
              item.classList.remove('is-tab-entering');
              void item.offsetWidth;
              item.classList.add('is-tab-entering');
            }
          });
        });
      });
    }

    if (!lightbox || !lbImg || !items.length) return;

    let currentIdx = 0;

    function visibleItems() {
      return items.filter(function (el) { return el.style.display !== 'none'; });
    }

    function openAt(index) {
      const vis = visibleItems();
      if (!vis.length) return;
      currentIdx = (index + vis.length) % vis.length;
      const img = vis[currentIdx].querySelector('img');
      if (img) {
        lbImg.src = img.src;
        lbImg.alt = img.alt || 'Skillam Gallery';
      }
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
    }

    function closeLb() {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
    }

    items.forEach(function (item) {
      item.addEventListener('click', function () {
        const vis = visibleItems();
        const idx = vis.indexOf(item);
        openAt(idx >= 0 ? idx : 0);
      });
    });

    if (lbClose) lbClose.addEventListener('click', closeLb);
    if (lbPrev) lbPrev.addEventListener('click', function () { openAt(currentIdx - 1); });
    if (lbNext) lbNext.addEventListener('click', function () { openAt(currentIdx + 1); });

    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox) closeLb();
    });

    document.addEventListener('keydown', function (e) {
      if (!lightbox.classList.contains('is-open')) return;
      if (e.key === 'Escape') closeLb();
      if (e.key === 'ArrowLeft') openAt(currentIdx - 1);
      if (e.key === 'ArrowRight') openAt(currentIdx + 1);
    });
  }

  function syncCategoryPills(categoryValue) {
    const catPills = document.querySelectorAll('.js-enq-cat-pill');
    const categorySelect = document.getElementById('enquiryCategory');
    const courseSelect = document.getElementById('enquiryCourse');

    catPills.forEach(function (pill) {
      const isMatch = (pill.getAttribute('data-category') || '') === (categoryValue || '');
      pill.classList.toggle('is-active', isMatch);
      pill.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
    });

    if (categorySelect && categorySelect.value !== (categoryValue || '')) {
      categorySelect.value = categoryValue || '';
    }

    if (courseSelect) {
      const chosenCat = categoryValue || '';
      Array.from(courseSelect.options).forEach(function (opt) {
        if (!opt.value) return;
        const optCat = opt.getAttribute('data-category') || '';
        opt.hidden = Boolean(chosenCat && optCat !== chosenCat);
      });
      if (courseSelect.selectedOptions[0] && courseSelect.selectedOptions[0].hidden) {
        courseSelect.value = '';
        courseSelect.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
  }

  function updateCoursePreview(courseSelect) {
    const preview = document.querySelector('.js-enq-course-preview');
    if (!preview || !courseSelect) return;

    const opt = courseSelect.selectedOptions[0];
    if (!opt || !opt.value) {
      preview.hidden = true;
      return;
    }

    const titleEl = preview.querySelector('.js-preview-title');
    const tagEl = preview.querySelector('.js-preview-tag');
    const descEl = preview.querySelector('.js-preview-desc');
    const durEl = preview.querySelector('.js-preview-duration');
    const modeEl = preview.querySelector('.js-preview-mode');
    const eligEl = preview.querySelector('.js-preview-eligibility');

    if (titleEl) titleEl.textContent = opt.value;
    if (tagEl) {
      const tag = opt.getAttribute('data-tag') || '';
      tagEl.textContent = tag;
      tagEl.hidden = !tag;
    }
    if (descEl) descEl.textContent = opt.getAttribute('data-desc') || '';
    if (durEl) durEl.textContent = opt.getAttribute('data-duration') || 'Flexible';
    if (modeEl) modeEl.textContent = opt.getAttribute('data-mode') || 'Offline';
    if (eligEl) eligEl.textContent = opt.getAttribute('data-eligibility') || 'Open to all';

    preview.hidden = false;
  }

  function initEnquireButtons() {
    const categorySelect = document.getElementById('enquiryCategory');
    const courseSelect = document.getElementById('enquiryCourse');

    document.querySelectorAll('.js-enq-cat-pill').forEach(function (pill) {
      pill.addEventListener('click', function () {
        syncCategoryPills(pill.getAttribute('data-category') || '');
      });
    });

    if (categorySelect && courseSelect) {
      categorySelect.addEventListener('change', function () {
        syncCategoryPills(categorySelect.value);
      });

      courseSelect.addEventListener('change', function () {
        const selectedOpt = courseSelect.selectedOptions[0];
        const optCat = selectedOpt ? selectedOpt.getAttribute('data-category') : '';
        if (optCat && categorySelect.value !== optCat) {
          syncCategoryPills(optCat);
        }
        updateCoursePreview(courseSelect);
      });

      // Initialize preview if preselected
      updateCoursePreview(courseSelect);
    }

    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-enquire-course');
      if (!btn) return;
      const courseName = btn.getAttribute('data-course');
      const categoryName = btn.getAttribute('data-category');
      const select = document.getElementById('enquiryCourse');

      if (categoryName) {
        syncCategoryPills(categoryName);
      }

      if (select && courseName) {
        select.value = courseName;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        select.classList.add('is-preselected-pulse');
        setTimeout(function () { select.classList.remove('is-preselected-pulse'); }, 1800);
      }

      const contactSection = document.getElementById('contact');
      if (contactSection) {
        contactSection.scrollIntoView({ behavior: 'smooth' });
        const nameInput = document.getElementById('enquiryName');
        if (nameInput) {
          setTimeout(function () { nameInput.focus({ preventScroll: true }); }, 450);
        }
      }
    });
  }

  function initAviationCareers() {
    const wrap = document.querySelector('.js-av-airlines');
    if (!wrap) return;

    const scroller = wrap.querySelector('.js-av-airlines-scroller');
    const prevBtn = wrap.querySelector('.js-av-airlines-prev');
    const nextBtn = wrap.querySelector('.js-av-airlines-next');
    if (!scroller) return;

    const originalCards = Array.from(scroller.children);
    if (originalCards.length < 2) return;

    // Duplicate cards once for a seamless infinite loop
    const frag = document.createDocumentFragment();
    originalCards.forEach(function (card) {
      const clone = card.cloneNode(true);
      clone.setAttribute('aria-hidden', 'true');
      clone.setAttribute('tabindex', '-1');
      clone.classList.add('is-visible');
      frag.appendChild(clone);
    });
    scroller.appendChild(frag);
    scroller.classList.add('is-infinite');

    if (prevBtn) prevBtn.disabled = false;
    if (nextBtn) nextBtn.disabled = false;

    function getLoopWidth() {
      return scroller.scrollWidth / 2;
    }

    function normalizeScroll() {
      const loopWidth = getLoopWidth();
      if (loopWidth <= 0) return;
      if (scroller.scrollLeft >= loopWidth) {
        scroller.scrollLeft -= loopWidth;
      } else if (scroller.scrollLeft <= 0) {
        scroller.scrollLeft += loopWidth;
      }
    }

    // Start slightly inside the loop so backward scroll works immediately
    let pos = 1;
    scroller.scrollLeft = pos;

    let isDown = false;
    let startX = 0;
    let startScroll = 0;
    let dragged = false;
    let isPaused = false;
    let manualPauseTimer = null;
    let animId = null;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function pauseTemporarily(ms) {
      isPaused = true;
      if (manualPauseTimer) clearTimeout(manualPauseTimer);
      manualPauseTimer = setTimeout(function () {
        pos = scroller.scrollLeft;
        isPaused = false;
      }, ms);
    }

    function scrollByStep(dir) {
      const loopWidth = getLoopWidth();
      const step = Math.max(240, Math.round(scroller.clientWidth * 0.55));
      pauseTemporarily(900);

      if (dir < 0 && scroller.scrollLeft - step < 0) {
        scroller.scrollLeft += loopWidth;
      } else if (dir > 0 && scroller.scrollLeft + step >= loopWidth) {
        scroller.scrollLeft -= loopWidth;
      }
      scroller.scrollBy({ left: dir * step, behavior: 'smooth' });
    }

    if (prevBtn) prevBtn.addEventListener('click', function () { scrollByStep(-1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { scrollByStep(1); });

    scroller.addEventListener('scroll', function () {
      if (!isPaused && !isDown) return;
      normalizeScroll();
      pos = scroller.scrollLeft;
    }, { passive: true });

    // Continuous smooth auto-scroll
    let lastTime = 0;
    const speedPxPerSec = 42;

    function tick(now) {
      if (!lastTime) lastTime = now;
      const dt = Math.min(0.05, (now - lastTime) / 1000);
      lastTime = now;

      if (!isPaused && !isDown && !prefersReduced) {
        const loopWidth = getLoopWidth();
        if (loopWidth > 0) {
          pos += speedPxPerSec * dt;
          if (pos >= loopWidth) pos -= loopWidth;
          scroller.scrollLeft = pos;
        }
      }
      animId = window.requestAnimationFrame(tick);
    }

    animId = window.requestAnimationFrame(tick);

    wrap.addEventListener('mouseenter', function () { isPaused = true; });
    wrap.addEventListener('mouseleave', function () {
      if (!isDown) {
        pos = scroller.scrollLeft;
        isPaused = false;
      }
    });
    wrap.addEventListener('focusin', function () { isPaused = true; });
    wrap.addEventListener('focusout', function () {
      if (!wrap.contains(document.activeElement)) {
        pos = scroller.scrollLeft;
        isPaused = false;
      }
    });

    // Drag-to-scroll on desktop mouse
    scroller.addEventListener('mousedown', function (e) {
      if (e.button !== 0) return;
      isDown = true;
      dragged = false;
      startX = e.pageX;
      startScroll = scroller.scrollLeft;
      scroller.classList.add('is-dragging');
    });

    window.addEventListener('mousemove', function (e) {
      if (!isDown) return;
      const dx = e.pageX - startX;
      if (Math.abs(dx) > 5) dragged = true;
      scroller.scrollLeft = startScroll - dx;
      normalizeScroll();
      pos = scroller.scrollLeft;
    });

    window.addEventListener('mouseup', function () {
      if (!isDown) return;
      isDown = false;
      scroller.classList.remove('is-dragging');
      pos = scroller.scrollLeft;
    });

    scroller.addEventListener('click', function (e) {
      if (dragged) {
        e.preventDefault();
        dragged = false;
      }
    });
  }

  function initScrollReveal() {
    const els = document.querySelectorAll('.cat-reveal');
    if (!els.length) return;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
      els.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });

    els.forEach(function (el) { observer.observe(el); });
  }

  function initEnquiryForms() {
    const forms = document.querySelectorAll('.js-enquiry-form');
    forms.forEach(function (form) {
      const card = form.closest('.enq-card') || form.parentElement;
      const statusBox = form.querySelector('.js-form-status');
      const submitBtn = form.querySelector('button[type="submit"]');
      const submitText = form.querySelector('.js-submit-text');
      const successPanel = card ? card.querySelector('.js-enq-success') : null;
      const resetBtn = card ? card.querySelector('.js-enq-reset') : null;
      const progressWrap = card ? card.querySelector('.enq-progress-wrap') : null;
      const progressFill = card ? card.querySelector('.js-enq-progress-fill') : null;
      const progressPct = card ? card.querySelector('.js-enq-progress-pct') : null;
      const progressLabel = card ? card.querySelector('.js-enq-progress-label') : null;
      const progressTrack = card ? card.querySelector('.enq-progress-track') : null;

      const nameInput = form.querySelector('[name="name"]');
      const phoneInput = form.querySelector('[name="phone"]');
      const emailInput = form.querySelector('[name="email"]');
      const courseSelect = form.querySelector('[name="course"]');
      const branchInput = form.querySelector('[name="branch"]');
      const msgInput = form.querySelector('[name="message"]');
      const charCount = form.querySelector('.js-enq-char-count');

      function setFieldState(fieldName, valid, errorMsg, badgeText) {
        const wrap = form.querySelector('.enq-field[data-field="' + fieldName + '"]');
        if (!wrap) return;
        const errEl = wrap.querySelector('.js-field-error');
        const badgeEl = wrap.querySelector('.js-field-badge');
        wrap.classList.remove('is-valid', 'is-invalid');
        if (valid === true) {
          wrap.classList.add('is-valid');
        } else if (valid === false) {
          wrap.classList.add('is-invalid');
        }
        if (errEl) errEl.textContent = errorMsg || '';
        if (badgeEl) badgeEl.textContent = badgeText || '';
      }

      function validateName(showError) {
        const val = (nameInput ? nameInput.value : '').trim();
        if (val.length >= 2) {
          setFieldState('name', true, '', '✓ Valid');
          return true;
        }
        if (showError || val.length > 0) {
          setFieldState('name', false, 'Please enter at least 2 characters.', '');
        } else {
          setFieldState('name', null, '', '');
        }
        return false;
      }

      function validatePhone(showError) {
        const raw = phoneInput ? phoneInput.value : '';
        const digits = raw.replace(/\D/g, '');
        if (digits.length >= 10) {
          setFieldState('phone', true, '', '✓ ' + digits.length + ' digits');
          return true;
        }
        if (showError) {
          setFieldState('phone', false, 'Please enter a valid 10-digit mobile number.', digits.length + '/10 digits');
        } else if (digits.length > 0) {
          setFieldState('phone', null, '', digits.length + '/10 digits');
        } else {
          setFieldState('phone', null, '', '');
        }
        return false;
      }

      function validateEmail(showError) {
        const val = (emailInput ? emailInput.value : '').trim();
        if (val === '') {
          setFieldState('email', null, '', '');
          return true;
        }
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
          setFieldState('email', true, '', '✓ Valid');
          return true;
        }
        if (showError) {
          setFieldState('email', false, 'Please enter a valid email address.', '');
        } else {
          setFieldState('email', null, '', '');
        }
        return false;
      }

      function validateCourse(showError) {
        const val = courseSelect ? courseSelect.value : '';
        if (val) {
          setFieldState('course', true, '', '✓ Selected');
          return true;
        }
        if (showError) {
          setFieldState('course', false, 'Please select a course.', '');
        } else {
          setFieldState('course', null, '', '');
        }
        return false;
      }

      function updateProgress() {
        const reqDone = [
          (nameInput && nameInput.value.trim().length >= 2),
          (phoneInput && phoneInput.value.replace(/\D/g, '').length >= 10),
          (courseSelect && Boolean(courseSelect.value))
        ].filter(Boolean).length;

        const pct = Math.round((reqDone / 3) * 100);
        if (progressFill) progressFill.style.width = pct + '%';
        if (progressPct) progressPct.textContent = pct + '%';
        if (progressTrack) progressTrack.setAttribute('aria-valuenow', String(pct));
        if (progressLabel) {
          const remaining = 3 - reqDone;
          progressLabel.textContent = remaining === 0
            ? 'Ready to submit your enquiry!'
            : 'Complete ' + remaining + ' required field' + (remaining > 1 ? 's' : '') + ' to submit';
        }
      }

      if (nameInput) {
        nameInput.addEventListener('input', function () { validateName(false); updateProgress(); });
        nameInput.addEventListener('blur', function () { if (nameInput.value.trim() !== '') validateName(true); });
      }
      if (phoneInput) {
        phoneInput.addEventListener('input', function () {
          phoneInput.value = phoneInput.value.replace(/[^\d+\s-]/g, '');
          validatePhone(false);
          updateProgress();
        });
        phoneInput.addEventListener('blur', function () { if (phoneInput.value.trim() !== '') validatePhone(true); });
      }
      if (emailInput) {
        emailInput.addEventListener('input', function () { validateEmail(false); });
        emailInput.addEventListener('blur', function () { validateEmail(true); });
      }
      if (courseSelect) {
        courseSelect.addEventListener('change', function () {
          validateCourse(false);
          updateProgress();
          updateCoursePreview(courseSelect);
        });
      }

      // Interactive Branch Selector & Centre Map Switcher
      function switchBranchTab(branchVal) {
        if (!branchVal) return;
        document.querySelectorAll('.js-branch-tab').forEach(function (tab) {
          const isMatch = (tab.getAttribute('data-branch') || '') === branchVal;
          tab.classList.toggle('is-active', isMatch);
          tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });
        document.querySelectorAll('.js-branch-panel').forEach(function (panel) {
          panel.hidden = (panel.getAttribute('data-branch') || '') !== branchVal;
        });
      }

      if (branchInput) {
        branchInput.addEventListener('change', function () {
          if (branchInput.value) {
            switchBranchTab(branchInput.value);
          }
        });
      }

      document.querySelectorAll('.js-branch-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
          const val = tab.getAttribute('data-branch') || '';
          switchBranchTab(val);
        });
        tab.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            const val = tab.getAttribute('data-branch') || '';
            switchBranchTab(val);
          }
        });
      });

      // Quick Topic Chips & Char Counter
      function updateCharCount() {
        if (charCount && msgInput) {
          charCount.textContent = msgInput.value.length + ' / 400';
        }
      }

      if (msgInput) {
        msgInput.addEventListener('input', updateCharCount);
        updateCharCount();
      }

      form.querySelectorAll('.js-enq-topic').forEach(function (chip) {
        chip.addEventListener('click', function () {
          if (!msgInput) return;
          const topic = chip.getAttribute('data-topic') || '';
          const isActive = chip.classList.toggle('is-active');
          chip.setAttribute('aria-pressed', isActive ? 'true' : 'false');

          let parts = msgInput.value
            .split(',')
            .map(function (s) { return s.trim(); })
            .filter(Boolean);

          if (isActive) {
            if (!parts.includes(topic)) parts.push(topic);
          } else {
            parts = parts.filter(function (p) { return p !== topic; });
          }

          msgInput.value = parts.join(', ').slice(0, 400);
          updateCharCount();
        });
      });

      // Reset helper
      function resetFormState() {
        form.reset();
        syncCategoryPills('');
        updateCoursePreview(courseSelect);
        form.querySelectorAll('.js-enq-topic').forEach(function (chip) {
          chip.classList.remove('is-active');
          chip.setAttribute('aria-pressed', 'false');
        });
        ['name', 'phone', 'email', 'course'].forEach(function (f) {
          setFieldState(f, null, '', '');
        });
        updateCharCount();
        updateProgress();
        showStatus(statusBox, '', '');
      }

      if (resetBtn && successPanel) {
        resetBtn.addEventListener('click', function () {
          resetFormState();
          successPanel.hidden = true;
          form.hidden = false;
          if (progressWrap) progressWrap.hidden = false;
          if (nameInput) nameInput.focus();
        });
      }

      // Initialize progress on load (handles preselected courses)
      if (courseSelect && courseSelect.value) {
        validateCourse(false);
      }
      updateProgress();

      const defaultSubmitLabel = submitText ? submitText.textContent.trim() : 'Submit Enquiry';

      form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const okName = validateName(true);
        const okPhone = validatePhone(true);
        const okEmail = validateEmail(true);
        const okCourse = validateCourse(true);

        if (!okName || !okPhone || !okEmail || !okCourse) {
          showStatus(statusBox, 'Please complete the highlighted required fields.', 'error');
          const firstInvalid = form.querySelector('.enq-field.is-invalid .form-control, .enq-field.is-invalid .form-select');
          if (firstInvalid) {
            firstInvalid.focus();
            firstInvalid.classList.add('enq-shake');
            setTimeout(function () { firstInvalid.classList.remove('enq-shake'); }, 350);
          }
          return;
        }

        const name = (nameInput ? nameInput.value : '').trim();
        const phone = (phoneInput ? phoneInput.value : '').trim();
        const course = courseSelect ? courseSelect.value : '';
        const branch = (branchInput ? branchInput.value : '') || 'Any / Online Counselling';

        const cfg = window.SKILLAM_CONFIG || {};
        const formData = new FormData(form);
        if (cfg.csrfToken && !formData.has('csrf_token')) {
          formData.append('csrf_token', cfg.csrfToken);
        }

        if (submitBtn) submitBtn.disabled = true;
        if (submitText) submitText.textContent = 'Submitting Enquiry...';
        showStatus(statusBox, 'Sending your admission enquiry...', 'loading');

        try {
          const resp = await fetch(cfg.enquiryApiUrl || '/Skillam/api/enquiries.php', {
            method: 'POST',
            body: formData
          });
          const data = await resp.json();

          if (!resp.ok || !data.ok) {
            throw new Error(data.message || 'Unable to submit enquiry.');
          }

          // Preserve Google Apps Script sync (non-blocking)
          if (cfg.googleScriptUrl) {
            fetch(cfg.googleScriptUrl, {
              method: 'POST',
              mode: 'no-cors',
              body: formData
            }).catch(function () {});
          }

          resetFormState();

          const opened = openEnquirySuccessModal();

          if (!opened) {
            showStatus(statusBox, 'Enquiry submitted successfully! Redirecting to home...', 'success');
            setTimeout(function () {
              window.location.href = cfg.homeUrl || '/Skillam/';
            }, 2000);
          }
        } catch (err) {
          showStatus(statusBox, err.message || 'Unable to submit right now. Please call +91 81308 46706.', 'error');
        } finally {
          if (submitBtn) submitBtn.disabled = false;
          if (submitText) submitText.textContent = defaultSubmitLabel;
        }
      });
    });
  }

  let enqRedirectTimer = null;
  let enqModalEventsBound = false;

  function clearEnquiryRedirectTimer() {
    if (enqRedirectTimer) {
      clearInterval(enqRedirectTimer);
      enqRedirectTimer = null;
    }
  }

  function openEnquirySuccessModal() {
    const modalEl = document.getElementById('enqSuccessModal');
    if (!modalEl) return false;

    const cfg = window.SKILLAM_CONFIG || {};
    const homeUrl = cfg.homeUrl || '/Skillam/';
    const homeBtn = modalEl.querySelector('.js-enq-home-btn');
    const secEl = modalEl.querySelector('.js-enq-redirect-sec');

    if (homeBtn) homeBtn.href = homeUrl;

    if (!enqModalEventsBound) {
      enqModalEventsBound = true;
      modalEl.addEventListener('click', function (e) {
        if (e.target.closest('[data-modal-close]') || e.target === modalEl) {
          clearEnquiryRedirectTimer();
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          clearEnquiryRedirectTimer();
        }
      });
    }

    if (window.SkillamUI && window.SkillamUI.modal) {
      window.SkillamUI.modal.open(modalEl);
    } else {
      modalEl.classList.add('is-open');
      modalEl.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
    }

    clearEnquiryRedirectTimer();
    let remaining = 10;
    if (secEl) secEl.textContent = String(remaining);

    enqRedirectTimer = setInterval(function () {
      remaining -= 1;
      if (remaining <= 0) {
        clearEnquiryRedirectTimer();
        window.location.href = homeUrl;
        return;
      }
      if (secEl) secEl.textContent = String(remaining);
    }, 1000);

    return true;
  }

  function showStatus(box, msg, state) {
    if (!box) return;
    box.textContent = msg;
    box.className = 'js-form-status form-hint';
    if (state === 'error') box.className = 'js-form-status form-error';
    if (state === 'success') box.style.color = 'var(--color-success)';
    else if (state === 'loading') box.style.color = 'var(--color-text-muted)';
    else box.style.color = '';
  }
})();
