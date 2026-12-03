const workspace = document.querySelector('[data-workspace-shell]');

if (workspace) {
    const toggle = workspace.querySelector('[data-sidebar-toggle]');
    const closeButton = workspace.querySelector('[data-sidebar-close]');

    const closeSidebar = () => {
        workspace.classList.remove('sidebar-open');
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.setAttribute('aria-label', 'Open navigation');
    };

    toggle?.addEventListener('click', () => {
        const isOpen = workspace.classList.toggle('sidebar-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });

    closeButton?.addEventListener('click', closeSidebar);
    workspace.querySelectorAll('.workspace-nav a').forEach((link) => {
        link.addEventListener('click', closeSidebar);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
}

const formatFileSize = (bytes) => {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const bindFileFields = (root = document) => {
    root.querySelectorAll('[data-file-field]').forEach((field) => {
        if (field.dataset.bound === 'true') {
            return;
        }

        const input = field.querySelector('[data-file-input]');
        const label = field.querySelector('[data-file-label]');
        const hint = field.querySelector('.file-field-copy small');
        const action = field.querySelector('.file-field-action');
        if (!input || !label) {
            return;
        }

        const defaultLabel = label.textContent.trim() || 'Choose a file';
        const defaultHint = hint?.textContent.trim() || '';
        const defaultAction = action?.textContent.trim() || 'Browse';

        const sync = () => {
            const file = input.files?.[0];
            field.classList.toggle('has-file', Boolean(file));
            if (file) {
                label.textContent = file.name;
                if (hint) {
                    hint.textContent = formatFileSize(file.size);
                }
                if (action) {
                    action.textContent = 'Change';
                }
            } else {
                label.textContent = defaultLabel;
                if (hint) {
                    hint.textContent = defaultHint;
                }
                if (action) {
                    action.textContent = defaultAction;
                }
            }
        };

        input.addEventListener('change', sync);
        input.addEventListener('focus', () => field.classList.add('is-focused'));
        input.addEventListener('blur', () => field.classList.remove('is-focused'));

        ['dragenter', 'dragover'].forEach((eventName) => {
            field.addEventListener(eventName, (event) => {
                event.preventDefault();
                field.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            field.addEventListener(eventName, (event) => {
                event.preventDefault();
                field.classList.remove('is-dragging');
            });
        });

        field.dataset.bound = 'true';
        field._resetFileField = () => {
            input.value = '';
            sync();
        };
        sync();
    });
};

bindFileFields();

const courseBuilder = document.querySelector('[data-course-builder]');

if (courseBuilder) {
    const storageKey = `course-builder-tab:${window.location.pathname}`;
    const tabs = [...courseBuilder.querySelectorAll('[data-cb-tab]')];
    const panels = [...courseBuilder.querySelectorAll('[data-cb-panel]')];
    const scrim = courseBuilder.querySelector('[data-cb-scrim]');

    const slugify = (value) =>
        value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');

    const activateTab = (name) => {
        const next = tabs.find((tab) => tab.dataset.cbTab === name) ? name : 'overview';

        tabs.forEach((tab) => {
            const active = tab.dataset.cbTab === next;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });

        panels.forEach((panel) => {
            const active = panel.dataset.cbPanel === next;
            panel.classList.toggle('is-active', active);
            panel.hidden = !active;
        });

        window.sessionStorage.setItem(storageKey, next);
        if (window.location.hash !== `#${next}`) {
            history.replaceState(null, '', `#${next}`);
        }
    };

    const openDrawer = (name) => {
        const drawer = courseBuilder.querySelector(`[data-cb-drawer="${name}"]`);
        if (!drawer) {
            return;
        }

        courseBuilder.querySelectorAll('[data-cb-drawer]').forEach((item) => {
            item.hidden = true;
            item.setAttribute('aria-hidden', 'true');
        });

        drawer.hidden = false;
        drawer.setAttribute('aria-hidden', 'false');
        if (scrim) {
            scrim.hidden = false;
        }
        document.body.style.overflow = 'hidden';
        drawer.querySelector('input, textarea, select, button')?.focus();
    };

    const closeDrawers = () => {
        courseBuilder.querySelectorAll('[data-cb-drawer]').forEach((item) => {
            item.hidden = true;
            item.setAttribute('aria-hidden', 'true');
        });
        if (scrim) {
            scrim.hidden = true;
        }
        document.body.style.overflow = '';
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab.dataset.cbTab));
    });

    courseBuilder.querySelectorAll('[data-cb-accordion]').forEach((module) => {
        const toggle = module.querySelector('[data-cb-accordion-toggle]');
        const body = module.querySelector('.cb-module-body');
        if (!toggle || !body) {
            return;
        }

        toggle.addEventListener('click', () => {
            const open = module.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
            body.hidden = !open;
        });
    });

    courseBuilder.querySelectorAll('[data-cb-slug-form]').forEach((form) => {
        const source = form.querySelector('[data-cb-slug-source]');
        const target = form.querySelector('[data-cb-slug-target]');
        if (!source || !target) {
            return;
        }

        let manual = target.dataset.manual === 'true' || target.value.length > 0;

        target.addEventListener('input', () => {
            manual = target.value.trim().length > 0;
            target.dataset.manual = String(manual);
        });

        source.addEventListener('input', () => {
            if (!manual || target.value === '' || target.value === slugify(source.dataset.lastTitle || '')) {
                target.value = slugify(source.value);
                manual = false;
            }
            source.dataset.lastTitle = source.value;
        });
    });

    courseBuilder.querySelectorAll('[data-cb-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const drawerName = button.dataset.cbOpen;
            openDrawer(drawerName);

            if (drawerName === 'lesson-drawer') {
                const form = courseBuilder.querySelector('[data-cb-lesson-form]');
                const label = courseBuilder.querySelector('[data-cb-lesson-module-label]');
                if (form && button.dataset.action) {
                    form.action = button.dataset.action;
                    form.reset();
                    const slug = form.querySelector('[data-cb-slug-target]');
                    if (slug) {
                        slug.dataset.manual = 'false';
                    }
                }
                if (label) {
                    label.textContent = button.dataset.moduleTitle || 'Module';
                }
            }

            if (drawerName === 'resource-drawer') {
                const form = courseBuilder.querySelector('[data-cb-resource-form]');
                const label = courseBuilder.querySelector('[data-cb-resource-lesson-label]');
                if (form && button.dataset.action) {
                    form.action = button.dataset.action;
                    form.reset();
                    form.querySelectorAll('[data-file-field]').forEach((field) => {
                        field._resetFileField?.();
                    });
                }
                if (label) {
                    label.textContent = button.dataset.lessonTitle || 'Lesson';
                }
            }
        });
    });

    courseBuilder.querySelectorAll('[data-cb-close]').forEach((button) => {
        button.addEventListener('click', closeDrawers);
    });
    scrim?.addEventListener('click', closeDrawers);

    courseBuilder.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const panel = form.closest('[data-cb-panel]');
            if (panel?.dataset.cbPanel) {
                window.sessionStorage.setItem(storageKey, panel.dataset.cbPanel);
            } else if (form.closest('[data-cb-drawer]')) {
                window.sessionStorage.setItem(storageKey, 'curriculum');
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDrawers();
        }
    });

    const hashTab = window.location.hash.replace('#', '');
    const savedTab = window.sessionStorage.getItem(storageKey);
    activateTab(hashTab || savedTab || 'overview');
}

