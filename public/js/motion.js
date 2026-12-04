(() => {
    const initializeMotion = () => {
        const body = document.body;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (!reduceMotion) {
            body.classList.add('motion-ready');

            document.querySelectorAll('[data-motion-form]').forEach((form) => {
                const items = form.querySelectorAll(
                    'h1, p, .motion-error, .auth-field, .auth-options, .btn-auth, .auth-link'
                );

                items.forEach((item, index) => {
                    item.dataset.motionItem = '';
                    item.style.setProperty('--motion-delay', `${Math.min(index * 45, 315)}ms`);
                });
            });
        }

        const formatCount = (value, decimals) => new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }).format(value);

        const animateCount = (element) => {
            if (element.dataset.countStarted === 'true') {
                return;
            }

            element.dataset.countStarted = 'true';
            const target = Number(element.dataset.countTarget);
            const decimals = Number(element.dataset.countDecimals || 0);

            if (!Number.isFinite(target)) {
                return;
            }

            const prefix = element.dataset.countPrefix || '';
            const suffix = element.dataset.countSuffix || '';
            const formatter = new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
            const render = (value) => {
                element.textContent = `${prefix}${formatter.format(value)}${suffix}`;
            };

            if (reduceMotion || target === 0) {
                render(target);
                return;
            }

            const fontSize = Number.parseFloat(window.getComputedStyle(element).fontSize) || 16;
            const finalWidth = element.getBoundingClientRect().width;
            element.style.minWidth = `${finalWidth / fontSize}em`;

            const startedAt = performance.now();
            const duration = 950;
            const tick = (now) => {
                const progress = Math.min((now - startedAt) / duration, 1);
                const easedProgress = 1 - ((1 - progress) ** 3);
                render(target * easedProgress);

                if (progress < 1) {
                    window.requestAnimationFrame(tick);
                } else {
                    render(target);
                }
            };

            window.requestAnimationFrame(tick);
        };

        const motionTargets = [
            ...document.querySelectorAll('[data-motion-reveal]'),
            ...document.querySelectorAll('[data-count-up]'),
            ...document.querySelectorAll('[data-motion-table] tbody tr'),
        ];

        if (reduceMotion) {
            document.querySelectorAll('[data-count-up]').forEach(animateCount);
        } else if ('IntersectionObserver' in window) {
            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }

                    const element = entry.target;
                    element.classList.add('motion-visible');

                    if (element.hasAttribute('data-count-up')) {
                        animateCount(element);
                    }

                    observer.unobserve(element);
                });
            }, { threshold: 0.12 });

            motionTargets.forEach((element, index) => {
                if (element.hasAttribute('data-motion-reveal')) {
                    element.style.setProperty('--motion-delay', `${Math.min(index * 45, 225)}ms`);
                } else if (element.matches('[data-motion-table] tbody tr')) {
                    const rowIndex = Array.from(element.parentElement.children).indexOf(element);
                    element.style.setProperty('--motion-delay', `${Math.min(rowIndex * 35, 245)}ms`);
                }

                revealObserver.observe(element);
            });
        } else {
            document.querySelectorAll('[data-motion-reveal], [data-motion-table] tbody tr').forEach((element) => {
                element.classList.add('motion-visible');
            });
            document.querySelectorAll('[data-count-up]').forEach(animateCount);
        }

        document.querySelectorAll('[data-registration-steps]').forEach((form) => {
            if (form.dataset.registrationStepsInitialized === 'true') {
                return;
            }

            form.dataset.registrationStepsInitialized = 'true';
            const panels = Array.from(form.querySelectorAll('[data-register-panel]'));
            const accountTypeInput = form.querySelector('[data-selected-account-type]');
            const accountChoices = Array.from(form.querySelectorAll('[data-account-type-choice]'));
            const continueButton = form.querySelector('[data-register-next]');
            const backButton = form.querySelector('[data-register-back]');
            const petugasNote = form.querySelector('[data-petugas-registration-note]');
            const submitLabel = form.querySelector('[data-register-submit-label]');

            if (!accountTypeInput || !continueButton || panels.length !== 2) {
                return;
            }

            const updateAccountSelection = () => {
                const selectedChoice = accountChoices.find((choice) => choice.checked);
                const accountType = selectedChoice ? selectedChoice.value : '';
                accountTypeInput.value = accountType;
                continueButton.disabled = accountType === '';

                accountChoices.forEach((choice) => {
                    choice.closest('.account-choice')?.classList.toggle('is-selected', choice.checked);
                });

                if (petugasNote) {
                    petugasNote.hidden = accountType !== 'petugas';
                }

                if (submitLabel) {
                    submitLabel.textContent = accountType
                        ? `Daftar sebagai ${accountType === 'petugas' ? 'Petugas' : 'Nasabah'}`
                        : 'Daftar';
                }
            };

            const setRegistrationStep = (step) => {
                panels.forEach((panel) => {
                    const isActive = Number(panel.dataset.registerPanel) === step;
                    panel.hidden = !isActive;
                    panel.disabled = !isActive;
                });

                form.querySelectorAll('[data-progress-step]').forEach((progressStep) => {
                    const stepNumber = Number(progressStep.dataset.progressStep);
                    progressStep.classList.toggle('is-current', stepNumber === step);
                    progressStep.classList.toggle('is-complete', stepNumber < step);

                    if (stepNumber === step) {
                        progressStep.setAttribute('aria-current', 'step');
                    } else {
                        progressStep.removeAttribute('aria-current');
                    }
                });

                form.dataset.currentRegistrationStep = String(step);
            };

            accountChoices.forEach((choice) => {
                choice.addEventListener('change', updateAccountSelection);
            });
            continueButton.addEventListener('click', () => {
                if (accountTypeInput.value === '') {
                    return;
                }

                setRegistrationStep(2);
                form.querySelector('#register-name')?.focus({ preventScroll: true });
            });
            backButton?.addEventListener('click', () => {
                setRegistrationStep(1);
                accountChoices.find((choice) => choice.checked)?.focus({ preventScroll: true });
            });

            const initialAccountType = form.dataset.initialAccount;
            const initialChoice = accountChoices.find((choice) => choice.value === initialAccountType);

            if (initialChoice) {
                initialChoice.checked = true;
                updateAccountSelection();
                setRegistrationStep(2);
            } else {
                accountTypeInput.value = '';
                updateAccountSelection();
                setRegistrationStep(1);
            }
        });

        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.target);
                const icon = button.querySelector('i');

                if (!input || !icon) {
                    return;
                }

                const showPassword = input.type === 'password';
                button.classList.add('is-toggling');
                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(showPassword));
                button.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');

                icon.classList.toggle('bi-eye', !showPassword);
                icon.classList.toggle('bi-eye-slash', showPassword);

                window.setTimeout(() => button.classList.remove('is-toggling'), 160);
            });
        });

        document.querySelectorAll('.auth-field').forEach((field) => {
            const input = field.querySelector('input');

            if (!input) {
                return;
            }

            if (!field.querySelector('.password-toggle')) {
                const status = document.createElement('span');
                status.className = 'field-status bi bi-check-circle-fill';
                status.setAttribute('aria-hidden', 'true');
                field.append(status);
            }

            const updateState = () => {
                const valid = input.value.length > 0 && input.checkValidity();
                field.classList.toggle('is-valid', valid);

                if (valid) {
                    input.removeAttribute('aria-invalid');
                }
            };

            input.addEventListener('blur', updateState);
            input.addEventListener('input', () => {
                if (input.hasAttribute('aria-invalid') && input.checkValidity()) {
                    input.removeAttribute('aria-invalid');
                }

                updateState();
            });
        });

        document.querySelectorAll('[data-motion-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!form.checkValidity()) {
                    return;
                }

                const button = form.querySelector('.btn-auth');
                if (!button || button.disabled) {
                    event.preventDefault();
                    return;
                }

                button.classList.add('is-loading');
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            });
        });

        document.querySelectorAll('[data-deposit-form]').forEach((form) => {
            const wasteSelect = form.querySelector('[name="waste_type_id"]');
            const weightInput = form.querySelector('[name="weight"]');
            const totalOutput = form.querySelector('[data-total-output]');

            if (!wasteSelect || !weightInput || !totalOutput) {
                return;
            }

            const updateTotal = () => {
                const price = Number(wasteSelect.selectedOptions[0]?.dataset.price || 0);
                const weight = Number(weightInput.value || 0);
                const total = price * weight;
                totalOutput.value = `Rp ${formatCount(total, 0)}`;
                wasteSelect.classList.toggle('is-selected', wasteSelect.value !== '');

                if (!reduceMotion && typeof totalOutput.animate === 'function') {
                    totalOutput.animate(
                        [{ opacity: 0.55, transform: 'scale(.985)' }, { opacity: 1, transform: 'scale(1)' }],
                        { duration: 200, easing: 'ease-out' },
                    );
                }
            };

            wasteSelect.addEventListener('change', updateTotal);
            weightInput.addEventListener('input', updateTotal);
            updateTotal();
        });

        document.querySelectorAll('[data-estimate-form]').forEach((form) => {
            const wasteSelect = form.querySelector('[data-estimate-waste]');
            const priceOutput = form.querySelector('[data-estimate-price]');
            const weightInput = form.querySelector('[data-estimate-weight]');
            const totalOutput = form.querySelector('[data-estimate-total]');

            if (!wasteSelect || !priceOutput || !weightInput || !totalOutput) {
                return;
            }

            const updateEstimate = () => {
                const selectedOption = wasteSelect.selectedOptions[0];
                const price = Number(selectedOption?.dataset.price);
                const weight = Number(weightInput.value);
                const hasPrice = wasteSelect.value !== '' && Number.isFinite(price);
                const hasWeight = weightInput.value !== '' && Number.isFinite(weight) && weight > 0;

                priceOutput.value = hasPrice ? `Rp ${formatCount(price, 0)} / kg` : '';
                totalOutput.value = hasPrice && hasWeight
                    ? `Rp ${formatCount(price * weight, 2)}`
                    : '';
            };

            wasteSelect.addEventListener('change', updateEstimate);
            weightInput.addEventListener('input', updateEstimate);
            updateEstimate();
        });

        document.querySelectorAll('[data-actual-total-form]').forEach((form) => {
            const weightInput = form.querySelector('[data-actual-weight]');
            const priceInput = form.querySelector('[data-actual-price]');
            const totalOutput = form.querySelector('[data-actual-total]');

            if (!weightInput || !priceInput || !totalOutput) {
                return;
            }

            const updateActualTotal = () => {
                const weight = Number(weightInput.value);
                const price = Number(priceInput.value);
                const hasValidValues = weightInput.value !== ''
                    && priceInput.value !== ''
                    && Number.isFinite(weight)
                    && Number.isFinite(price)
                    && weight > 0
                    && price > 0;

                totalOutput.value = hasValidValues
                    ? `Rp ${formatCount(weight * price, 2)}`
                    : '';
            };

            weightInput.addEventListener('input', updateActualTotal);
            priceInput.addEventListener('input', updateActualTotal);
            updateActualTotal();
        });

        document.querySelectorAll('[data-withdrawal-preview]').forEach((preview) => {
            const form = preview.closest('form');
            const amountInput = form?.querySelector('[name="amount"]');
            const balance = Number(preview.dataset.balance || 0);

            if (!amountInput) {
                return;
            }

            const updatePreview = () => {
                const amount = Number(amountInput.value || 0);
                const exceedsBalance = amount > balance;

                preview.textContent = exceedsBalance
                    ? 'Jumlah melebihi saldo yang tersedia.'
                    : amount > 0
                        ? `Saldo tetap Rp ${formatCount(balance, 0)} sampai pengajuan disetujui.`
                        : 'Saldo akan berkurang setelah pengajuan disetujui.';
                preview.classList.toggle('text-danger', exceedsBalance);
                preview.classList.toggle('text-secondary', !exceedsBalance);
                amountInput.setAttribute('aria-invalid', String(exceedsBalance));
            };

            amountInput.addEventListener('input', updatePreview);
        });

        document.querySelectorAll('[data-loading-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const message = form.dataset.confirmMessage;

                if (message && form.dataset.confirmed !== 'true') {
                    event.preventDefault();
                    const submitter = event.submitter;

                    if (window.Swal) {
                        window.Swal.fire({
                            title: 'Konfirmasi',
                            text: message,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, lanjutkan',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#15803d',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                form.dataset.confirmed = 'true';
                                submitter ? form.requestSubmit(submitter) : form.requestSubmit();
                            }
                        });
                    } else if (window.confirm(message)) {
                        form.dataset.confirmed = 'true';
                        submitter ? form.requestSubmit(submitter) : form.requestSubmit();
                    }

                    return;
                }

                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                }

                const button = event.submitter || form.querySelector('[type="submit"]');
                if (!button || button.disabled) {
                    return;
                }

                button.classList.add('is-loading');
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            });
        });
    };

    initializeMotion();
    document.addEventListener('recyclehub:content-loaded', initializeMotion);
})();
