@props([
    'accountType' => 'Account',
    'accountName' => '',
    'email' => '',
    'submittedAt' => null,
])

<div class="rise" style="max-width:680px;margin:36px auto 0;">
    <div class="card" style="padding:36px 32px;text-align:center;border:1px solid var(--bd);">
        <div style="width:68px;height:68px;border-radius:18px;background:var(--pri-soft);color:var(--pri);display:inline-flex;align-items:center;justify-content:center;margin-bottom:20px;">
            <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
            </svg>
        </div>

        <div style="margin-bottom:14px;">
            <span class="chip" style="background:var(--org-bg);color:var(--org);font-weight:700;padding:5px 14px;border-radius:999px;font-size:12px;">
                Pending Document Approval
            </span>
        </div>

        <h2 style="margin:0 0 10px;font-size:23px;font-weight:800;color:var(--tx);">
            Your Account is Currently Pending Approval
        </h2>

        <p style="margin:0 auto 22px;max-width:520px;font-size:14.5px;line-height:1.65;color:var(--mut);">
            Thank you for registering with <strong style="color:var(--tx);">Medical Lab Connect</strong>.
            Your uploaded documents have been received and are currently under review.
            Please wait for approval of your uploaded documents — all dashboard actions and workspace features will remain temporarily inactive and will unlock automatically once approval is complete.
        </p>

        <div style="background:var(--bg);border:1px solid var(--bd);border-radius:12px;padding:16px 20px;text-align:left;max-width:460px;margin:0 auto;">
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--bd);font-size:13px;">
                <span style="color:var(--mut);font-weight:600;">Account Type</span>
                <span style="color:var(--tx);font-weight:700;">{{ $accountType }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--bd);font-size:13px;">
                <span style="color:var(--mut);font-weight:600;">Name</span>
                <span style="color:var(--tx);font-weight:700;">{{ $accountName }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--bd);font-size:13px;">
                <span style="color:var(--mut);font-weight:600;">Registered Email</span>
                <span style="color:var(--tx);font-weight:700;">{{ $email }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;">
                <span style="color:var(--mut);font-weight:600;">Document Status</span>
                <span style="color:var(--org);font-weight:700;">Awaiting Approval</span>
            </div>
        </div>
    </div>
</div>
