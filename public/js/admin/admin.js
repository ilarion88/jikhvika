/* Admin global: loaded by views/admin-layout.php on every admin page, before the page's own script.
   window.Admin: interface text, API requests (with automatic token refresh), messages, uploads, photo grid.

   The access token lives only in this page's memory. The refresh token is an httpOnly cookie the script
   can't read; every admin page trades it for a fresh access token (POST /api/auth/refresh).
   Logged-in pages have #admin-page (hidden until the session is confirmed): Admin.ready resolves then,
   or the visitor is sent to the login page. "Log out" in the top bar: POST /api/auth/logout. */
(function () {
  var T = JSON.parse(document.getElementById("i18n").textContent);
  var lang = document.documentElement.lang;
  /* "" for Georgian, "/en" for English: keeps every link and redirect in the same language */
  var base = location.pathname.replace(/\/admin(\/.*)?$/, "");
  var token = null;

  function el(tag, attrs, text) {
    var node = document.createElement(tag);
    for (var k in attrs) node.setAttribute(k, attrs[k]);
    if (text != null) node.textContent = text;
    return node;
  }

  function fill(text, params) {
    return text.replace(/\{(\w+)\}/g, function (m, k) { return k in params ? params[k] : m; });
  }

  /* One API request. Resolves (never rejects) to {ok, status, data, message, errors}. */
  function request(method, path, body) {
    var headers = { Accept: "application/json" };
    var isForm = typeof FormData !== "undefined" && body instanceof FormData;
    if (body && !isForm) headers["Content-Type"] = "application/json";
    if (token) headers.Authorization = "Bearer " + token;

    return fetch("/api" + path + (path.indexOf("?") < 0 ? "?" : "&") + "lang=" + lang, {
      method: method,
      headers: headers,
      body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
      credentials: "same-origin"
    }).then(function (res) {
      if (res.status === 204) return { ok: true, status: 204, data: null };
      return res.json().then(function (json) {
        return { ok: res.ok, status: res.status, data: json.data, message: json.message, errors: json.errors };
      }, function () {
        return { ok: false, status: res.status, message: T.admin_offline };
      });
    }, function () {
      return { ok: false, status: 0, message: T.admin_offline };
    });
  }

  /* Trade the refresh cookie for an access token. Resolves to true when logged in. */
  function refresh() {
    return request("POST", "/auth/refresh").then(function (res) {
      token = res.ok ? res.data.access_token : null;
      return res.ok;
    });
  }

  /* Like request(), but when the access token has run out (after 15 minutes), refresh and try once more */
  function api(method, path, body) {
    return request(method, path, body).then(function (res) {
      if (res.status !== 401 || path.indexOf("/auth/") === 0) return res;
      return refresh().then(function (loggedIn) {
        if (!loggedIn) {
          toLogin();
          return res;
        }
        return request(method, path, body);
      });
    });
  }

  function toLogin() {
    location.replace(base + "/admin/login");
  }

  /* The API's message, or the first field error for validation failures */
  function messageOf(res) {
    if (res.errors) {
      for (var field in res.errors) return res.errors[field];
    }
    return res.message || T.admin_offline;
  }

  /* Puts text in a message box (#notice, #error) and shows it; empty text hides it */
  function show(id, text) {
    var box = document.getElementById(id);
    if (!box) return;
    box.textContent = text || "";
    box.hidden = !text;
    if (text) box.scrollIntoView({ block: "nearest" });
  }

  /* Disables a button while a request runs, and shows "Please wait…" */
  function busy(button, on) {
    if (on) {
      button.setAttribute("data-label", button.textContent);
      button.textContent = T.admin_wait;
    } else if (button.hasAttribute("data-label")) {
      button.textContent = button.getAttribute("data-label");
    }
    button.disabled = on;
  }

  /* Uploads files one by one (each request carries one photo), showing "Uploading 2 of 5…".
     onEach(data) runs for every uploaded photo. Resolves when all are done. */
  function uploadAll(path, files, progress, onEach) {
    var list = Array.prototype.slice.call(files);
    var failures = [];
    var done = 0;

    function next(i) {
      if (i >= list.length) {
        progress.textContent = done ? fill(T.admin_uploaded, { n: done }) : "";
        show("error", failures.join("\n"));
        return Promise.resolve();
      }
      progress.textContent = fill(T.admin_uploading, { n: i + 1, total: list.length });
      var form = new FormData();
      form.append("photo", list[i]);
      return api("POST", path, form).then(function (res) {
        if (res.ok) {
          done++;
          onEach(res.data);
        } else {
          failures.push(list[i].name + ": " + messageOf(res));
        }
        return next(i + 1);
      });
    }

    show("error", "");
    return next(0);
  }

  /* Photo grid for an edit page: thumbnail, captions in both languages, Save, Delete,
     and (for albums) "Make cover".
       opts.grid       the container element
       opts.path       API path of the photos, e.g. "/admin/albums/3/photos"
       opts.cover      optional {id: photoId or null, set: function (photoId) -> Promise}
     Returns {add(photo), setCover(photoId)}. */
  function photoGrid(opts) {
    var grid = opts.grid;

    function card(photo) {
      var item = el("div", { "class": "admin-photo", "data-id": photo.id });
      var link = el("a", { href: photo.url, target: "_blank", rel: "noopener" });
      link.appendChild(el("img", { "class": "frame", src: photo.thumb, alt: "" }));
      item.appendChild(link);

      var ka = el("input", { "aria-label": T.admin_caption_ka, placeholder: T.admin_caption_ka, maxlength: "255", lang: "ka" });
      var en = el("input", { "aria-label": T.admin_caption_en, placeholder: T.admin_caption_en, maxlength: "255", lang: "en" });
      ka.value = photo.caption_ka || "";
      en.value = photo.caption_en || "";
      item.appendChild(ka);
      item.appendChild(en);

      var actions = el("div", { "class": "admin-photo-actions" });
      var save = el("button", { "class": "button button-small", type: "button" }, T.admin_save);
      var remove = el("button", { "class": "link-button danger", type: "button" }, T.admin_delete);
      actions.appendChild(save);

      if (opts.cover) {
        var cover = el("button", { "class": "link-button cover-button", type: "button" }, T.admin_make_cover);
        cover.addEventListener("click", function () {
          opts.cover.set(photo.id).then(function (ok) { if (ok) setCover(photo.id); });
        });
        actions.appendChild(cover);
      }
      actions.appendChild(remove);
      item.appendChild(actions);

      save.addEventListener("click", function () {
        busy(save, true);
        api("PUT", opts.path + "/" + photo.id, { caption_ka: ka.value, caption_en: en.value }).then(function (res) {
          busy(save, false);
          if (res.ok) show("notice", T.admin_saved);
          else show("error", messageOf(res));
        });
      });

      remove.addEventListener("click", function () {
        if (!confirm(T.admin_confirm_photo)) return;
        api("DELETE", opts.path + "/" + photo.id).then(function (res) {
          if (!res.ok) return show("error", messageOf(res));
          item.remove();
          /* Deleting the cover makes the first photo the cover again */
          if (opts.cover && opts.cover.id === photo.id) setCover(null);
          show("notice", T.admin_deleted);
        });
      });

      return item;
    }

    /* Marks the cover; null = the first photo */
    function setCover(photoId) {
      if (!opts.cover) return;
      opts.cover.id = photoId;
      var cards = grid.querySelectorAll(".admin-photo");
      for (var i = 0; i < cards.length; i++) {
        var isCover = photoId === null ? i === 0 : +cards[i].getAttribute("data-id") === photoId;
        cards[i].classList.toggle("is-cover", isCover);
        cards[i].querySelector(".cover-button").textContent = isCover ? T.admin_is_cover : T.admin_make_cover;
        cards[i].querySelector(".cover-button").disabled = isCover;
      }
    }

    return {
      add: function (photo) {
        grid.appendChild(card(photo));
        if (opts.cover) setCover(opts.cover.id);
      },
      setCover: setCover
    };
  }

  /* Session check for logged-in pages: resolves when logged in, else goes to the login page */
  var page = document.getElementById("admin-page");
  var ready = !page ? Promise.resolve() : refresh().then(function (loggedIn) {
    if (!loggedIn) {
      toLogin();
      return new Promise(function () {}); /* never resolves: the page is leaving */
    }
    return api("GET", "/me").then(function (res) {
      if (!res.ok) {
        toLogin();
        return new Promise(function () {});
      }
      var user = document.getElementById("admin-user");
      if (user) user.textContent = res.data.username;
      document.getElementById("admin-loading").hidden = true;
      page.hidden = false;
    });
  });

  /* "Log out" in the admin bar */
  var logout = document.getElementById("logout");
  if (logout) {
    logout.addEventListener("click", function () {
      logout.disabled = true;
      request("POST", "/auth/logout").then(function (res) {
        if (res.ok) {
          token = null;
          location.replace(base + "/admin/login?logged_out");
        } else {
          logout.disabled = false;
          show("error", messageOf(res));
        }
      });
    });
  }

  /* "2026-12-25 14:30:00" -> "25.12.2026 14:30" */
  function shortDate(value) {
    var m = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/.exec(value || "");
    return m ? m[3] + "." + m[2] + "." + m[1] + " " + m[4] + ":" + m[5] : "";
  }

  /* A story's or album's title in the page language, else the other one */
  function titleOf(item) {
    var first = document.documentElement.lang === "en" ? item.title_en : item.title_ka;
    return first || item.title_ka || item.title_en || T.admin_untitled;
  }

  window.Admin = {
    T: T,
    base: base,
    ready: ready,
    request: request,
    refresh: refresh,
    api: api,
    el: el,
    fill: fill,
    show: show,
    busy: busy,
    messageOf: messageOf,
    shortDate: shortDate,
    titleOf: titleOf,
    uploadAll: uploadAll,
    photoGrid: photoGrid
  };
})();
