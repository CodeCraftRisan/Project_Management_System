<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Explore Meridian ERP</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f1f5f8;color:#12283f;font:16px/1.55 system-ui,sans-serif}
main{margin:7vh auto;padding:24px;max-width:670px}
strong{color:#08766c;letter-spacing:2px;font-size:13px}h1{font-size:clamp(28px,6vw,42px);line-height:1.12;letter-spacing:-1.6px;margin:20px 0}
p,small,span{color:#506479}form{display:grid;gap:12px;margin:28px 0}
button{display:grid;grid-template-columns:1fr auto;gap:4px;text-align:left;align-items:center;cursor:pointer;background:white;padding:20px;border:1px solid #d3dfe8;border-radius:14px;font:inherit;color:inherit}
button:hover,button:focus-visible{border-color:#078377;box-shadow:0 6px 18px #14395112}
button:first-of-type{background:#102e46;color:white}button:first-of-type span{color:#c4dce7}
b{font-size:20px}span{grid-column:1;font-size:15px}i{grid-column:2;grid-row:1/3;font:24px system-ui}
</style>
<main>
<strong>MERIDIAN ERP &nbsp; / &nbsp; LIVE DEMO</strong>
<h1>Explore the Dhaka office rollout</h1>
<p>Start as Admin to try every module. Issue a webcam to a technician, then check the stock ledger in Reports.</p>
<form action="/demo" method="post">
@csrf
@foreach(['admin'=>'All modules, including accounts and role assignment.', 'manager'=>'Projects, team tasks, people, inventory and reports.', 'employee'=>'Personal dashboard, assignments and status updates.'] as $role => $description)
<button name="role" value="{{ $role }}"><b>{{ ucfirst($role) }}</b><span>{{ $description }}</span><i aria-hidden="true">→</i></button>
@endforeach
</form>
<small>Each browser starts with its own sample data. Switch roles to keep your changes or sign out to start over. Sessions expire after an hour of inactivity or a server restart. Use fictional details only. Uploads and changes to the three demo identities are disabled.</small>
</main>
</html>
