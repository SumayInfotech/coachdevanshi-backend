@php
    $sendMode = old('send_mode', $broadcast->exists ? 'schedule' : 'now');
    $oldPathways = old('pathway_uuids', $broadcast->pathway_uuids ?? []);
    $oldClients = old('user_uuids', $broadcast->user_uuids ?? []);
@endphp

<div class="row">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Message</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="form-label">Type <span class="text-danger">*</span></label>
                            <select name="type" id="bn-type" class="form-control select2" required>
                                @foreach($types as $key => $label)
                                    <option value="{{ $key }}" {{ old('type', $broadcast->type) == $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted" id="bn-type-help">Marketing notifications only reach clients who accepted the marketing consent.</small>
                            @error('type') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="form-label">Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*" id="bn-image-input">
                            @if($broadcast->image)
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <img src="{{ getFileUrl($broadcast->image) }}" alt="Notification image" class="rounded border" width="60" height="60" style="object-fit:cover;">
                                    <label class="custom-control custom-checkbox mb-0">
                                        <input type="checkbox" class="custom-control-input" name="remove_image" value="1">
                                        <span class="custom-control-label">Remove image</span>
                                    </label>
                                </div>
                            @endif
                            <small class="text-muted">Optional. Shown as a large picture in the push notification.</small>
                            @error('image') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="bn-title" class="form-control" maxlength="100" value="{{ old('title', $broadcast->title) }}" placeholder="e.g. 20% off your next 3-month plan" required>
                            @error('title') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea name="body" id="bn-body" rows="4" class="form-control" maxlength="1000" placeholder="What should clients read?" required>{{ old('body', $broadcast->body) }}</textarea>
                            <small class="text-muted"><span id="bn-body-count">0</span>/1000 &middot; Push notifications show roughly the first 150 characters.</small>
                            @error('body') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="form-label">On tap, open</label>
                            <select name="action" id="bn-action" class="form-control select2">
                                <option value="">Notifications list (default)</option>
                                @foreach($actions as $key => $label)
                                    <option value="{{ $key }}" {{ old('action', $broadcast->action) == $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('action') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-6" id="bn-url-wrap">
                        <div class="form-group">
                            <label class="form-label">Link <span class="text-danger">*</span></label>
                            <input type="url" name="url" class="form-control" maxlength="500" value="{{ old('url', $broadcast->url) }}" placeholder="https://...">
                            @error('url') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Audience</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="form-label">Send to <span class="text-danger">*</span></label>
                            <select name="audience" id="bn-audience" class="form-control select2" required>
                                @foreach($audiences as $key => $label)
                                    <option value="{{ $key }}" {{ old('audience', $broadcast->audience) == $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('audience') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-6 bn-audience-field" data-audience="pathway">
                        <div class="form-group">
                            <label class="form-label">Pathways <span class="text-danger">*</span></label>
                            <select name="pathway_uuids[]" id="bn-pathways" class="form-control select2" multiple data-placeholder="Select pathways">
                                @foreach($pathways as $uuid => $title)
                                    <option value="{{ $uuid }}" {{ in_array($uuid, (array) $oldPathways) ? 'selected' : '' }}>{{ $title }}</option>
                                @endforeach
                            </select>
                            @error('pathway_uuids') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-12 bn-audience-field" data-audience="selected">
                        <div class="form-group">
                            <label class="form-label">Clients <span class="text-danger">*</span></label>
                            <select name="user_uuids[]" id="bn-clients" class="form-control" multiple>
                                @foreach((array) $oldClients as $uuid)
                                    <option value="{{ $uuid }}" selected>{{ $selectedClients[$uuid] ?? $uuid }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Search by name, email or mobile.</small>
                            @error('user_uuids') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="alert alert-info mb-0 d-flex align-items-center gap-2" id="bn-recipients">
                            <i class="fe fe-users"></i>
                            <span id="bn-recipients-text">Counting recipients...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Preview</h5></div>
            <div class="card-body">
                <div class="border rounded p-3 bg-light">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="fe fe-bell text-primary"></i>
                        <small class="text-muted">Coach Devanshi &middot; now</small>
                    </div>
                    <div class="fw-semibold" id="bn-preview-title">Notification title</div>
                    <div class="text-muted" id="bn-preview-body" style="white-space: pre-line;">Your message will appear here.</div>
                    <img id="bn-preview-image" src="{{ $broadcast->image ? getFileUrl($broadcast->image) : '' }}" alt="" class="rounded mt-2 w-100" style="{{ $broadcast->image ? '' : 'display:none;' }} max-height:160px; object-fit:cover;">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Delivery</h5></div>
            <div class="card-body">
                <div class="form-group">
                    <label class="custom-control custom-radio">
                        <input type="radio" class="custom-control-input" name="send_mode" value="now" {{ $sendMode === 'now' ? 'checked' : '' }}>
                        <span class="custom-control-label">Send now</span>
                    </label>
                    <label class="custom-control custom-radio">
                        <input type="radio" class="custom-control-input" name="send_mode" value="schedule" {{ $sendMode === 'schedule' ? 'checked' : '' }}>
                        <span class="custom-control-label">Schedule for later</span>
                    </label>
                    @error('send_mode') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="form-group" id="bn-schedule-wrap">
                    <label class="form-label">Send at <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="scheduled_at" class="form-control"
                           value="{{ old('scheduled_at', $broadcast->scheduled_at?->format('Y-m-d\TH:i')) }}"
                           min="{{ now()->format('Y-m-d\TH:i') }}">
                    <small class="text-muted">Server time ({{ config('app.timezone') }}).</small>
                    @error('scheduled_at') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="card-footer text-end">
                <button type="submit" class="btn btn-success me-2" id="bn-submit"><i class="fa fa-paper-plane me-1"></i> <span>Send Now</span></button>
                <a href="{{ route($routePrefix . '.index') }}" class="btn btn-danger"><i class="fa fa-times me-1"></i> Cancel</a>
            </div>
        </div>
    </div>
</div>
