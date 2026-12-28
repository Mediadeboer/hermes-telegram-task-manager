<?php
header("Content-Security-Policy: default-src 'none'; script-src 'self' https://telegram.org; style-src 'self' 'unsafe-inline'; connect-src 'self'; frame-ancestors https://web.telegram.org; base-uri 'none'; form-action 'none'");
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Hermes Tasks</title>
<script defer src="https://telegram.org/js/telegram-web-app.js"></script>
<script defer src="tasks.js"></script>
<style>
*{box-sizing:border-box}body{margin:0;background:var(--tg-theme-secondary-bg-color,#f0f3f6);color:var(--tg-theme-text-color,#182438);font:16px/1.5 system-ui,sans-serif}
main{max-width:640px;margin:auto;padding:calc(18px + env(safe-area-inset-top)) 18px calc(28px + env(safe-area-inset-bottom))}
header,nav{display:flex;align-items:center;justify-content:space-between;gap:12px}h1{font-size:36px;letter-spacing:-.04em;margin:28px 0 0}h2{font-size:21px}
button,select,input{font:inherit;background:var(--tg-theme-bg-color,white);color:inherit;border:1px solid #8394a7;border-radius:12px;min-height:46px;padding:10px 14px;max-width:100%}
button{cursor:pointer;font-weight:600}button:disabled{opacity:.55}:focus-visible{outline:3px solid #2886ef;outline-offset:2px}
nav button:first-child{background:#154f99;color:white;border:0;flex:1}label{display:block;margin:16px 0;font-weight:600}select,input:not([type=checkbox]){display:block;width:100%;margin-top:5px;font-weight:400}input[type=checkbox]{vertical-align:middle;width:22px;accent-color:#154f99}
#list button{display:block;width:100%;text-align:left;margin:10px 0;padding:16px;overflow-wrap:anywhere;border-color:transparent;box-shadow:0 2px 6px #0001}small{display:block;font-weight:400;margin-top:6px;font-size:14px}
</style></head>
<body><main>
<header><strong>Hermes / Tasks</strong><button id="close">Close</button></header>
<h1>My tasks</h1><p role="status" id="message">Open this app from your Telegram bot.</p>
<section hidden id="board"><nav><button id="add">+ New task</button><button id="refresh">Refresh</button></nav>
<label>Show<select id="filter"><option value="active">Open and waiting</option><option>open</option><option>waiting</option><option>done</option><option>archive</option></select></label>
<div id="list"></div></section>
<form id="editor" hidden><h2 id="heading">New task</h2>
<label>Task<input name="title" required maxlength="240"></label>
<label>Project<input name="project" maxlength="64"></label>
<label>Due date<input name="due" type="date"></label>
<label>Status<select name="state"><option>open</option><option>waiting</option><option>done</option><option>archive</option></select></label>
<label><input name="priority" type="checkbox"> High priority</label>
<nav><button type="submit">Save</button><button type="button" id="cancel">Cancel</button></nav></form>
</main></body></html>
