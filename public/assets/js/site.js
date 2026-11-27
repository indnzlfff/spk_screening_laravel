(() => {
    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    const intro = document.getElementById('site-intro');
    if (intro && document.documentElement.classList.contains('show-site-intro')) {
        window.setTimeout(() => {
            document.documentElement.classList.remove('show-site-intro');
            try { sessionStorage.setItem('tkpm-intro-seen', '1'); } catch (_) {}
        }, reducedMotion ? 50 : 2850);
    }
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-primary-navigation]');
    if (toggle && nav) {
        const closeMenu = () => {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Buka menu navigasi');
            nav.classList.remove('is-open');
        };
        toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') !== 'true';
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            nav.classList.toggle('is-open', open);
        });
        nav.addEventListener('click', (event) => { if (event.target.closest('a')) closeMenu(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });
        document.addEventListener('click', (event) => { if (!nav.contains(event.target) && !toggle.contains(event.target)) closeMenu(); });
    }
    const revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !reducedMotion) {
        const observer = new IntersectionObserver((entries, current) => entries.forEach((entry) => {
            if (entry.isIntersecting) { entry.target.classList.add('is-visible'); current.unobserve(entry.target); }
        }), { threshold: .01, rootMargin: '0px 0px -20px 0px' });
        revealItems.forEach((item) => observer.observe(item));
    } else revealItems.forEach((item) => item.classList.add('is-visible'));

    const counters = document.querySelectorAll('[data-count-to]');
    if ('IntersectionObserver' in window && !reducedMotion) {
        const counterObserver = new IntersectionObserver((entries, observer) => entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const element = entry.target, target = Number(element.dataset.countTo || 0), start = performance.now();
            const draw = (now) => {
                const progress = Math.min(1, (now - start) / 900);
                element.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3))).toLocaleString('id-ID');
                if (progress < 1) requestAnimationFrame(draw);
            };
            requestAnimationFrame(draw);
            observer.unobserve(entry.target);
        }), { threshold: .65 });
        counters.forEach((counter) => counterObserver.observe(counter));
    }
    const lightbox = document.getElementById('site-lightbox');
    const image = lightbox?.querySelector('[data-lightbox-image]');
    const caption = lightbox?.querySelector('[data-lightbox-caption]');
    let lightboxTrigger = null;
    const close = () => {
        if (!lightbox) return;
        lightbox.hidden = true;
        document.body.style.overflow = '';
        if (image) image.src = '';
        lightboxTrigger?.focus();
        lightboxTrigger = null;
    };
    document.querySelectorAll('[data-lightbox-src]').forEach((button) => button.addEventListener('click', () => {
        if (!lightbox || !image) return;
        lightboxTrigger = button;
        image.src = button.dataset.lightboxSrc;
        image.alt = button.dataset.lightboxAlt || '';
        if (caption) caption.textContent = button.dataset.lightboxCaption || '';
        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
        lightbox.querySelector('[data-lightbox-close]')?.focus();
    }));
    lightbox?.querySelectorAll('[data-lightbox-close]').forEach((button) => button.addEventListener('click', close));
    lightbox?.addEventListener('click', (event) => { if (event.target === lightbox) close(); });
    document.addEventListener('keydown', (event) => {
        if (!lightbox || lightbox.hidden) return;
        if (event.key === 'Escape') close();
        if (event.key === 'Tab') {
            event.preventDefault();
            lightbox.querySelector('[data-lightbox-close]')?.focus();
        }
    });

    const capitalizeValue = (value, mode) => {
        if (mode === 'words') {
            return value.toLocaleLowerCase('id-ID').replace(/(^|[\s'-])(\p{L})/gu, (match, separator, letter) => separator + letter.toLocaleUpperCase('id-ID'));
        }
        let capitalizeNext = true;
        return value.replace(/\p{L}/gu, (letter) => {
            if (!capitalizeNext) return letter;
            capitalizeNext = false;
            return letter.toLocaleUpperCase('id-ID');
        }).replace(/([.!?]\s+|\n+)\p{L}/gu, (match) => match.toLocaleUpperCase('id-ID'));
    };
    document.querySelectorAll('[data-capitalize]').forEach((input) => {
        if (input.dataset.capitalizeBound === 'true') return;
        input.dataset.capitalizeBound = 'true';
        const formatInput = (event) => {
            if (event?.isComposing) return;
            const mode = input.dataset.capitalize;
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const value = input.value;
            const formatted = capitalizeValue(value, mode);
            if (formatted === value) return;
            input.value = formatted;
            if (start !== null && end !== null) {
                input.setSelectionRange(
                    capitalizeValue(value.slice(0, start), mode).length,
                    capitalizeValue(value.slice(0, end), mode).length,
                );
            }
        };
        input.addEventListener('input', formatInput);
        input.addEventListener('compositionend', formatInput);
        input.addEventListener('blur', formatInput);
        formatInput();
    });
    document.querySelectorAll('[data-lowercase]').forEach((input) => {
        input.addEventListener('input', () => {
            const start = input.selectionStart;
            const value = input.value;
            const formatted = value.toLocaleLowerCase('id-ID');
            if (formatted === value) return;
            input.value = formatted;
            if (start !== null) input.setSelectionRange(start, start);
        });
        input.addEventListener('blur', () => { input.value = input.value.trim().toLocaleLowerCase('id-ID'); });
    });
    document.querySelectorAll('.material-form .field').forEach((field) => {
        const control = field.querySelector('input:not([type="checkbox"]), select, textarea');
        if (!control) return;
        const updateValueState = () => field.classList.toggle('has-value', Boolean(control.value));
        control.addEventListener('input', updateValueState);
        control.addEventListener('change', updateValueState);
        updateValueState();
    });
    document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
        const input = button.parentElement.querySelector('input');
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.classList.toggle('is-visible', reveal);
        button.setAttribute('aria-pressed', String(reveal));
        button.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    }));
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target.closest?.('[data-loading-form]');
        const button = form?.querySelector('[data-loading-submit]');
        if (!button || button.disabled) return;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = button.dataset.loadingLabel || 'Menyimpan...';
    });

    const wizard = document.querySelector('[data-registration-wizard]');
    if (wizard) {
        const pages = [...wizard.querySelectorAll('[data-wizard-step]')];
        const indicators = [...document.querySelectorAll('[data-wizard-indicator]')];
        const pageOne = wizard.querySelector('[data-wizard-step="1"]');
        const questionnaireProgress = document.querySelector('[data-questionnaire-progress]');
        const progressFill = questionnaireProgress?.querySelector('[data-questionnaire-progress-fill]');
        const progressLabel = questionnaireProgress?.querySelector('[data-questionnaire-progress-label]');
        const aspectLabel = questionnaireProgress?.querySelector('[data-questionnaire-aspect-label]');
        const progressDots = [...(questionnaireProgress?.querySelectorAll('.questionnaire-dots i') || [])];
        const parentName = wizard.querySelector('#nama_ayah');
        const motherName = wizard.querySelector('#nama_ibu');
        const password = wizard.querySelector('#password_orangtua');
        const passwordConfirmation = wizard.querySelector('#konfirmasi_password_orangtua');
        const storageKey = wizard.dataset.questionnaireKey;

        const updateCustomValidity = () => {
            const hasParentName = Boolean(parentName?.value.trim() || motherName?.value.trim());
            parentName?.setCustomValidity(hasParentName ? '' : 'Isi nama ayah atau ibu.');
            if (password) {
                const passwordStartsWithUppercase = !password.value || /^\p{Lu}/u.test(password.value);
                password.setCustomValidity(passwordStartsWithUppercase ? '' : 'Huruf pertama kata sandi harus kapital.');
            }
            if (passwordConfirmation) {
                passwordConfirmation.setCustomValidity(!passwordConfirmation.value || passwordConfirmation.value === password?.value ? '' : 'Kata sandi belum sama.');
            }
        };

        [parentName, motherName, password, passwordConfirmation].filter(Boolean).forEach((input) => {
            input.addEventListener('input', updateCustomValidity);
        });

        const showStep = (step, shouldScroll = true) => {
            pages.forEach((page) => {
                const isCurrent = Number(page.dataset.wizardStep) === step;
                page.classList.toggle('is-current', isCurrent);
                page.setAttribute('aria-hidden', String(!isCurrent));
                if ('inert' in page) page.inert = !isCurrent;
            });
            indicators.forEach((indicator) => {
                const stage = Number(indicator.dataset.wizardIndicator);
                const currentStage = step === 1 ? 1 : 2;
                const isCurrent = stage === currentStage;
                indicator.classList.toggle('is-active', isCurrent);
                indicator.classList.toggle('is-complete', stage < currentStage);
                if (isCurrent) indicator.setAttribute('aria-current', 'step');
                else indicator.removeAttribute('aria-current');
            });
            wizard.dataset.currentStep = String(step);
            if (questionnaireProgress) {
                const isQuestionnaire = step > 1;
                questionnaireProgress.hidden = !isQuestionnaire;
                if (isQuestionnaire) {
                    const aspectStep = step - 1;
                    const currentPage = pages.find((page) => Number(page.dataset.wizardStep) === step);
                    if (progressLabel) progressLabel.textContent = `Langkah ${aspectStep} dari 6`;
                    if (aspectLabel) aspectLabel.textContent = ` — ${currentPage?.dataset.aspectName || ''}`;
                    if (progressFill) progressFill.style.width = `${Math.min(100, aspectStep / 6 * 100)}%`;
                    progressDots.forEach((dot, index) => {
                        dot.classList.toggle('is-active', index === aspectStep - 1);
                        dot.classList.toggle('is-complete', index < aspectStep - 1);
                    });
                }
            }
            if (shouldScroll) {
                wizard.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
                window.setTimeout(() => pages.find((page) => Number(page.dataset.wizardStep) === step)?.querySelector('h2')?.focus({ preventScroll: true }), reducedMotion ? 0 : 250);
            }
        };

        const firstInvalidControl = (page) => [...page.querySelectorAll('input, select, textarea')]
            .find((control) => !control.checkValidity());
        const getPageOneIssue = () => {
            updateCustomValidity();
            const invalid = firstInvalidControl(pageOne);
            if (invalid) return { control: invalid };
            const regionForm = pageOne.querySelector('[data-region-form]');
            const manualEntry = regionForm?.querySelector('[data-region-fallback]');
            if (regionForm && manualEntry?.hidden !== false) {
                const incomplete = [...regionForm.querySelectorAll('[data-region-level]')]
                    .find((select) => select.disabled || !select.value);
                if (incomplete) return { region: incomplete };
            }
            return null;
        };
        const reportPageOneIssue = (issue) => {
            if (issue.control) {
                issue.control.reportValidity();
                issue.control.focus({ preventScroll: true });
                issue.control.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'center' });
                return;
            }
            if (!issue.region.disabled) {
                issue.region.reportValidity();
                issue.region.focus({ preventScroll: true });
            }
            issue.region.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'center' });
        };

        const getQuestionPageIssue = (page) => {
            const names = [...new Set([...page.querySelectorAll('input[type="radio"]')].map((input) => input.name))];
            for (const name of names) {
                const options = [...page.querySelectorAll('input[type="radio"]')].filter((input) => input.name === name);
                if (!options.some((input) => input.checked)) return options[0] || null;
            }
            return null;
        };
        const reportQuestionPageIssue = (page, input) => {
            const message = page.querySelector('[data-step-error]');
            if (message) message.hidden = false;
            input?.focus({ preventScroll: true });
            input?.closest('.question')?.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'center' });
        };

        let savedAnswers = {};
        if (storageKey) {
            try {
                const stored = localStorage.getItem(storageKey);
                if (stored) savedAnswers = JSON.parse(stored) || {};
            } catch (_) { savedAnswers = {}; }
        }
        wizard.querySelectorAll('.answer-option input[type="radio"]').forEach((input) => {
            const group = [...wizard.querySelectorAll('input[type="radio"]')].filter((option) => option.name === input.name);
            if (!group.some((option) => option.checked) && savedAnswers[input.name]) {
                input.checked = input.value === String(savedAnswers[input.name]);
            }
            input.closest('.answer-option')?.classList.toggle('is-selected', input.checked);
            input.addEventListener('change', () => {
                const options = [...wizard.querySelectorAll('input[type="radio"]')].filter((option) => option.name === input.name);
                options.forEach((option) => option.closest('.answer-option')?.classList.toggle('is-selected', option.checked));
                savedAnswers[input.name] = input.value;
                try { if (storageKey) localStorage.setItem(storageKey, JSON.stringify(savedAnswers)); } catch (_) {}
                input.closest('[data-wizard-step]')?.querySelector('[data-step-error]')?.setAttribute('hidden', '');
            });
        });

        wizard.noValidate = true;
        wizard.classList.add('is-ready');
        showStep(Number(wizard.dataset.initialStep || 1), false);
        wizard.querySelectorAll('[data-wizard-next]').forEach((button) => button.addEventListener('click', () => {
            const step = Number(wizard.dataset.currentStep || 1);
            const currentPage = pages.find((page) => Number(page.dataset.wizardStep) === step);
            if (step === 1) {
                const issue = getPageOneIssue();
                if (issue) { reportPageOneIssue(issue); return; }
                showStep(2);
                return;
            }
            const issue = currentPage ? getQuestionPageIssue(currentPage) : null;
            if (issue) { reportQuestionPageIssue(currentPage, issue); return; }
            showStep(Math.min(step + 1, pages.length));
        }));
        wizard.querySelectorAll('[data-wizard-back]').forEach((button) => button.addEventListener('click', () => {
            const step = Number(wizard.dataset.currentStep || 1);
            showStep(Math.max(1, step - 1));
        }));
        wizard.addEventListener('submit', (event) => {
            const dataIssue = getPageOneIssue();
            if (dataIssue) {
                event.preventDefault();
                showStep(1, false);
                window.requestAnimationFrame(() => reportPageOneIssue(dataIssue));
                return;
            }
            for (const page of pages.filter((item) => Number(item.dataset.wizardStep) > 1)) {
                const issue = getQuestionPageIssue(page);
                if (!issue) continue;
                event.preventDefault();
                showStep(Number(page.dataset.wizardStep), false);
                window.requestAnimationFrame(() => reportQuestionPageIssue(page, issue));
                return;
            }
        });
    }

    const regionForm = document.querySelector('[data-region-form]');
    if (regionForm) {
        const levels = Object.fromEntries([...regionForm.querySelectorAll('[data-region-level]')]
            .map((select) => [select.dataset.regionLevel, select]));
        const selectsWrap = regionForm.querySelector('[data-region-selects]');
        const fallbackWrap = regionForm.querySelector('[data-region-fallback]');
        const fallbackNotice = regionForm.querySelector('[data-region-fallback-notice]');
        const fallbackInputs = [...regionForm.querySelectorAll('[data-fallback-name]')];
        const base = regionForm.dataset.apiBase.replace(/\/$/, '');
        const cache = new Map();
        let revision = 0;
        let availablePostalCodes = [];

        const getData = async (path) => {
            if (!cache.has(path)) {
                const request = (async () => {
                    const controller = new AbortController();
                    const timeout = window.setTimeout(() => controller.abort(), 8000);
                    try {
                        const response = await fetch(`${base}${path}`, {
                            headers: { Accept: 'application/json' },
                            signal: controller.signal,
                        });
                        if (!response.ok) throw new Error('Daftar wilayah tidak dapat dimuat.');
                        const payload = await response.json();
                        if (!Array.isArray(payload.data)) throw new Error('Format daftar wilayah tidak sesuai.');
                        return payload.data;
                    } finally {
                        window.clearTimeout(timeout);
                    }
                })();
                cache.set(path, request);
            }
            try {
                return await cache.get(path);
            } catch (error) {
                cache.delete(path);
                throw error;
            }
        };

        const setOptions = (select, items, placeholder, selectedName = '') => {
            select.replaceChildren(new Option(placeholder, ''));
            items.forEach((item) => {
                const option = new Option(item.name, item.name);
                option.dataset.id = item.id;
                if (item.postal_code) option.dataset.postalCode = item.postal_code;
                select.add(option);
            });
            const match = [...select.options].find((option) => option.value.toLocaleLowerCase('id-ID') === selectedName.trim().toLocaleLowerCase('id-ID'));
            select.value = match ? match.value : '';
            select.disabled = items.length === 0;
        };

        const resetSelect = (select, placeholder) => {
            select.replaceChildren(new Option(placeholder, ''));
            select.disabled = true;
        };

        const resetPostal = (placeholder = 'Pilih kelurahan/desa terlebih dahulu') => {
            const postal = levels.postal;
            availablePostalCodes = [];
            postal.replaceChildren(new Option(placeholder, ''));
            postal.disabled = true;
        };

        const activateManualEntry = () => {
            const currentValues = {
                provinsi: levels.province.value,
                kabupaten_kota: levels.regency.value,
                kecamatan: levels.district.value,
                kelurahan_desa: levels.village.value,
                kode_pos: levels.postal.value,
            };
            selectsWrap.hidden = true;
            if (fallbackNotice) fallbackNotice.hidden = false;
            Object.values(levels).forEach((select) => { select.disabled = true; });
            fallbackInputs.forEach((input) => {
                input.name = input.dataset.fallbackName;
                input.required = true;
                input.disabled = false;
                input.value = currentValues[input.dataset.fallbackName] || input.value;
            });
            fallbackWrap.hidden = false;
        };

        const selectedId = (select) => select.selectedOptions[0]?.dataset.id || '';
        const old = {
            province: regionForm.dataset.oldProvince || '',
            regency: regionForm.dataset.oldRegency || '',
            district: regionForm.dataset.oldDistrict || '',
            village: regionForm.dataset.oldVillage || '',
            postal: regionForm.dataset.oldPostal || '',
        };

        const setPostal = (village, requestedPostal = '', districtPostalCodes = []) => {
            const postal = levels.postal;
            const villagePostalCode = String(village?.postal_code || '');
            const codes = /^\d{5}$/.test(villagePostalCode)
                ? [villagePostalCode]
                : [...new Set(districtPostalCodes.map(String).filter((code) => /^\d{5}$/.test(code)))];
            postal.replaceChildren(new Option(codes.length ? 'Pilih kode pos' : 'Kode pos belum tersedia', ''));
            codes.forEach((code) => postal.add(new Option(code, code)));
            postal.disabled = codes.length === 0;
            postal.value = requestedPostal && codes.includes(requestedPostal) ? requestedPostal : '';
            return codes.length > 0;
        };

        const loadVillages = async (selectedVillage = '', selectedPostal = '', currentRevision = revision) => {
            const districtId = selectedId(levels.district);
            resetSelect(levels.village, 'Memuat kelurahan/desa…');
            resetPostal();
            if (!districtId) return;
            const items = await getData(`/districts/${encodeURIComponent(districtId)}/villages`);
            if (currentRevision !== revision) return;
            setOptions(levels.village, items, 'Pilih kelurahan/desa', selectedVillage);
            availablePostalCodes = [...new Set(items
                .map((item) => String(item.postal_code || ''))
                .filter((code) => /^\d{5}$/.test(code)))];
            const village = items.find((item) => item.name === levels.village.value);
            if (village) setPostal(village, selectedPostal, availablePostalCodes);
        };

        const loadDistricts = async (selectedDistrict = '', selectedVillage = '', selectedPostal = '', currentRevision = revision) => {
            const regencyId = selectedId(levels.regency);
            resetSelect(levels.district, 'Memuat kecamatan…');
            resetSelect(levels.village, 'Pilih kecamatan terlebih dahulu');
            resetPostal();
            if (!regencyId) return;
            const items = await getData(`/regencies/${encodeURIComponent(regencyId)}/districts`);
            if (currentRevision !== revision) return;
            setOptions(levels.district, items, 'Pilih kecamatan', selectedDistrict);
            if (levels.district.value) await loadVillages(selectedVillage, selectedPostal, currentRevision);
        };

        const loadRegencies = async (selectedRegency = '', selectedDistrict = '', selectedVillage = '', selectedPostal = '', currentRevision = revision) => {
            const provinceId = selectedId(levels.province);
            resetSelect(levels.regency, 'Memuat kabupaten/kota…');
            resetSelect(levels.district, 'Pilih kabupaten/kota terlebih dahulu');
            resetSelect(levels.village, 'Pilih kecamatan terlebih dahulu');
            resetPostal();
            if (!provinceId) return;
            const items = await getData(`/provinces/${encodeURIComponent(provinceId)}/regencies`);
            if (currentRevision !== revision) return;
            setOptions(levels.regency, items, 'Pilih kabupaten/kota', selectedRegency);
            if (levels.regency.value) await loadDistricts(selectedDistrict, selectedVillage, selectedPostal, currentRevision);
        };

        const restoreOldSelection = async () => {
            const currentRevision = ++revision;
            try {
                const items = await getData('/provinces');
                if (currentRevision !== revision) return;
                setOptions(levels.province, items, 'Pilih provinsi', old.province);
                if (levels.province.value) {
                    await loadRegencies(old.regency, old.district, old.village, old.postal, currentRevision);
                }
            } catch (_) {
                if (currentRevision === revision) activateManualEntry();
            }
        };

        levels.province.addEventListener('change', async () => {
            const currentRevision = ++revision;
            old.regency = old.district = old.village = old.postal = '';
            try { await loadRegencies('', '', '', '', currentRevision); }
            catch (_) { if (currentRevision === revision) activateManualEntry(); }
        });
        levels.regency.addEventListener('change', async () => {
            const currentRevision = ++revision;
            old.district = old.village = old.postal = '';
            try { await loadDistricts('', '', '', currentRevision); }
            catch (_) { if (currentRevision === revision) activateManualEntry(); }
        });
        levels.district.addEventListener('change', async () => {
            const currentRevision = ++revision;
            old.village = old.postal = '';
            try { await loadVillages('', '', currentRevision); }
            catch (_) { if (currentRevision === revision) activateManualEntry(); }
        });
        levels.village.addEventListener('change', () => {
            const village = [...levels.village.options].find((option) => option.value === levels.village.value);
            if (village) setPostal({ postal_code: village.dataset.postalCode }, '', availablePostalCodes);
            else resetPostal();
        });
        restoreOldSelection();
    }
})();

