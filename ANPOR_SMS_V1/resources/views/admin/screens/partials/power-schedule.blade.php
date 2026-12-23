<div class="power-schedule" id="{{ $prefix }}-power-editor"
     data-can-manage="{{ auth()->user()->hasPermission('screens.manage') ? 'true' : 'false' }}"
     data-timezone="{{ config('signage.timezone', config('app.timezone', 'Asia/Kolkata')) }}"
     role="group" aria-labelledby="{{ $prefix }}-power-heading">
    <div class="power-schedule__heading">
        <strong id="{{ $prefix }}-power-heading">Daily playback schedule</strong>
        <span class="power-schedule__state" data-schedule-state></span>
    </div>
    <label class="power-schedule__toggle">
        <input type="checkbox" data-schedule-enabled>
        <span>Schedule sleep and wake</span>
    </label>
    <p class="power-schedule__timezone" data-schedule-timezone>Timezone: {{ config('signage.timezone', config('app.timezone', 'Asia/Kolkata')) }}</p>
    <div class="power-schedule__times">
        <label class="power-schedule__field" for="{{ $prefix }}-wake-time">
            <span>Wake time</span>
            <input type="time" id="{{ $prefix }}-wake-time" data-schedule-on step="60" aria-describedby="{{ $prefix }}-wake-error {{ $prefix }}-schedule-summary">
            <span class="power-schedule__error" id="{{ $prefix }}-wake-error" data-schedule-error="on" hidden></span>
        </label>
        <label class="power-schedule__field" for="{{ $prefix }}-sleep-time">
            <span>Sleep time</span>
            <input type="time" id="{{ $prefix }}-sleep-time" data-schedule-off step="60" aria-describedby="{{ $prefix }}-sleep-error {{ $prefix }}-schedule-summary">
            <span class="power-schedule__error" id="{{ $prefix }}-sleep-error" data-schedule-error="off" hidden></span>
        </label>
    </div>
    <p class="power-schedule__summary" id="{{ $prefix }}-schedule-summary" data-schedule-summary aria-live="polite"></p>
    <p class="power-schedule__warning" data-schedule-manual-warning hidden>The display is manually in standby. Use Turn ON above to allow scheduled playback.</p>
    <div class="power-schedule__actions">
        <button type="button" data-schedule-save disabled>Save schedule</button>
        <button type="button" data-schedule-reset disabled>Discard changes</button>
    </div>
    <p class="power-schedule__status" data-schedule-status role="status" aria-live="polite"></p>
    <p class="power-schedule__hint">Times repeat daily in the timezone above. Online displays apply changes on their next sync (about {{ config('signage.poll_interval_seconds', 20) }} seconds). Sleep pauses playback; physical TV power depends on the device.</p>
    @unless (auth()->user()->hasPermission('screens.manage'))
        <p class="power-schedule__hint">You can view this schedule. A display manager can change it.</p>
    @endunless
</div>