const bindQuestionForms = (root = document) => {
    root.querySelectorAll('[data-question-form]').forEach((formRoot) => {
        if (formRoot.dataset.bound === 'true') {
            return;
        }

        const typeSelect = formRoot.querySelector('[data-question-type]');
        const choicesWrap = formRoot.querySelector('[data-question-choices]');
        const choiceList = formRoot.querySelector('[data-choice-list]');
        const help = formRoot.querySelector('[data-choices-help]');
        const addButton = formRoot.querySelector('[data-add-choice]');
        const writtenField = formRoot.querySelector('[data-written-field]');

        if (!typeSelect || !choiceList || !choicesWrap || !writtenField) {
            return;
        }

        let options = [];
        let correct = [];

        try {
            options = JSON.parse(choiceList.dataset.options || '[]');
            correct = JSON.parse(choiceList.dataset.correct || '[]').map(Number);
        } catch (error) {
            options = ['', ''];
            correct = [];
        }

        if (!Array.isArray(options) || options.length === 0) {
            options = ['', ''];
        }

        const syncChoiceHighlight = () => {
            choiceList.querySelectorAll('.qb-choice-row').forEach((row) => {
                const selector = row.querySelector('input[type="radio"], input[type="checkbox"]');
                row.classList.toggle('is-correct', Boolean(selector?.checked));
            });
        };

        const render = () => {
            const type = typeSelect.value;
            const isWritten = type === 'short_answer';
            const isTrueFalse = type === 'true_false';
            const isMultiple = type === 'multiple_choice';

            choicesWrap.hidden = isWritten;
            writtenField.hidden = !isWritten;
            if (addButton) {
                addButton.hidden = isWritten || isTrueFalse;
            }

            if (help) {
                if (isTrueFalse) {
                    help.textContent = 'Choose True or False.';
                } else if (isMultiple) {
                    help.textContent = 'Tick every correct option.';
                } else {
                    help.textContent = 'Select the one correct option.';
                }
            }

            if (isTrueFalse) {
                options = ['True', 'False'];
                correct = [Number(correct[0] ?? 0)];
            } else if (!isWritten && options.length < 2) {
                options = [...options, '', ''].slice(0, 2);
            }

            choiceList.innerHTML = '';

            if (isWritten) {
                return;
            }

            options.forEach((option, index) => {
                const row = document.createElement('div');
                row.className = 'qb-choice-row';

                const marker = document.createElement('input');
                marker.type = isMultiple ? 'checkbox' : 'radio';
                marker.name = isMultiple ? 'correct_answers[]' : 'correct_answer';
                marker.value = String(index);
                marker.checked = correct.includes(index);
                marker.addEventListener('change', () => {
                    if (isMultiple) {
                        correct = [...choiceList.querySelectorAll('input[type="checkbox"]:checked')].map((input) => Number(input.value));
                    } else {
                        correct = [Number(marker.value)];
                    }
                    syncChoiceHighlight();
                });

                const text = document.createElement('input');
                text.type = 'text';
                text.name = 'options[]';
                text.maxLength = 300;
                text.value = option;
                text.placeholder = `Choice ${index + 1}`;
                text.readOnly = isTrueFalse;
                text.addEventListener('input', () => {
                    options[index] = text.value;
                });

                row.append(marker, text);

                if (!isTrueFalse) {
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'qb-choice-remove';
                    remove.textContent = 'Remove';
                    remove.hidden = options.length <= 2;
                    remove.addEventListener('click', () => {
                        if (options.length <= 2) {
                            return;
                        }
                        options.splice(index, 1);
                        correct = correct
                            .filter((value) => value !== index)
                            .map((value) => (value > index ? value - 1 : value));
                        render();
                    });
                    row.append(remove);
                }

                choiceList.append(row);
            });

            syncChoiceHighlight();
        };

        addButton?.addEventListener('click', () => {
            if (options.length >= 8) {
                return;
            }
            options.push('');
            render();
        });

        typeSelect.addEventListener('change', () => {
            if (typeSelect.value === 'true_false') {
                options = ['True', 'False'];
                correct = [0];
            } else if (typeSelect.value !== 'short_answer' && options.length < 2) {
                options = ['', ''];
            }
            render();
        });

        formRoot.dataset.bound = 'true';
        render();
    });
};

