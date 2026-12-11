<div class="grid gap-5 md:grid-cols-2">
<section class="panel"><h2 class="mb-4 text-lg font-semibold">Authenticator app</h2>
@if($key)
<p>Enter this setup key in your authenticator as a time-based account. Keep a secure backup. There is no self-service recovery yet.</p>
<code class="my-4 block break-all font-bold">{{ $key }}</code>
<form method="post" action="/security/enable" class="grid gap-3">@csrf
<label>Current password<input type="password" name="password" required autocomplete="current-password"></label>
<label>Six-digit code<input name="code" required inputmode="numeric" maxlength="6"></label><button class="action">Enable two-factor login</button></form>
@else Two-factor login is enabled. @endif
</section>
<form method="post" action="/security/password" class="panel grid gap-3">@csrf
<h2 class="text-lg font-semibold">Change password</h2>
<label>Current password<input name="current_password" type="password" autocomplete="current-password" required></label>
<label>New password<input name="password" type="password" autocomplete="new-password" minlength="12" required></label>
<label>Confirm password<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
<button class="action">Update password</button></form></div>
