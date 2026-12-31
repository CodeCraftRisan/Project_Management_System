<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Explore Meridian ERP</title>
<link rel="stylesheet" href="/studio.css">
<script src="/motion.js" defer></script>
<body class="launch">
<main>
<section class="district">
<div class="wordmark"><svg viewBox="0 0 40 40" width="35" aria-hidden="true"><path d="M2 34V16L12 6v28zm13 0V16L25 6v28zm13 0V16L38 6v28z" fill="#ffb563"/></svg>Meridian <span>ERP</span></div>
<figure class="art"><img src="/scene.webp" alt="Office campus and logistics depot at dusk"></figure>
<div class="caption">Dhaka office rollout <span>23.81° N &nbsp; 90.41° E</span></div>
</section>
<section class="desk"><div>
<strong>Operations workspace</strong>
<h1>Select your role</h1>
<p>Explore the Dhaka rollout. Start as Admin to issue equipment and trace it in the stock ledger.</p>
<form action="/demo" method="post">
@csrf
@foreach(['admin'=>'All modules, including accounts and role assignment.', 'manager'=>'Projects, team tasks, people, inventory and reports.', 'employee'=>'Personal dashboard, assignments and status updates.'] as $role => $description)
<button name="role" value="{{ $role }}"><em aria-hidden="true">0{{ $loop->iteration }}</em><b>{{ ucfirst($role) }}</b><span>{{ $description }}</span><i aria-hidden="true">→</i></button>
@endforeach
</form>
<small>Your private demo resets on sign-out, server restart or one hour of inactivity. Switch roles to keep your changes. Use fictional data only. Uploads and demo account edits are disabled.</small>
</div></section></main></body></html>