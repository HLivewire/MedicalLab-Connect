<div class="clc-drawer-lw-wrap"
     x-data="{
         localStep: @entangle('step'),
         switchStep(next) {
             this.localStep = next;
             $wire.set('step', next, false);
             window.dispatchEvent(new CustomEvent('drawer-step-changed', { detail: { step: next } }));
         }
     }">
    @if($step === 'login' || $step === 'forgot_email')
        <div x-show="localStep === 'login'" wire:key="drawer-step-login" class="clc-drawer-stage">
            <div class="clc-drawer-header">
                <div>
                    <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" style="height:42px;width:auto;display:block;margin-bottom:14px;">
                    <h4 id="signinDrawerTitle" class="mb-1" style="font-size:24px;color:#0C1F42;">Welcome Back</h4>
                    <p class="mb-0 small text-muted">Sign in to continue to your account</p>
                </div>
                <button type="button" class="clc-drawer-close js-close-signin" aria-label="Close sign in drawer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="clc-drawer-body">
                @if($loginSuccess)
                    <div class="clc-otp-notice mb-3">
                        <i class="fas fa-check-circle me-1"></i> {{ $loginSuccess }}
                    </div>
                @endif

                @if($loginError)
                    <div class="alert alert-danger small rounded-3 py-2 px-3 mb-3">{{ $loginError }}</div>
                @elseif(session('open_signin_drawer') && $errors->any())
                    <div class="alert alert-danger small rounded-3 py-2 px-3 mb-3">{{ $errors->first() }}</div>
                @endif

                <form wire:submit="signIn">
                    <div class="mb-3 clc-drawer-item">
                        <label class="form-label fw-semibold small" style="color:#0C1F42;">Email Address</label>
                        <input type="email" wire:model="email" id="drawerLoginEmail" class="clc-premium-input" required autocomplete="email" placeholder="you@clinicallab.co.tz">
                        @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3 clc-drawer-item">
                        <label class="form-label fw-semibold small" style="color:#0C1F42;">Password</label>
                        <div class="clc-pw-wrap">
                            <input type="password" wire:model="password" id="drawerLoginPassword" class="clc-premium-input" required autocomplete="current-password" placeholder="Enter your password">
                            <button type="button" class="clc-pw-eye js-toggle-pw" data-target="drawerLoginPassword" aria-label="Toggle password visibility">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                        @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4 clc-drawer-item">
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" wire:model="remember" id="drawerRemember">
                            <label class="form-check-label small text-secondary" for="drawerRemember">Remember me</label>
                        </div>
                        <a href="javascript:void(0);" @click.prevent="switchStep('forgot_email')" class="clc-text-link">Forgot password?</a>
                    </div>

                    <div class="clc-drawer-item">
                        <x-button type="submit" target="signIn" variant="pill" class="w-100" style="height:50px;">Sign In</x-button>
                    </div>
                </form>

                <div class="mt-4 pt-3 border-top text-end small clc-drawer-item" style="color:#5B677D;">
                    I don't have an account?
                    <a href="{{ route('register') }}" class="clc-text-link ms-1 js-signup-link">Sign Up</a>
                </div>
            </div>
        </div>

        <div x-show="localStep === 'forgot_email'" x-cloak wire:key="drawer-step-forgot-email" class="clc-drawer-stage">
            <div class="clc-drawer-header">
                <div>
                    <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" style="height:42px;width:auto;display:block;margin-bottom:14px;">
                    <h4 class="mb-1" style="font-size:24px;color:#0C1F42;">Forgot password</h4>
                    <p class="mb-0 small text-muted">Enter your email to receive a 6-digit verification code</p>
                </div>
                <button type="button" class="clc-drawer-close js-close-signin" aria-label="Close sign in drawer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="clc-drawer-body">
                @if($resetError)
                    <div class="alert alert-danger small rounded-3 py-2 px-3 mb-3">{{ $resetError }}</div>
                @endif

                <form wire:submit="sendResetCode">
                    <div class="mb-4">
                        <label class="form-label fw-semibold small" style="color:#0C1F42;">Registered Email Address</label>
                        <input type="email" wire:model="resetEmail" id="drawerResetEmail" class="clc-premium-input" required autocomplete="email" placeholder="you@gmail.com">
                        @error('resetEmail') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <x-button type="submit" target="sendResetCode" variant="pill" class="w-100" style="height:48px;border-radius:10px;">Send Verification Code</x-button>
                </form>

                <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center small">
                    <a href="javascript:void(0);" @click.prevent="switchStep('login')" class="clc-text-link">
                        <i class="fas fa-arrow-left me-1"></i> Back to Sign In
                    </a>
                </div>
            </div>
        </div>
    @elseif($step === 'forgot_otp')
        <div wire:key="drawer-step-forgot-otp" class="clc-drawer-stage">
            <div class="clc-drawer-header" style="border-bottom:0;padding-bottom:8px;">
                <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" style="height:42px;width:auto;display:block;">
                <button type="button" class="clc-drawer-close js-close-signin" aria-label="Close sign in drawer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="clc-drawer-body" style="padding-top:16px;justify-content:flex-start;">
                <div class="clc-otp-badge">
                    <i class="far fa-envelope"></i>
                </div>

                <h4 class="fw-bold mb-1" style="font-size:26px;color:#0C1F42;">Verify your email</h4>
                <p class="mb-3" style="font-size:14.5px;color:#5B677D;">
                    Enter the 6-digit verification code sent to <strong style="color:#0C1F42;">{{ $resetEmail }}</strong>
                </p>

                @if($resetInfo)
                    <div class="clc-otp-notice">{{ $resetInfo }}</div>
                @endif
                @if($resetError)
                    <div class="alert alert-danger small rounded-3 py-2 px-3 mb-3">{{ $resetError }}</div>
                @endif

                <form wire:submit="verifyResetCode"
                      x-data="{
                          digits: ['', '', '', '', '', ''],
                          sync() { $wire.set('resetOtpCode', this.digits.join(''), false); },
                          clearAll() {
                              this.digits = ['', '', '', '', '', ''];
                              for (let k = 0; k < 6; k++) { if (this.$refs['d' + k]) this.$refs['d' + k].value = ''; }
                              this.sync();
                              this.$refs.d0?.focus();
                          },
                          onInput(i, e) {
                              let raw = (e.target.value || '').replace(/\D/g, '');
                              if (raw.length > 1) {
                                  for (let k = 0; k < 6 && k < raw.length; k++) {
                                      this.digits[k] = raw[k];
                                      if (this.$refs['d' + k]) this.$refs['d' + k].value = raw[k];
                                  }
                                  this.$refs['d' + Math.min(raw.length, 5)]?.focus();
                              } else {
                                  this.digits[i] = raw;
                                  e.target.value = raw;
                                  if (raw && i < 5) this.$refs['d' + (i + 1)]?.focus();
                              }
                              this.sync();
                          },
                          onKeydown(i, e) {
                              if (e.key === 'Backspace' && !this.digits[i] && i > 0) {
                                  this.digits[i - 1] = '';
                                  if (this.$refs['d' + (i - 1)]) {
                                      this.$refs['d' + (i - 1)].value = '';
                                      this.$refs['d' + (i - 1)].focus();
                                  }
                                  this.sync();
                              } else if (e.key === 'ArrowLeft' && i > 0) {
                                  this.$refs['d' + (i - 1)]?.focus();
                              } else if (e.key === 'ArrowRight' && i < 5) {
                                  this.$refs['d' + (i + 1)]?.focus();
                              }
                          },
                          onPaste(e) {
                              let text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                              if (!text) return;
                              e.preventDefault();
                              for (let k = 0; k < 6; k++) {
                                  this.digits[k] = text[k] || '';
                                  if (this.$refs['d' + k]) this.$refs['d' + k].value = this.digits[k];
                              }
                              this.$refs['d' + Math.min(text.length, 5)]?.focus();
                              this.sync();
                          }
                      }"
                      @drawer-otp-cleared.window="clearAll()">

                    <label class="form-label fw-bold small mb-2 d-block" style="color:#0C1F42;">Verification Code</label>

                    <div class="clc-otp-grid">
                        @for($i = 0; $i < 6; $i++)
                            <input type="text"
                                   id="drawerOtp{{ $i }}"
                                   x-ref="d{{ $i }}"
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

                    <x-button type="submit" target="verifyResetCode" variant="pill" class="w-100" style="height:48px;border-radius:10px;">Verify</x-button>
                </form>

                <div class="mt-4 d-flex justify-content-between align-items-center small">
                    <div id="drawerResendWrap" data-until="{{ $resendAvailableAt }}">
                        <span id="drawerResendCountdown" style="color:#8A94A6;font-weight:600;"></span>
                        <a href="javascript:void(0);"
                           id="drawerResendLink"
                           wire:click.prevent="resendResetCode"
                           class="clc-text-link"
                           style="display:none;">
                            <span wire:loading.remove wire:target="resendResetCode">Resend code</span>
                            <span wire:loading wire:target="resendResetCode">Sending...</span>
                        </a>
                    </div>
                    <a href="javascript:void(0);" wire:click.prevent="goToForgot" class="clc-text-link clc-text-link--dark">Change email</a>
                </div>
            </div>
        </div>
    @else
        <div wire:key="drawer-step-forgot-reset" class="clc-drawer-stage">
            <div class="clc-drawer-header">
                <div>
                    <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" style="height:42px;width:auto;display:block;margin-bottom:14px;">
                    <h4 class="mb-1" style="font-size:24px;color:#0C1F42;">Create New Password</h4>
                    <p class="mb-0 small text-muted">Enter and confirm your new password for <strong style="color:#0C1F42;">{{ $resetEmail }}</strong></p>
                </div>
                <button type="button" class="clc-drawer-close js-close-signin" aria-label="Close sign in drawer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="clc-drawer-body">
                <div class="clc-otp-notice mb-3">
                    <i class="fas fa-shield-alt me-1"></i> Code verified! Choose a strong new password.
                </div>

                @if($resetError)
                    <div class="alert alert-danger small rounded-3 py-2 px-3 mb-3">{{ $resetError }}</div>
                @endif

                <form wire:submit="resetPassword">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" style="color:#0C1F42;">New Password</label>
                        <div class="clc-pw-wrap">
                            <input type="password" wire:model="newPassword" id="drawerNewPassword" class="clc-premium-input" required autocomplete="new-password" placeholder="Minimum 8 characters">
                            <button type="button" class="clc-pw-eye js-toggle-pw" data-target="drawerNewPassword" aria-label="Toggle password visibility">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                        @error('newPassword') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small" style="color:#0C1F42;">Retype New Password</label>
                        <div class="clc-pw-wrap">
                            <input type="password" wire:model="newPasswordConfirmation" id="drawerConfirmPassword" class="clc-premium-input" required autocomplete="new-password" placeholder="Re-enter your new password">
                            <button type="button" class="clc-pw-eye js-toggle-pw" data-target="drawerConfirmPassword" aria-label="Toggle confirm password visibility">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                        @error('newPasswordConfirmation') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <x-button type="submit" target="resetPassword" variant="pill" class="w-100" style="height:48px;border-radius:10px;">Reset Password</x-button>
                </form>

                <div class="mt-4 pt-3 border-top text-end small">
                    <a href="javascript:void(0);" wire:click.prevent="backToLogin" class="clc-text-link">Cancel &amp; Back to Sign In</a>
                </div>
            </div>
        </div>
    @endif
</div>
