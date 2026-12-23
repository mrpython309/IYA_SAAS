(function (global) {
    'use strict';

    function timeValue(value, fallback) {
        var match = String(value == null ? fallback : value).trim().match(/^(\d{1,2}):(\d{2})(?::00)?$/);
        if (!match || Number(match[1]) > 23 || Number(match[2]) > 59) return '';
        return match[1].padStart(2, '0') + ':' + match[2];
    }

    function normalized(screen) {
        return {
            enabled: screen.power_schedule_enabled !== false && screen.power_schedule_enabled !== 0 && screen.power_schedule_enabled !== '0',
            on: timeValue(screen.power_on_time, '06:00'),
            off: timeValue(screen.power_off_time, '23:00')
        };
    }

    function equal(a, b) {
        return a.enabled === b.enabled && a.on === b.on && a.off === b.off;
    }

    function clock(time) {
        var parts = time.split(':');
        var hour = Number(parts[0]);
        return (hour % 12 || 12) + ':' + parts[1] + (hour >= 12 ? ' PM' : ' AM');
    }

    function validation(draft) {
        if (!draft.enabled) return {};
        var errors = {};
        if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(draft.on)) errors.on = 'Choose a valid wake time.';
        if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(draft.off)) errors.off = 'Choose a valid sleep time.';
        if (!errors.on && !errors.off && draft.on === draft.off) {
            errors.off = 'Choose different wake and sleep times. Turn off the daily schedule for all-day playback.';
        }
        return errors;
    }

    function summary(draft) {
        if (!draft.enabled) return 'Daily schedule is off. Playback stays on unless you turn it off manually.';
        if (Object.keys(validation(draft)).length) return 'Choose when playback should wake and sleep each day.';
        var start = Number(draft.on.slice(0, 2)) * 60 + Number(draft.on.slice(3));
        var end = Number(draft.off.slice(0, 2)) * 60 + Number(draft.off.slice(3));
        var duration = (end - start + 1440) % 1440;
        var hours = Math.floor(duration / 60);
        var minutes = duration % 60;
        var length = (hours ? hours + ' hr' + (hours === 1 ? '' : 's') : '') + (hours && minutes ? ' ' : '') + (minutes ? minutes + ' min' : '');
        return 'Wake at ' + clock(draft.on) + '; sleep at ' + clock(draft.off) + (end < start ? ' the next day' : '') + '. Playback runs for ' + length + ' daily.';
    }

    function PowerScheduleEditor(root, options) {
        this.root = root;
        this.options = options || {};
        this.records = new Map();
        this.currentId = null;
        this.canManage = root.dataset.canManage !== 'false';
        this.enabled = root.querySelector('[data-schedule-enabled]');
        this.on = root.querySelector('[data-schedule-on]');
        this.off = root.querySelector('[data-schedule-off]');
        this.saveButton = root.querySelector('[data-schedule-save]');
        this.resetButton = root.querySelector('[data-schedule-reset]');
        var editor = this;
        [this.enabled, this.on, this.off].forEach(function (field) {
            field.addEventListener('input', function () { editor.capture(); });
            field.addEventListener('change', function () { editor.capture(); });
        });
        this.saveButton.addEventListener('click', function () { editor.save(); });
        this.resetButton.addEventListener('click', function () { editor.reset(); });
        root.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
                event.preventDefault();
                editor.save();
            }
        });
    }

    PowerScheduleEditor.prototype.setScreen = function (screen, pollStartedAt) {
        var id = String(screen.id);
        var incoming = normalized(screen);
        var record = this.records.get(id);
        if (!record) {
            record = { saved: incoming, draft: Object.assign({}, incoming), dirty: false, saving: false, savedAt: 0, errors: {}, message: '', kind: '' };
            this.records.set(id, record);
        }
        var changedScreen = this.currentId !== id;
        var editing = !changedScreen && this.root.contains(document.activeElement);
        var stale = (pollStartedAt != null && pollStartedAt < record.savedAt) || (pollStartedAt == null && record.savedAt > 0);
        if (!record.dirty && !record.saving && !editing && !stale) {
            record.saved = incoming;
            record.draft = Object.assign({}, incoming);
        }
        record.url = screen.controls_url;
        record.timezone = screen.power_schedule_timezone || this.root.dataset.timezone || 'Asia/Kolkata';
        if (!stale) {
            record.manualOn = screen.is_powered_on !== false && screen.is_powered_on !== 0 && screen.is_powered_on !== '0';
            record.operating = screen.is_operating;
        }
        record.onSaved = screen.onSaved;
        this.currentId = id;
        this.root.dataset.screenId = id;
        this.render(changedScreen || !editing);
    };

    PowerScheduleEditor.prototype.updateManualPower = function (id, manualOn, operating) {
        var record = this.records.get(String(id));
        if (!record) return;
        record.manualOn = manualOn;
        record.operating = operating;
        if (this.currentId === String(id)) this.render(false);
    };

    PowerScheduleEditor.prototype.capture = function () {
        var record = this.records.get(this.currentId);
        if (!record || record.saving || !this.canManage) return;
        record.draft = { enabled: this.enabled.checked, on: this.on.value, off: this.off.value };
        record.dirty = !equal(record.draft, record.saved);
        record.errors = {};
        record.message = record.dirty ? 'Unsaved changes' : '';
        record.kind = '';
        this.render(false);
    };

    PowerScheduleEditor.prototype.reset = function () {
        var record = this.records.get(this.currentId);
        if (!record || record.saving) return;
        record.draft = Object.assign({}, record.saved);
        record.dirty = false;
        record.errors = {};
        record.message = 'Changes discarded.';
        record.kind = '';
        this.render(true);
    };

    PowerScheduleEditor.prototype.render = function (writeValues) {
        var record = this.records.get(this.currentId);
        if (!record) return;
        if (writeValues) {
            this.enabled.checked = record.draft.enabled;
            this.on.value = record.draft.on;
            this.off.value = record.draft.off;
        }
        this.enabled.disabled = !this.canManage || record.saving;
        this.on.disabled = this.off.disabled = !this.canManage || record.saving || !record.draft.enabled;
        this.saveButton.disabled = !this.canManage || record.saving || !record.dirty;
        this.saveButton.textContent = record.saving ? 'Saving…' : 'Save schedule';
        this.resetButton.disabled = record.saving || !record.dirty;
        this.root.querySelector('[data-schedule-summary]').textContent = summary(record.draft);
        this.root.querySelector('[data-schedule-timezone]').textContent = 'Timezone: ' + record.timezone;
        this.root.querySelector('[data-schedule-manual-warning]').hidden = record.manualOn !== false;
        var state = this.root.querySelector('[data-schedule-state]');
        state.textContent = record.manualOn === false ? 'Manual standby' : record.operating === false ? 'Sleeping now' : record.operating === true ? 'Awake now' : '';
        var status = this.root.querySelector('[data-schedule-status]');
        status.textContent = record.message;
        status.dataset.kind = record.kind;
        ['on', 'off'].forEach(function (key) {
            var field = key === 'on' ? this.on : this.off;
            var error = this.root.querySelector('[data-schedule-error="' + key + '"]');
            error.textContent = record.errors[key] || '';
            error.hidden = !record.errors[key];
            field.setAttribute('aria-invalid', record.errors[key] ? 'true' : 'false');
        }, this);
    };

    PowerScheduleEditor.prototype.save = async function () {
        var id = this.currentId;
        var record = this.records.get(id);
        if (!record || record.saving || !record.dirty || !this.canManage) return;
        record.errors = validation(record.draft);
        if (Object.keys(record.errors).length) {
            record.message = 'Check the highlighted times.';
            record.kind = 'error';
            this.render(false);
            (record.errors.on ? this.on : this.off).focus();
            return;
        }
        var submitted = Object.assign({}, record.draft);
        record.saving = true;
        record.message = 'Saving schedule…';
        record.kind = '';
        this.render(false);
        try {
            var response = await fetch(record.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.options.csrfToken || (document.querySelector('meta[name="csrf-token"]') || {}).content || ''
                },
                body: JSON.stringify({
                    power_schedule_enabled: submitted.enabled,
                    power_on_time: submitted.on || null,
                    power_off_time: submitted.off || null
                })
            });
            var result = await response.json().catch(function () { return {}; });
            if (!response.ok || !result.success) {
                if (result.errors) {
                    record.errors.on = (result.errors.power_on_time || [])[0];
                    record.errors.off = (result.errors.power_off_time || [])[0];
                }
                var message = response.status === 419 || response.status === 401
                    ? 'Your session expired. Refresh and sign in, then try again.'
                    : response.status === 403 ? 'You do not have permission to change this schedule.'
                    : response.status === 422 ? 'Check the highlighted times and try again.'
                    : 'Could not save the schedule. Please try again.';
                var serverError = new Error(message);
                serverError.userMessage = true;
                throw serverError;
            }
            var screen = result.screen || {
                power_schedule_enabled: submitted.enabled,
                power_on_time: submitted.on,
                power_off_time: submitted.off
            };
            record.saved = normalized(screen);
            record.draft = Object.assign({}, record.saved);
            record.dirty = false;
            record.errors = {};
            record.savedAt = Date.now();
            if (screen.is_powered_on != null) record.manualOn = screen.is_powered_on;
            record.operating = screen.is_operating;
            record.message = submitted.enabled ? 'Daily schedule saved.' : 'Daily schedule turned off.';
            record.kind = 'success';
            if (typeof record.onSaved === 'function') record.onSaved(screen, record.savedAt);
        } catch (error) {
            record.message = error.userMessage ? error.message
                : 'Could not connect. Your changes are kept; try saving again.';
            record.kind = 'error';
        } finally {
            record.saving = false;
            if (this.currentId === id) this.render(true);
        }
    };

    global.PowerScheduleEditor = PowerScheduleEditor;
})(window);