(() => {
    const wrapperSelector = '[data-ajax-pagination-wrapper]';
    const wait = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));

    const getPaginationLink = (target) => {
        const link = target instanceof Element ? target.closest('a[href]') : null;
        if (!link || !link.closest(wrapperSelector) || !link.closest('.training-pagination, .pagination')) return null;
        return link;
    };

    const showLoading = (wrapper) => {
        wrapper.setAttribute('aria-busy', 'true');
        let indicator = wrapper.querySelector('[data-ajax-table-loading]');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.className = 'ajax-table-loading';
            indicator.dataset.ajaxTableLoading = '';
            indicator.setAttribute('role', 'status');
            indicator.setAttribute('aria-live', 'polite');
            indicator.textContent = 'Memuat...';
            wrapper.append(indicator);
        }
    };

    const loadTable = async (url, pushHistory = true) => {
        const wrapper = document.querySelector(wrapperSelector);
        if (!wrapper || wrapper.getAttribute('aria-busy') === 'true') return;

        const targetUrl = new URL(url, window.location.href);
        if (targetUrl.origin !== window.location.origin) return;

        showLoading(wrapper);
        const request = fetch(targetUrl.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            credentials: 'same-origin',
        });

        try {
            const [response] = await Promise.all([request, wait(300)]);
            if (!response.ok) throw new Error(`Pagination request failed: ${response.status}`);

            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const partial = parsed.querySelector('[data-ajax-table-content]');
            if (!partial) throw new Error('Pagination response did not contain the table partial.');

            wrapper.innerHTML = partial.innerHTML;
            wrapper.removeAttribute('aria-busy');
            if (pushHistory) window.history.pushState({ ajaxPagination: true }, '', targetUrl.href);
        } catch (error) {
            console.error('Gagal memuat halaman tabel:', error);
            window.location.assign(targetUrl.href);
        }
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = getPaginationLink(event.target);
        if (!link || link.target && link.target !== '_self') return;

        event.preventDefault();
        loadTable(link.href);
    });

    window.addEventListener('popstate', () => {
        if (document.querySelector(wrapperSelector)) loadTable(window.location.href, false);
    });
})();
