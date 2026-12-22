<div class="row g-3">

    <div class="col-md-6">
        <label class="form-label">Provider Status</label>

        <select name="status" class="form-select" required>
            <option value="1" @selected((string) old('status', (int) $provider->status) === '1')>
                Enabled
            </option>
            <option value="0" @selected((string) old('status', (int) $provider->status) === '0')>
                Disabled
            </option>
        </select>

        <small class="text-muted">
            Enabling a provider does not automatically make an unregistered gateway usable.
        </small>
    </div>

    <div class="col-md-6">
        <label class="form-label">Sort Order</label>

        <input
            type="number"
            name="sort_order"
            class="form-control"
            min="0"
            value="{{ old('sort_order', $provider->sort_order) }}"
            required>
    </div>

    @if($provider->type === 'gateway')
    <div class="col-12">
        <label class="form-label">Gateway Environment</label>

        <select name="is_test_mode" class="form-select" required>
            <option value="1" @selected((string) old('is_test_mode', (int) $provider->is_test_mode) === '1')>
                Sandbox / Test Mode
            </option>
            <option value="0" @selected((string) old('is_test_mode', (int) $provider->is_test_mode) === '0')>
                Live / Production Mode
            </option>
        </select>

        <small class="text-warning">
            Live mode should only be selected after production credentials and merchant
            configuration have been verified.
        </small>
    </div>
    @else
    <input type="hidden" name="is_test_mode" value="0">
    @endif

    <div class="col-12">
        <hr>
        <h6 class="mb-1">API Credentials</h6>

        <p class="text-muted small">
            Enter credentials as a JSON object. Existing credentials are encrypted
            in the database and are never displayed here.
        </p>

        @if($hasCredentials)
        <div class="alert alert-success py-2">
            Credentials are already saved. Leave this field empty to preserve them.
        </div>
        @else
        <div class="alert alert-warning py-2">
            No credentials are currently saved.
        </div>
        @endif

        <textarea
            name="credentials_json"
            class="form-control font-monospace"
            rows="7"
            placeholder='{"store_id":"YOUR_STORE_ID","store_password":"YOUR_SECRET"}'>{{ old('credentials_json') }}</textarea>

        <small class="text-muted">
            Never paste real API secrets into screenshots or public messages.
        </small>
    </div>

    <div class="col-12">
        <hr>
        <h6 class="mb-1">Provider Settings</h6>

        <p class="text-muted small">
            Additional non-secret configuration in JSON format.
        </p>

        <textarea
            name="settings_json"
            class="form-control font-monospace"
            rows="7"
            placeholder='{"currency":"BDT"}'>{{ old('settings_json', $settingsJson) }}</textarea>
    </div>

</div>