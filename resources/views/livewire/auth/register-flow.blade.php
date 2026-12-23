<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('home') }}" class="back-home-link">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
    </div>

    @if($step === 'register')
        <div class="step-animate" wire:key="step-register"
             x-data="{
                 activeRole: @js($role),
                 setRole(r) {
                     this.activeRole = r;
                     $wire.set('role', r, false);
                 }
             }">
            <h2 class="fw-bold mb-1" style="color:#0C1F42;font-size:26px;">Create Your Account</h2>
            <p class="text-muted small mb-3">Register with your official credentials to join Tanzania's medical laboratory network.</p>

            <!-- Instant Client-Side Material Line Tabs (Text-Only, Single Active Indicator) -->
            <div class="line-tabs" role="tablist">
                <button type="button"
                        @click="setRole('professional')"
                        :class="{ 'is-active': activeRole === 'professional' }"
                        class="line-tab-btn"
                        role="tab"
                        :aria-selected="activeRole === 'professional' ? 'true' : 'false'">
                    Lab Specialist
                </button>
                <button type="button"
                        @click="setRole('employer')"
                        :class="{ 'is-active': activeRole === 'employer' }"
                        class="line-tab-btn"
                        role="tab"
                        :aria-selected="activeRole === 'employer' ? 'true' : 'false'">
                    Hospital / Private Lab
                </button>
            </div>

            <form wire:submit="register">
                <div class="row g-3">
                    <!-- Professional Name Fields -->
                    <div class="col-md-6" x-show="activeRole === 'professional'">
                        <label class="clc-field-label">First Name</label>
                        <input type="text" wire:model="first_name" class="clc-premium-input" :required="activeRole === 'professional'" :disabled="activeRole !== 'professional'" placeholder="e.g. Amina">
                        @error('first_name')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6" x-show="activeRole === 'professional'">
                        <label class="clc-field-label">Last Name</label>
                        <input type="text" wire:model="last_name" class="clc-premium-input" :required="activeRole === 'professional'" :disabled="activeRole !== 'professional'" placeholder="e.g. Hassan">
                        @error('last_name')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <!-- Employer Name Field -->
                    <div class="col-12" x-show="activeRole === 'employer'" x-cloak>
                        <label class="clc-field-label">Hospital or Laboratory Name</label>
                        <input type="text" wire:model="institution_name" class="clc-premium-input" :required="activeRole === 'employer'" :disabled="activeRole !== 'employer'" placeholder="e.g. Kilimanjaro Clinical Reference Lab">
                        @error('institution_name')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="clc-field-label">Email Address</label>
                        <input type="email" wire:model="email" class="clc-premium-input" required placeholder="you@example.co.tz">
                        @error('email')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="clc-field-label">Phone Number</label>
                        <input type="text" wire:model="phone" inputmode="numeric" maxlength="10" class="clc-premium-input" required placeholder="0712345678">
                        @error('phone')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <!-- Employer-Specific Fields -->
                    <div class="col-md-6" x-show="activeRole === 'employer'" x-cloak>
                        <label class="clc-field-label">Region</label>
                        <select wire:model="region_id" class="clc-premium-input" :required="activeRole === 'employer'" :disabled="activeRole !== 'employer'">
                            <option value="">Select region...</option>
                            @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                        </select>
                        @error('region_id')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6" x-show="activeRole === 'employer'" x-cloak>
                        <label class="clc-field-label">Institution Type</label>
                        <select wire:model="institution_type" class="clc-premium-input" :required="activeRole === 'employer'" :disabled="activeRole !== 'employer'">
                            @foreach(\App\Enums\InstitutionType::cases() as $t)
                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                            @endforeach
                        </select>
                        @error('institution_type')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-12" x-show="activeRole === 'employer'" x-cloak>
                        <label class="clc-field-label">TIN Number</label>
                        <input type="text" wire:model="tin_number" class="clc-premium-input" :required="activeRole === 'employer'" :disabled="activeRole !== 'employer'" placeholder="e.g. 123-456-789">
                        @error('tin_number')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <!-- Premium Licence Upload with Percentage Progress Bar -->
                    <div class="col-12"
                         x-data="{ uploading: false, progress: 0 }"
                         x-on:livewire-upload-start="uploading = true; progress = 8"
                         x-on:livewire-upload-progress="progress = $event.detail.progress"
                         x-on:livewire-upload-finish="progress = 100; setTimeout(() => { uploading = false; }, 350)"
                         x-on:livewire-upload-error="uploading = false; progress = 0"
                         x-on:livewire-upload-cancel="uploading = false; progress = 0">
                        <label class="clc-field-label" x-text="activeRole === 'professional' ? 'Upload Professional Licence (PDF, JPG, PNG)' : 'Upload Operating Licence (PDF, JPG, PNG)'">Upload Professional Licence (PDF, JPG, PNG)</label>
                        <label class="clc-upload-box {{ $license_file ? 'has-file' : '' }}">
                            <input type="file" wire:model="license_file" accept=".pdf,.jpg,.jpeg,.png">
                            <span class="d-flex align-items-center gap-3 min-w-0">
                                <span class="clc-upload-icon">
                                    <i class="fas {{ $license_file ? 'fa-check' : 'fa-cloud-upload-alt' }}"></i>
                                </span>
                                <span class="min-w-0">
                                    <strong class="d-block small text-truncate" style="color:#0C1F42;max-width:290px;">
                                        {{ $license_file ? $license_file->getClientOriginalName() : 'Click to upload licence document' }}
                                    </strong>
                                    <small class="text-muted" x-show="!uploading">Private encrypted storage · Max 5MB</small>
                                    <small style="color:#286DC8;font-weight:600;" x-show="uploading" x-cloak>Uploading document…</small>
                                </span>
                            </span>
                            <span class="clc-upload-action" x-show="!uploading">{{ $license_file ? 'Change' : 'Browse' }}</span>
                            <span class="clc-upload-pct" x-show="uploading" x-cloak x-text="progress + '%'">0%</span>
                            <span class="clc-upload-track" x-show="uploading" x-cloak>
                                <span class="clc-upload-bar d-block" :style="'width:' + progress + '%'"></span>
                            </span>
                        </label>
                        @error('license_file')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <!-- Segmented Date Inputs: Start Date & Expiry Date -->
                    <div class="col-md-6">
                        <label class="clc-field-label">Licence Start Date</label>
                        <div class="seg-date-group">
                            <input type="text" id="start_dd" wire:model="start_dd" inputmode="numeric" maxlength="2" placeholder="DD" class="seg-dd js-seg-num" data-next="start_mm" aria-label="Start day">
                            <span class="seg-sep">/</span>
                            <input type="text" id="start_mm" wire:model="start_mm" inputmode="numeric" maxlength="2" placeholder="MM" class="seg-mm js-seg-num" data-prev="start_dd" data-next="start_yyyy" aria-label="Start month">
                            <span class="seg-sep">/</span>
                            <input type="text" id="start_yyyy" wire:model="start_yyyy" inputmode="numeric" maxlength="4" placeholder="YYYY" class="seg-yyyy js-seg-num" data-prev="start_mm" data-next="exp_dd" aria-label="Start year">
                        </div>
                        @error('license_start')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="clc-field-label">Licence Expiry Date</label>
                        <div class="seg-date-group">
                            <input type="text" id="exp_dd" wire:model="exp_dd" inputmode="numeric" maxlength="2" placeholder="DD" class="seg-dd js-seg-num" data-prev="start_yyyy" data-next="exp_mm" aria-label="Expiry day">
                            <span class="seg-sep">/</span>
                            <input type="text" id="exp_mm" wire:model="exp_mm" inputmode="numeric" maxlength="2" placeholder="MM" class="seg-mm js-seg-num" data-prev="exp_dd" data-next="exp_yyyy" aria-label="Expiry month">
                            <span class="seg-sep">/</span>
                            <input type="text" id="exp_yyyy" wire:model="exp_yyyy" inputmode="numeric" maxlength="4" placeholder="YYYY" class="seg-yyyy js-seg-num" data-prev="exp_mm" aria-label="Expiry year">
                        </div>
                        @error('license_expiry')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <!-- Professional-Specific Fields (Instant Client Toggle) -->
                    <div class="col-md-5" x-show="activeRole === 'professional'">
                        <label class="clc-field-label">Education Level</label>
                        <select wire:model="education_level" class="clc-premium-input" :required="activeRole === 'professional'" :disabled="activeRole !== 'professional'">
                            <option value="Diploma">Diploma</option>
                            <option value="Degree">Degree</option>
                        </select>
                        @error('education_level')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-7" x-show="activeRole === 'professional'"
                         x-data="{ uploading: false, progress: 0 }"
                         x-on:livewire-upload-start="uploading = true; progress = 8"
                         x-on:livewire-upload-progress="progress = $event.detail.progress"
                         x-on:livewire-upload-finish="progress = 100; setTimeout(() => { uploading = false; }, 350)"
                         x-on:livewire-upload-error="uploading = false; progress = 0"
                         x-on:livewire-upload-cancel="uploading = false; progress = 0">
                        <label class="clc-field-label">Education Certificate</label>
                        <label class="clc-upload-box {{ $education_certificate ? 'has-file' : '' }}" style="padding:7px 14px;height:46px;">
                            <input type="file" wire:model="education_certificate" accept=".pdf,.jpg,.jpeg,.png" :disabled="activeRole !== 'professional'">
                            <span class="small fw-semibold text-truncate" style="color:#0C1F42;max-width:190px;">
                                <i class="fas {{ $education_certificate ? 'fa-check text-success' : 'fa-file-upload text-primary' }} me-1"></i>
                                {{ $education_certificate ? $education_certificate->getClientOriginalName() : 'Upload certificate...' }}
                            </span>
                            <span class="clc-upload-action" x-show="!uploading">{{ $education_certificate ? 'Change' : 'Browse' }}</span>
                            <span class="clc-upload-pct" x-show="uploading" x-cloak x-text="progress + '%'">0%</span>
                            <span class="clc-upload-track" x-show="uploading" x-cloak>
                                <span class="clc-upload-bar d-block" :style="'width:' + progress + '%'"></span>
                            </span>
                        </label>
                        @error('education_certificate')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-6" x-show="activeRole === 'professional'">
                        <label class="clc-field-label">Region</label>
                        <select wire:model="region_id" class="clc-premium-input" :required="activeRole === 'professional'" :disabled="activeRole !== 'professional'">
                            <option value="">Select region...</option>
                            @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                        </select>
                        @error('region_id')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6" x-show="activeRole === 'professional'">
                        <label class="clc-field-label">Gender</label>
                        <div class="gender-row">
                            <label class="gender-radio">
                                <input type="radio" wire:model="gender" value="male" :disabled="activeRole !== 'professional'"> Male
                            </label>
                            <label class="gender-radio">
                                <input type="radio" wire:model="gender" value="female" :disabled="activeRole !== 'professional'"> Female
                            </label>
                        </div>
                        @error('gender')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>

                    <!-- Password & Confirm Password with Visibility Eyes -->
                    <div class="col-md-6">
                        <label class="clc-field-label">Password</label>
                        <div class="clc-pw-wrap">
                            <input type="password" id="regPassword" wire:model="password" class="clc-premium-input" required minlength="8" placeholder="Min 8 characters">
                            <button type="button" class="clc-pw-eye js-toggle-pw" data-target="regPassword" aria-label="Toggle password">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                        @error('password')<span class="clc-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="clc-field-label">Confirm Password</label>
                        <div class="clc-pw-wrap">
                            <input type="password" id="regPasswordConfirm" wire:model="password_confirmation" class="clc-premium-input" required placeholder="Repeat password">
                            <button type="button" class="clc-pw-eye js-toggle-pw" data-target="regPasswordConfirm" aria-label="Toggle confirm password">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <x-button type="submit" target="register" variant="pill" class="w-100">Register</x-button>
                </div>
            </form>
        </div>

    @elseif($step === 'verify')
        <!-- Step 2: 6-Digit Email OTP Verification on the Same Page -->
        <div class="step-animate py-3" wire:key="step-verify"
             x-data="{
                 until: @js($resendAvailableAt),
                 left: 0,
                 digits: ['', '', '', '', '', ''],
                 tick() { this.left = Math.max(0, this.until - Math.floor(Date.now() / 1000)); },
                 sync() { $wire.set('otpCode', this.digits.join(''), false); },
                 clearAll(newUntil) {
                     if (newUntil) this.until = newUntil;
                     this.tick();
                     this.digits = ['', '', '', '', '', ''];
                     for (let k = 0; k < 6; k++) { if (this.$refs['r' + k]) this.$refs['r' + k].value = ''; }
                     this.sync();
                     this.$nextTick(() => this.$refs.r0?.focus());
                 },
                 onInput(i, e) {
                     let raw = (e.target.value || '').replace(/\D/g, '');
                     if (raw.length > 1) {
                         for (let k = 0; k < 6 && k < raw.length; k++) {
                             this.digits[k] = raw[k];
                             if (this.$refs['r' + k]) this.$refs['r' + k].value = raw[k];
                         }
                         this.$refs['r' + Math.min(raw.length, 5)]?.focus();
                     } else {
                         this.digits[i] = raw;
                         e.target.value = raw;
                         if (raw && i < 5) this.$refs['r' + (i + 1)]?.focus();
                     }
                     this.sync();
                 },
                 onKeydown(i, e) {
                     if (e.key === 'Backspace' && !this.digits[i] && i > 0) {
                         this.digits[i - 1] = '';
                         if (this.$refs['r' + (i - 1)]) {
                             this.$refs['r' + (i - 1)].value = '';
                             this.$refs['r' + (i - 1)].focus();
                         }
                         this.sync();
                     } else if (e.key === 'ArrowLeft' && i > 0) {
                         this.$refs['r' + (i - 1)]?.focus();
                     } else if (e.key === 'ArrowRight' && i < 5) {
                         this.$refs['r' + (i + 1)]?.focus();
                     }
                 },
                 onPaste(e) {
                     let text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                     if (!text) return;
                     e.preventDefault();
                     for (let k = 0; k < 6; k++) {
                         this.digits[k] = text[k] || '';
                         if (this.$refs['r' + k]) this.$refs['r' + k].value = this.digits[k];
                     }
                     this.$refs['r' + Math.min(text.length, 5)]?.focus();
                     this.sync();
                 },
                 init() {
                     this.tick();
                     setInterval(() => this.tick(), 1000);
                     this.$nextTick(() => this.$refs.r0?.focus());
                 }
             }"
             @register-otp-cleared.window="clearAll($event.detail?.until)">

            <div class="clc-otp-badge">
                <i class="far fa-envelope"></i>
            </div>

            @if($editingEmail)
                <h3 class="fw-bold mb-1" style="font-size:26px;color:#0C1F42;">Change your email</h3>
                <p class="mb-4" style="font-size:14.5px;color:#5B677D;">
                    Enter the correct email address and we will send a fresh 6-digit verification code.
                </p>

                <form wire:submit="updatePendingEmail">
                    <div class="mb-4">
                        <label class="clc-field-label">Email Address</label>
                        <input type="email" wire:model="updatedEmail" class="clc-premium-input" required placeholder="you@gmail.com" autofocus>
                        @error('updatedEmail') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <x-button type="submit" target="updatePendingEmail" variant="pill" class="w-100" style="height:48px;border-radius:10px;">Send New Code</x-button>
                </form>

                <div class="mt-4 d-flex justify-content-end small">
                    <a href="javascript:void(0);" wire:click.prevent="cancelChangeEmail" class="clc-text-link clc-text-link--dark">Back to verification</a>
                </div>
            @else
                <h3 class="fw-bold mb-1" style="font-size:26px;color:#0C1F42;">Verify your email</h3>
                <p class="mb-3" style="font-size:14.5px;color:#5B677D;">
                    Enter the 6-digit verification code sent to <strong style="color:#0C1F42;">{{ $email }}</strong>
                </p>

                @if($otpInfo)
                    <div class="clc-otp-notice">{{ $otpInfo }}</div>
                @endif
                @if($otpError)
                    <div class="alert alert-danger small rounded-3 py-2 px-3 mb-3">{{ $otpError }}</div>
                @endif

                <form wire:submit="verifyOtp">
                    <label class="form-label fw-bold small mb-2 d-block" style="color:#0C1F42;">Verification Code</label>

                    <div class="clc-otp-grid">
                        @for($i = 0; $i < 6; $i++)
                            <input type="text"
                                   id="regOtp{{ $i }}"
                                   x-ref="r{{ $i }}"
                                   inputmode="numeric"
                                   pattern="[0-9]*"
                                   maxlength="{{ $i === 0 ? 6 : 1 }}"
                                   @if($i === 0) autocomplete="one-time-code" @endif
                                   aria-label="Digit {{ $i + 1 }}"
                                   class="clc-otp-digit"
                                   @input="onInput({{ $i }}, $event)"
                                   @keydown="onKeydown({{ $i }}, $event)"
                                   @paste="onPaste($event)">
                        @endfor
                    </div>

                    <p class="small mb-4" style="color:#6B7890;">Code expires in 10 minutes. Check your inbox or spam folder.</p>

                    <x-button type="submit" target="verifyOtp" variant="pill" class="w-100" style="height:48px;border-radius:10px;">Verify</x-button>
                </form>

                <div class="mt-4 d-flex justify-content-between align-items-center small">
                    <div>
                        <span x-show="left > 0" x-text="'Resend code in ' + left + 's'" style="color:#8A94A6;font-weight:600;"></span>
                        <a href="javascript:void(0);"
                           x-show="left === 0"
                           wire:click.prevent="resendCode"
                           class="clc-text-link">
                            <span wire:loading.remove wire:target="resendCode">Resend code</span>
                            <span wire:loading wire:target="resendCode">Sending...</span>
                        </a>
                    </div>
                    <a href="javascript:void(0);" wire:click.prevent="openChangeEmail" class="clc-text-link clc-text-link--dark">Change email</a>
                </div>
            @endif
        </div>

    @else
        <!-- Step 3: Smooth Delayed Transition to Inline Sign-In with Pre-filled Email -->
        <div class="step-animate py-4" wire:key="step-login">
            <div class="alert alert-success small rounded-3 mb-4 d-flex align-items-center gap-2">
                <i class="fas fa-check-circle"></i>
                <span>Email verified successfully! Enter your password below to sign in to your dashboard.</span>
            </div>

            <h3 class="fw-bold mb-1" style="color:#0C1F42;">Sign In</h3>
            <p class="text-muted small mb-4">Continue straight to your Medical Lab Connect dashboard.</p>

            @if($loginError)
                <div class="alert alert-danger small rounded-3">{{ $loginError }}</div>
            @endif

            <form wire:submit="signIn">
                <div class="mb-3">
                    <label class="clc-field-label">Email Address</label>
                    <input type="email" wire:model="loginEmail" class="clc-premium-input" required readonly style="background:#F1F5FB;">
                </div>
                <div class="mb-4">
                    <label class="clc-field-label">Password</label>
                    <div class="clc-pw-wrap">
                        <input type="password" id="inlineLoginPw" wire:model="loginPassword" class="clc-premium-input" required autofocus placeholder="Enter your password">
                        <button type="button" class="clc-pw-eye js-toggle-pw" data-target="inlineLoginPw" aria-label="Toggle password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                <x-button type="submit" target="signIn" variant="pill" class="w-100">Sign In</x-button>
            </form>
        </div>
    @endif
</div>