bindQuestionForms();

const questionBank = document.querySelector('[data-question-bank]');

if (questionBank) {
    const scrim = questionBank.querySelector('[data-qb-scrim]');
    const previewForm = questionBank.querySelector('[data-pdf-preview-form]');
    const importForm = questionBank.querySelector('[data-pdf-import-form]');
    const stagingList = questionBank.querySelector('[data-pdf-staging-list]');
    const statusEl = questionBank.querySelector('[data-pdf-status]');
    const countEl = questionBank.querySelector('[data-pdf-count]');
    const courseHidden = questionBank.querySelector('[data-pdf-course-id]');
    const previewSubmit = questionBank.querySelector('[data-pdf-preview-submit]');
    const previewUrl = previewForm?.action || '/staff/questions/import/preview';

    const openPanel = (name) => {
        questionBank.querySelectorAll('[data-qb-drawer]').forEach((panel) => {
            panel.hidden = true;
            panel.setAttribute('aria-hidden', 'true');
        });

        const panel = questionBank.querySelector(`[data-qb-drawer="${name}"]`);
        if (!panel) {
            return;
        }

        panel.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        if (scrim) {
            scrim.hidden = false;
        }
        document.body.style.overflow = 'hidden';
        bindFileFields(panel);
        bindQuestionForms(panel);
        panel.querySelector('input, textarea, select, button')?.focus();
    };

    const closePanels = () => {
        questionBank.querySelectorAll('[data-qb-drawer]').forEach((panel) => {
            panel.hidden = true;
            panel.setAttribute('aria-hidden', 'true');
        });
        if (scrim) {
            scrim.hidden = true;
        }
        document.body.style.overflow = '';
    };

    questionBank.querySelectorAll('[data-qb-open]').forEach((button) => {
        button.addEventListener('click', () => openPanel(button.dataset.qbOpen));
    });
    questionBank.querySelectorAll('[data-qb-close]').forEach((button) => {
        button.addEventListener('click', closePanels);
    });
    scrim?.addEventListener('click', closePanels);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePanels();
        }
    });

    const updateSelectedCount = () => {
        if (!countEl || !stagingList) {
            return;
        }
        const selected = stagingList.querySelectorAll('input[data-stage-selected]:checked').length;
        countEl.textContent = `${selected} selected`;
    };

    const renderStaging = (questions, courseId) => {
        if (!importForm || !stagingList) {
            return;
        }

        if (courseHidden) {
            courseHidden.value = courseId || '';
        }

        stagingList.innerHTML = '';

        questions.forEach((question, index) => {
            const item = document.createElement('article');
            item.className = 'qb-stage-item';

            const options = Array.isArray(question.options) ? question.options : [];
            const answers = Array.isArray(question.correct_answers) ? question.correct_answers : [];
            const answerKey = question.type === 'short_answer' ? (answers[0] || '') : '';

            const head = document.createElement('div');
            head.className = 'qb-stage-item-head';
            head.innerHTML = `
                <label class="check-field"><input type="checkbox" name="questions[${index}][selected]" value="1" checked data-stage-selected> Include</label>
                <select name="questions[${index}][type]">
                    <option value="single_choice">Single choice</option>
                    <option value="multiple_choice">Multiple choice</option>
                    <option value="true_false">True / false</option>
                    <option value="short_answer">Written</option>
                </select>
            `;
            head.querySelector('select').value = question.type;
            item.append(head);

            const promptField = document.createElement('label');
            promptField.className = 'field';
            promptField.innerHTML = `<span>Prompt</span><textarea name="questions[${index}][prompt]" rows="3" required maxlength="8000"></textarea>`;
            promptField.querySelector('textarea').value = question.prompt || '';
            item.append(promptField);

            const meta = document.createElement('div');
            meta.className = 'cb-form-grid';
            meta.innerHTML = `
                <label class="field">Bible reference<input name="questions[${index}][scripture_reference]" maxlength="160"></label>
                <label class="field">Points<input name="questions[${index}][points]" type="number" min="0.25" max="100" step="0.25"></label>
            `;
            meta.querySelector(`input[name="questions[${index}][scripture_reference]"]`).value = question.scripture_reference || '';
            meta.querySelector(`input[name="questions[${index}][points]"]`).value = question.points ?? 1;
            item.append(meta);

            const optionsWrap = document.createElement('div');
            if (question.type !== 'short_answer') {
                options.forEach((option, optionIndex) => {
                    const row = document.createElement('label');
                    row.className = 'qb-choice-row';
                    const marker = document.createElement('input');
                    marker.type = question.type === 'multiple_choice' ? 'checkbox' : 'radio';
                    marker.name = `questions[${index}][correct_answers][]`;
                    marker.value = String(optionIndex);
                    marker.checked = answers.map(Number).includes(optionIndex);
                    const text = document.createElement('input');
                    text.type = 'text';
                    text.name = `questions[${index}][options][]`;
                    text.maxLength = 300;
                    text.value = option;
                    row.append(marker, text);
                    optionsWrap.append(row);
                });
            }
            item.append(optionsWrap);

            const written = document.createElement('label');
            written.className = 'field';
            written.hidden = question.type !== 'short_answer';
            written.innerHTML = `<span>Expected written response</span><input name="questions[${index}][answer_key]" maxlength="1000">`;
            written.querySelector('input').value = answerKey;
            item.append(written);

            const explanation = document.createElement('label');
            explanation.className = 'field';
            explanation.innerHTML = `<span>Explanation</span><textarea name="questions[${index}][explanation]" rows="2" maxlength="5000"></textarea>`;
            explanation.querySelector('textarea').value = question.explanation || '';
            item.append(explanation);

            head.querySelector('[data-stage-selected]')?.addEventListener('change', updateSelectedCount);
            stagingList.append(item);
        });

        importForm.hidden = false;
        updateSelectedCount();
    };

    previewForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!statusEl || !previewSubmit) {
            return;
        }

        statusEl.hidden = false;
        statusEl.classList.remove('is-error');
        statusEl.textContent = 'Reading the PDF and generating questions…';
        previewSubmit.disabled = true;

        try {
            const response = await fetch(previewForm.getAttribute('action') || previewUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(previewForm),
            });

            const payload = await response.json();

            if (!response.ok) {
                const message = payload.message
                    || payload.errors?.pdf?.[0]
                    || Object.values(payload.errors || {}).flat()[0]
                    || 'Unable to generate questions from this PDF.';
                throw new Error(message);
            }

            statusEl.textContent = `${payload.questions.length} questions ready for review.`;
            renderStaging(payload.questions, payload.course_id);
        } catch (error) {
            statusEl.classList.add('is-error');
            statusEl.textContent = error.message || 'Unable to generate questions from this PDF.';
            if (importForm) {
                importForm.hidden = true;
            }
        } finally {
            previewSubmit.disabled = false;
        }
    });

    if (questionBank.hasAttribute('data-open-add')) {
        openPanel('question-drawer');
    }
}

