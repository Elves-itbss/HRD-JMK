<x-layouts.app title="Verify login"><section class="panel mx-auto max-w-md">
<h1 class="text-xl font-semibold">Verify your login</h1>
<x-alert type="error" :message="$errors->first()"/>
<form class="mt-4 grid gap-4" method="post" action="/challenge">@csrf
<label>Authenticator code<input name="code" autocomplete="one-time-code" inputmode="numeric" required maxlength="6"></label>
<button class="action">Verify</button></form></section></x-layouts.app>
