/* Public site global: loaded by views/layout.php on every public page, before the page's own script.
   window.Site: interface text (the page's i18n strings), the page language and small helpers.
   API text always goes in with textContent (el's third argument), never as HTML. */
(function () {
  var T = JSON.parse(document.getElementById("i18n").textContent);
  var lang = document.documentElement.lang;

  /* el("a", {href: "/x"}, "text") -> <a href="/x">text</a> */
  function el(tag, attrs, text) {
    var node = document.createElement(tag);
    for (var k in attrs) node.setAttribute(k, attrs[k]);
    if (text != null) node.textContent = text;
    return node;
  }

  /* fill("Page {n} of {total}", {n: 2, total: 5}) -> "Page 2 of 5" */
  function fill(text, params) {
    return text.replace(/\{(\w+)\}/g, function (m, k) { return k in params ? params[k] : m; });
  }

  /* "2026-12-25 10:00:00" -> "25 December 2026" / "25 დეკემბერი 2026" */
  function niceDate(value) {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || "");
    return m ? +m[3] + " " + T.months.split(",")[m[2] - 1] + " " + m[1] : "";
  }

  /* GET /api/<path> in the page language. Resolves to the response's data; rejects with
     an Error whose .status is the HTTP status (0 when the server could not be reached). */
  function api(path) {
    return fetch("/api" + path + (path.indexOf("?") < 0 ? "?" : "&") + "lang=" + lang, {
      headers: { Accept: "application/json" }
    }).then(function (res) {
      if (!res.ok) {
        var error = new Error("HTTP " + res.status);
        error.status = res.status;
        throw error;
      }
      return res.json().then(function (body) { return body.data; });
    }, function () {
      var error = new Error("offline");
      error.status = 0;
      throw error;
    });
  }

  /* Replaces a box's content with one paragraph of text */
  function message(box, text) {
    box.textContent = "";
    box.appendChild(el("p", {}, text));
  }

  window.Site = { T: T, lang: lang, el: el, fill: fill, niceDate: niceDate, api: api, message: message };
})();
