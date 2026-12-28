/*! ajaxLogin3: окно входа, регистрации и сброса пароля. Без зависимостей. */
(() => {
    'use strict';

    if (window.AjaxLogin3) return;

    const instances = new Map();

    class LoginModal {
        constructor(config, dialog) {
            this.config = config;
            this.dialog = dialog;
            this.content = dialog.querySelector('[data-ajaxlogin-content]');
            this.message = dialog.querySelector('[data-ajaxlogin-message]');
            this.action = '';
            this.request = null;

            dialog.addEventListener('submit', (event) => this.onSubmit(event));
            dialog.addEventListener('close', () => this.request?.abort());

            // Закрываем по фону, только если нажатие и началось, и закончилось на нём
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (event) => {
                pressedOutside = event.target === dialog;
            });
            dialog.addEventListener('click', (event) => {
                if (pressedOutside && event.target === dialog) this.close();
            });
        }

        open(action) {
            if (!this.dialog.open) this.dialog.showModal();
            this.action = action;
            this.dialog.querySelectorAll('[data-ajaxlogin]').forEach((tab) => {
                if (tab.dataset.ajaxlogin === action) tab.setAttribute('aria-current', 'true');
                else tab.removeAttribute('aria-current');
            });
            this.content.replaceChildren();
            this.emit('open');
            return this.send(new FormData());
        }

        close() {
            this.dialog.close();
        }

        onSubmit(event) {
            const form = event.target;
            if (!this.content.contains(form)) return;
            event.preventDefault();
            if (this.busy) return;

            const data = new FormData(form);
            if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value);
            this.send(data, form);
        }

        async send(data, form = null) {
            this.request?.abort();
            const request = new AbortController();
            this.request = request;

            data.set('al3_action', this.action);
            data.set('al3_key', this.config.key);
            data.set('al3_token', this.config.token);

            this.showMessage('');
            this.setBusy(true, form);

            try {
                const response = await fetch(this.config.actionUrl, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    signal: request.signal
                });
                const result = await response.json();
                if (this.apply(result, form)) return; // Страница уходит, форму не разблокируем
            } catch (error) {
                if (request.signal.aborted) return;
                this.showMessage(this.config.errorText);
                this.emit('error', { message: this.config.errorText });
            }
            if (this.request === request) {
                this.request = null;
                this.setBusy(false, form);
            }
        }

        apply(result, form) {
            if (!result.success) {
                const message = result.message || this.config.errorText;
                this.showMessage(message);
                this.emit('error', { message });
                return false;
            }

            if (result.redirect || result.reload) {
                // Свой обработчик может отменить переход через preventDefault()
                if (!this.emit('success', result)) return false;
                if (result.redirect) window.location.assign(result.redirect);
                else window.location.reload();
                return true;
            }

            const values = form ? LoginModal.readValues(form) : null;
            this.content.innerHTML = result.html;
            const next = this.content.querySelector('form');
            if (next && values) LoginModal.writeValues(next, values);
            this.markErrors(form !== null);
            this.emit('loaded');
            if (form && !next) this.emit('success', result);
            return false;
        }

        markErrors(submitted) {
            let first = null;
            this.content.querySelectorAll('[data-ajaxlogin-error]').forEach((box) => {
                const hasError = box.textContent.trim() !== '';
                box.hidden = !hasError;
                const input = box.closest('label')?.querySelector('input, select, textarea');
                if (!hasError || !input) return;
                input.setAttribute('aria-invalid', 'true');
                first = first || input;
            });

            const target = first
                || this.content.querySelector('input:not([type="hidden"]):not([tabindex="-1"])');
            if (target) {
                target.focus();
            } else if (submitted) {
                this.content.tabIndex = -1;
                this.content.focus();
            }
        }

        setBusy(busy, form) {
            this.busy = busy;
            this.content.setAttribute('aria-busy', String(busy));
            this.dialog.classList.toggle('is-loading', busy);
            form?.querySelectorAll('[type="submit"]').forEach((button) => {
                button.disabled = busy;
            });
        }

        showMessage(text) {
            this.message.textContent = text;
            this.message.hidden = text === '';
        }

        emit(name, detail = {}) {
            return this.dialog.dispatchEvent(new CustomEvent(`ajaxlogin3:${name}`, {
                bubbles: true,
                cancelable: name === 'success',
                detail: { action: this.action, ...detail }
            }));
        }

        // Введённое остаётся в браузере: сервер значения (и пароли) назад не присылает
        static readValues(form) {
            const values = new Map();
            for (const field of form.elements) {
                if (!field.name || ['hidden', 'password', 'file', 'submit', 'button'].includes(field.type)) continue;
                const value = ['checkbox', 'radio'].includes(field.type)
                    ? { checked: field.checked }
                    : { value: field.value };
                values.set(LoginModal.fieldKey(field), value);
            }
            return values;
        }

        static writeValues(form, values) {
            for (const field of form.elements) {
                const saved = field.name && values.get(LoginModal.fieldKey(field));
                if (saved) Object.assign(field, saved);
            }
        }

        static fieldKey(field) {
            return ['checkbox', 'radio'].includes(field.type) ? `${field.name}=${field.value}` : field.name;
        }
    }

    function find(key) {
        if (instances.has(key)) return instances.get(key);
        if (instances.size > 1) {
            console.warn('ajaxLogin3: на странице несколько окон, открыто первое. Добавьте кнопке data-ajaxlogin-key="[[+key]]".');
        }
        return instances.values().next().value;
    }

    function init() {
        document.querySelectorAll('script[data-ajaxlogin-config]').forEach((script) => {
            const config = JSON.parse(script.textContent);
            const dialog = document.querySelector(`dialog[data-ajaxlogin-modal="${CSS.escape(config.key)}"]`);
            if (dialog && !instances.has(config.key)) {
                instances.set(config.key, new LoginModal(config, dialog));
            }
        });
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest?.('[data-ajaxlogin], [data-ajaxlogin-close]');
        if (!trigger) return;

        const modal = find(trigger.closest('dialog')?.dataset.ajaxloginModal || trigger.dataset.ajaxloginKey);
        if (!modal) return;

        event.preventDefault();
        if ('ajaxloginClose' in trigger.dataset) modal.close();
        else modal.open(trigger.dataset.ajaxlogin);
    });

    window.AjaxLogin3 = {
        open: (action = 'Login', key = undefined) => find(key)?.open(action),
        close: (key = undefined) => find(key)?.close()
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
