/* Admin login (/admin/login, /en/admin/login), in two steps:
     1. username + password -> POST /api/auth/login sends an SMS code
     2. the code           -> POST /api/auth/verify logs in, then on to /admin
   Needs js/admin/admin.js (loaded by the admin layout). */
(function () {
  var A = window.Admin;
  var T = A.T;
  var base = A.base;
  var show = A.show;
  var busy = A.busy;
  var fill = A.fill;
  var request = A.request;
  var refresh = A.refresh;
  var messageOf = A.messageOf;

  var loginForm = document.getElementById("login-form");
  if (loginForm) {
    var codeForm = document.getElementById("code-form");
    var challenge = null;

    if (new URLSearchParams(location.search).get("logged_out") !== null) {
      show("notice", T.admin_logged_out);
      history.replaceState(null, "", location.pathname);
    }

    var stepOne = function () {
      challenge = null;
      codeForm.reset();
      codeForm.hidden = true;
      loginForm.hidden = false;
      document.getElementById(document.getElementById("username").value ? "password" : "username").focus();
    };

    /* Already logged in? Go straight to the admin home. */
    refresh().then(function (loggedIn) {
      if (loggedIn) location.replace(base + "/admin");
      else stepOne();
    });

    loginForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var button = loginForm.querySelector("button");
      show("error", "");
      show("notice", "");
      busy(button, true);

      request("POST", "/auth/login", {
        username: document.getElementById("username").value.trim(),
        password: document.getElementById("password").value
      }).then(function (res) {
        busy(button, false);
        if (!res.ok) {
          show("error", messageOf(res));
          document.getElementById("password").select();
          return;
        }

        challenge = res.data.challenge;
        document.getElementById("password").value = "";
        document.getElementById("code-sent").textContent = fill(T.admin_code_sent, {
          phone: res.data.phone,
          minutes: Math.ceil(res.data.expires_in / 60)
        });
        loginForm.hidden = true;
        codeForm.hidden = false;
        document.getElementById("code").focus();
      });
    });

    codeForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var button = codeForm.querySelector("button");
      show("error", "");
      busy(button, true);

      request("POST", "/auth/verify", {
        challenge: challenge,
        code: document.getElementById("code").value.trim()
      }).then(function (res) {
        if (res.ok) {
          location.replace(base + "/admin");
          return;
        }
        busy(button, false);
        show("error", messageOf(res));
        document.getElementById("code").select();
      });
    });

    document.getElementById("start-over").addEventListener("click", function (e) {
      e.preventDefault();
      show("error", "");
      stepOne();
    });
  }
})();
