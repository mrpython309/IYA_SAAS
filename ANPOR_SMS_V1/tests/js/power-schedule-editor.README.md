# Power schedule editor browser checks

Run from the application root:

```powershell
node tests/js/power-schedule-editor.browser.cjs
```

The runner requires an installed Chrome browser and uses its headless mode. Set `CHROME_PATH` if Chrome is elsewhere. It does not need npm dependencies or a running Laravel server.

The HTML fixture loads the real `public/js/power-schedule.js` component and its stylesheet, with markup matching the shared Blade partial. Server responses are mocked so no screen schedule is changed.

The 14 checks cover unsaved and focused input protection during polls, screen-specific drafts, pending-save isolation, equal/missing time validation, HTTP 422 and session errors, network retry, disable/re-enable time preservation, overnight AM/PM summaries, read-only users, stale polling responses, discard behavior, and a 360px inspector layout.

Results, rendered DOM, and a screenshot are saved in `storage/framework/testing/power-schedule-browser`. Set `POWER_SCHEDULE_ARTIFACT_DIR` to override that directory. A nonzero exit status indicates a failed check.
