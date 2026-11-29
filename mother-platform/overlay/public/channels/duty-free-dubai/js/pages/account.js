(function () {
  var D = window.DFD, esc = D.esc;
  /* My Account: sign in / create account, then Profile, Saved addresses and Orders.
     Everything comes from the main customer system through the signed-in session; nothing personal is kept in the browser. */
  function req(method, url, body) {
    var o = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    if (body) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(body); }
    return fetch(url, o).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j._s = r.status; return j; }); })
      .catch(function () { return { ok: false, error: 'Connection problem. Please try again.', _s: 0 }; });
  }
  function msg(j, fb) {
    if (j && j.error) return j.error;
    if (j && j.errors) { var k = Object.keys(j.errors)[0]; if (k) return String(j.errors[k][0]); }
    return fb || 'Something went wrong. Please try again.';
  }
  function field(id, label, attrs, hint) { return '<label class="t2">' + label + '<input id="' + id + '" ' + attrs + '><span class="err" id="e-' + id + '"></span></label>'; }

  D.route(/^\/account$/, function (app, m, q) {
    var tab = q.tab === 'addresses' || q.tab === 'orders' ? q.tab : 'profile';
    var head = D.crumbs([{ label: 'Home', href: '#/' }, { label: 'My Account' }]) + '<h1 class="pagehead">My Account</h1>';
    app.innerHTML = head + '<div class="acc" id="acc"><p class="note" role="status">Loading…</p></div>';
    var box = D.$('acc');
    req('GET', '/channel/account').then(function (j) { if (!D.$('acc')) return; if (j && j.in) signedIn(j); else guest(j && j.sms); });

    /* ---------- guest ---------- */
    function guest(sms) {
      var mode = q.mode === 'register' ? 'register' : 'login';
      function draw() {
        var h = '<div class="panel form accbox"><div class="seg" role="tablist" aria-label="Account">' +
          '<button type="button" role="tab" data-m="login" aria-selected="' + (mode === 'login') + '">Log in</button>' +
          '<button type="button" role="tab" data-m="register" aria-selected="' + (mode === 'register') + '">Create account</button></div>';
        if (mode === 'login') {
          h += '<form id="f-login" novalidate>' + field('a-id', 'Mobile number or email', 'type="text" autocomplete="username" required') +
            field('a-pw', 'Password', 'type="password" autocomplete="current-password" required') +
            '<p class="err" id="a-msg" role="alert"></p><button class="btn" type="submit" id="a-go">Log in</button>' +
            '<button class="lnk" type="button" id="a-forgot">Forgot password?</button></form>';
        } else if (mode === 'register') {
          h += '<form id="f-reg" novalidate>' + field('r-name', 'Full name', 'type="text" autocomplete="name" required') +
            field('r-phone', 'Mobile number', 'type="tel" inputmode="tel" autocomplete="tel" required') +
            (sms ? '<div class="codebox">' + field('r-code', 'SMS code', 'type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code"') + '<button class="btn line" type="button" id="r-send">Send code</button></div>' : '') +
            field('r-mail', 'Email <small>(optional)</small>', 'type="email" autocomplete="email"') +
            field('r-pw', 'Password <small>(8+ characters)</small>', 'type="password" autocomplete="new-password" required') +
            field('r-pw2', 'Repeat password', 'type="password" autocomplete="new-password" required') +
            '<p class="err" id="a-msg" role="alert"></p><button class="btn" type="submit" id="a-go">Create account</button></form>';
        } else {
          h += '<form id="f-reset" novalidate><p class="note">Enter your mobile number. We send a code by SMS, then you choose a new password.</p>' +
            field('p-phone', 'Mobile number', 'type="tel" inputmode="tel" autocomplete="tel" required') +
            '<div class="codebox">' + field('p-code', 'SMS code', 'type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code"') + '<button class="btn line" type="button" id="p-send">Send code</button></div>' +
            field('p-pw', 'New password <small>(8+ characters)</small>', 'type="password" autocomplete="new-password" required') +
            field('p-pw2', 'Repeat new password', 'type="password" autocomplete="new-password" required') +
            '<p class="err" id="a-msg" role="alert"></p><button class="btn" type="submit" id="a-go">Save password and log in</button>' +
            '<button class="lnk" type="button" id="a-back">Back to log in</button></form>';
        }
        box.innerHTML = h + '</div>';
        box.querySelectorAll('[data-m]').forEach(function (b) { b.addEventListener('click', function () { mode = b.getAttribute('data-m'); draw(); }); });
        var say = function (t) { var n = D.$('a-msg'); if (n) n.textContent = t || ''; };
        var busy = function (on, t) { var g = D.$('a-go'); g.disabled = on; if (t) g.textContent = t; };
        var sender = function (purpose, phoneId, btnId) {
          D.$(btnId).addEventListener('click', function () {
            var ph = D.$(phoneId).value.trim(); if (!ph) { say('Enter your mobile number first.'); return; }
            var b = D.$(btnId); b.disabled = true;
            req('POST', '/account/otp', { phone: ph, purpose: purpose }).then(function (j) {
              say(j && j.sent ? 'Code sent. Check your SMS.' : msg(j, 'Could not send the code.')); setTimeout(function () { if (D.$(btnId)) D.$(btnId).disabled = false; }, 30000);
              if (!(j && j.sent)) b.disabled = false;
            });
          });
        };
        if (mode === 'login') {
          D.$('a-forgot').addEventListener('click', function () { mode = 'reset'; draw(); });
          D.$('f-login').addEventListener('submit', function (e) {
            e.preventDefault(); var id = D.$('a-id').value.trim(), pw = D.$('a-pw').value;
            if (!id || !pw) { say('Enter your mobile number or email and your password.'); return; }
            busy(true, 'Logging in…'); say('');
            req('POST', '/account/login', { id: id, password: pw, remember: true }).then(function (j) { if (j && j.ok) location.reload(); else { busy(false, 'Log in'); say(msg(j, 'Could not log in.')); } });
          });
        } else if (mode === 'register') {
          if (sms) sender('register', 'r-phone', 'r-send');
          D.$('f-reg').addEventListener('submit', function (e) {
            e.preventDefault(); say('');
            var b = { name: D.$('r-name').value.trim(), phone: D.$('r-phone').value.trim(), email: D.$('r-mail').value.trim(), password: D.$('r-pw').value, password_confirmation: D.$('r-pw2').value };
            if (sms) b.code = D.$('r-code').value.trim();
            if (b.name.length < 2) { say('Enter your name.'); return; }
            if (b.password.length < 8) { say('Password must be 8 or more characters.'); return; }
            if (b.password !== b.password_confirmation) { say('The two passwords do not match.'); return; }
            busy(true, 'Creating…');
            req('POST', '/account/register', b).then(function (j) { if (j && j.ok) location.reload(); else { busy(false, 'Create account'); say(msg(j, 'Could not create the account.')); } });
          });
        } else {
          sender('reset', 'p-phone', 'p-send');
          D.$('a-back').addEventListener('click', function () { mode = 'login'; draw(); });
          D.$('f-reset').addEventListener('submit', function (e) {
            e.preventDefault(); say('');
            var b = { phone: D.$('p-phone').value.trim(), code: D.$('p-code').value.trim(), password: D.$('p-pw').value, password_confirmation: D.$('p-pw2').value };
            if (!b.code) { say('Enter the SMS code.'); return; }
            if (b.password.length < 8) { say('Password must be 8 or more characters.'); return; }
            if (b.password !== b.password_confirmation) { say('The two passwords do not match.'); return; }
            busy(true, 'Saving…');
            req('POST', '/account/reset', b).then(function (j) { if (j && j.ok) location.reload(); else { busy(false, 'Save password and log in'); say(msg(j, 'Could not reset the password.')); } });
          });
        }
      }
      draw();
    }

    /* ---------- signed in ---------- */
    function signedIn(S) {
      var editing = null;   /* address id, 0 = new, null = list */
      function draw() {
        var tabs = [['profile', 'Profile'], ['addresses', 'Saved addresses'], ['orders', 'Orders']];
        var h = '<div class="acc-top"><div class="seg" role="tablist" aria-label="My Account">' + tabs.map(function (t) { return '<button type="button" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('') + '</div><button class="btn line" type="button" id="a-out">Log out</button></div>';
        h += '<div class="panel form accbox" id="acc-body">';
        if (tab === 'profile') {
          h += '<form id="f-prof" novalidate><h2>Profile</h2>' + field('u-name', 'Full name', 'type="text" autocomplete="name" required value="' + esc(S.profile.name) + '"') +
            '<label class="t2">Mobile number<input type="tel" value="' + esc(S.profile.phone) + '" disabled></label>' +
            field('u-mail', 'Email <small>(optional)</small>', 'type="email" autocomplete="email" value="' + esc(S.profile.email) + '"') +
            '<p class="err" id="a-msg" role="status"></p><button class="btn" type="submit" id="a-go">Save profile</button></form>';
        } else if (tab === 'addresses') {
          if (editing === null) {
            h += '<h2>Saved addresses</h2>';
            h += S.addresses.length ? S.addresses.map(function (a) {
              return '<div class="addr"><div><b>' + esc(a.label) + '</b>' + (a.is_default ? ' <span class="pill">Default</span>' : '') + '<br>' + esc(a.receiver) + ' · ' + esc(a.phone) + '<br>' +
                esc([a.road, a.area, a.thana, a.district].filter(Boolean).join(', ')) + (a.landmark ? '<br><small>' + esc(a.landmark) + '</small>' : '') + '</div>' +
                '<div class="acts"><button class="lnk" type="button" data-edit="' + a.id + '">Edit</button>' + (a.is_default ? '' : '<button class="lnk" type="button" data-def="' + a.id + '">Make default</button>') + '<button class="lnk" type="button" data-del="' + a.id + '">Delete</button></div></div>';
            }).join('') : '<p class="note">No saved address yet.</p>';
            h += '<button class="btn" type="button" id="ad-new">Add an address</button><p class="err" id="a-msg" role="status"></p>';
          } else {
            var a = S.addresses.filter(function (x) { return x.id === editing; })[0] || { label: 'Home', receiver: S.profile.name, phone: S.profile.phone, district: '', thana: '', area: '', road: '', landmark: '', is_default: !S.addresses.length };
            h += '<form id="f-addr" novalidate><h2>' + (editing ? 'Edit address' : 'New address') + '</h2><label class="t2">Type<select id="d-label" class="sel">' + ['Home', 'Office', 'Other'].map(function (l) { return '<option' + (a.label === l ? ' selected' : '') + '>' + l + '</option>'; }).join('') + '</select></label>' +
              field('d-rec', 'Receiver name', 'type="text" autocomplete="off" required value="' + esc(a.receiver) + '"') + field('d-phone', 'Receiver mobile', 'type="tel" inputmode="tel" autocomplete="off" required value="' + esc(a.phone) + '"') +
              field('d-dist', 'District', 'type="text" autocomplete="off" required value="' + esc(a.district) + '"') + field('d-thana', 'Thana / Upazila <small>(optional)</small>', 'type="text" autocomplete="off" value="' + esc(a.thana || '') + '"') +
              field('d-area', 'Area <small>(optional)</small>', 'type="text" autocomplete="off" value="' + esc(a.area || '') + '"') + field('d-road', 'House, road and details', 'type="text" autocomplete="off" required value="' + esc(a.road) + '"') +
              field('d-land', 'Landmark <small>(optional)</small>', 'type="text" autocomplete="off" value="' + esc(a.landmark || '') + '"') +
              '<label class="check"><input type="checkbox" id="d-def"' + (a.is_default ? ' checked' : '') + '><span>Use as my default address</span></label>' +
              '<p class="err" id="a-msg" role="alert"></p><div class="acts"><button class="btn" type="submit" id="a-go">Save address</button><button class="btn line" type="button" id="d-cancel">Cancel</button></div></form>';
          }
        } else {
          h += '<h2>Orders</h2>' + (S.orders.length ? S.orders.map(function (o) {
            return '<div class="ord"><div class="oh"><b>' + esc(o.invoice) + '</b><span class="pill">' + esc(o.status) + '</span><span class="od">' + esc(o.date) + '</span><span class="ot">' + D.money(o.total) + '</span></div>' +
              (o.items.length ? '<div class="oi">' + o.items.map(function (i) { return esc(i.name) + ' × ' + i.qty; }).join('<br>') + '</div>' : '') + '</div>';
          }).join('') : '<p class="note">You have no orders yet. <a href="#/store">Browse the store</a>.</p>');
        }
        box.innerHTML = h + '</div>';
        var say = function (t, ok) { var n = D.$('a-msg'); if (n) { n.textContent = t || ''; n.className = ok ? 'ok' : 'err'; } };
        box.querySelectorAll('[data-t]').forEach(function (b) { b.addEventListener('click', function () { tab = b.getAttribute('data-t'); editing = null; history.replaceState(null, '', D.href('/account', { tab: tab === 'profile' ? '' : tab })); draw(); }); });
        D.$('a-out').addEventListener('click', function () { req('POST', '/channel/logout').then(function () { location.hash = '#/account'; location.reload(); }); });
        function refresh(then) { req('GET', '/channel/account').then(function (j) { if (j && j.in) { S = j; if (then) then(); draw(); } else location.reload(); }); }
        if (tab === 'profile') D.$('f-prof').addEventListener('submit', function (e) {
          e.preventDefault(); var n = D.$('u-name').value.trim(); if (n.length < 2) { say('Enter your name.'); return; }
          D.$('a-go').disabled = true;
          req('POST', '/account/profile', { name: n, email: D.$('u-mail').value.trim() }).then(function (j) { D.$('a-go').disabled = false; if (j && j.ok) { S.profile.name = n; S.profile.email = D.$('u-mail').value.trim(); say('Saved.', true); } else say(msg(j, 'Could not save.')); });
        });
        if (tab === 'addresses') {
          if (editing === null) {
            D.$('ad-new').addEventListener('click', function () { editing = 0; draw(); });
            box.querySelectorAll('[data-edit]').forEach(function (b) { b.addEventListener('click', function () { editing = Number(b.getAttribute('data-edit')); draw(); }); });
            box.querySelectorAll('[data-def]').forEach(function (b) { b.addEventListener('click', function () { req('POST', '/account/address/' + b.getAttribute('data-def') + '/default').then(function () { refresh(); }); }); });
            box.querySelectorAll('[data-del]').forEach(function (b) { b.addEventListener('click', function () { if (b.getAttribute('data-sure') !== '1') { b.setAttribute('data-sure', '1'); b.textContent = 'Tap again to delete'; return; } req('POST', '/account/address/' + b.getAttribute('data-del') + '/delete').then(function () { refresh(); }); }); });
          } else {
            D.$('d-cancel').addEventListener('click', function () { editing = null; draw(); });
            D.$('f-addr').addEventListener('submit', function (e) {
              e.preventDefault();
              var b = { label: D.$('d-label').value, receiver: D.$('d-rec').value.trim(), phone: D.$('d-phone').value.trim(), district: D.$('d-dist').value.trim(), thana: D.$('d-thana').value.trim(), area: D.$('d-area').value.trim(), road: D.$('d-road').value.trim(), landmark: D.$('d-land').value.trim(), is_default: D.$('d-def').checked };
              if (editing) b.id = editing;
              if (!b.receiver || !b.phone || !b.district || !b.road) { say('Fill in receiver, mobile, district and address details.'); return; }
              D.$('a-go').disabled = true;
              req('POST', '/account/address', b).then(function (j) { if (j && j.ok) { editing = null; refresh(); } else { D.$('a-go').disabled = false; say(msg(j, 'Could not save the address.')); } });
            });
          }
        }
      }
      draw();
    }
    return 'My Account';
  });
})();
