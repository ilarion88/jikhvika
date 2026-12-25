/* Photo Albums, from the API in the page's language:
     list:   /albums, /en/albums        <- GET /api/albums?lang=..
     viewer: /albums/3, /en/albums/3    <- GET /api/albums/3?lang=..   ("#5" shows photo 5)
   Interface text comes from the page's i18n strings. API text is inserted with textContent. */
(function () {
  var T = JSON.parse(document.getElementById("i18n").textContent);
  var lang = document.documentElement.lang;

  function el(tag, attrs, text) {
    var node = document.createElement(tag);
    for (var k in attrs) node.setAttribute(k, attrs[k]);
    if (text != null) node.textContent = text;
    return node;
  }

  function api(path) {
    return fetch("/api" + path + "?lang=" + lang, { headers: { Accept: "application/json" } })
      .then(function (res) {
        if (!res.ok) throw new Error(res.status);
        return res.json();
      })
      .then(function (body) { return body.data; });
  }

  /* --- List of albums --- */
  var list = document.getElementById("albums");
  if (list) {
    var base = location.pathname.replace(/\/$/, "");

    api("/albums").then(function (albums) {
      list.textContent = "";

      if (!albums.length) {
        list.appendChild(el("p", { "class": "meta" }, T.no_albums));
        return;
      }

      albums.forEach(function (album) {
        var href = base + "/" + album.id;
        var figure = el("figure");
        var cover = el("a", { href: href, tabindex: "-1", "aria-hidden": "true" });
        cover.appendChild(el("img", { "class": "frame", src: album.cover, alt: "" }));
        figure.appendChild(cover);

        var caption = el("figcaption");
        var name = el("a", { href: href });
        name.appendChild(el("strong", {}, album.title));
        caption.appendChild(name);
        caption.appendChild(el("span", { "class": "meta" },
          (album.place ? album.place + " · " : "") + T.photo_count.replace("{n}", album.photo_count)));
        figure.appendChild(caption);

        list.appendChild(figure);
      });
    }).catch(function () {
      list.textContent = "";
      list.appendChild(el("p", {}, T.load_failed));
    });
  }

  /* --- One album: one large photo at a time --- */
  var viewer = document.getElementById("viewer");
  if (viewer) {
    api("/albums/" + viewer.getAttribute("data-album")).then(function (album) {
      if (!album.photos.length) throw new Error("empty");
      startViewer(album);
    }).catch(function () {
      document.getElementById("not-found").hidden = false;
    });
  }

  function startViewer(album) {
    var total = album.photos.length;
    var photo = document.getElementById("photo");
    var caption = document.getElementById("caption");
    var counter = document.getElementById("counter");
    var prev = document.getElementById("prev");
    var next = document.getElementById("next");

    document.getElementById("album-title").textContent = album.title;
    document.getElementById("album-place").textContent = album.place;
    viewer.hidden = false;

    function current() {
      var n = parseInt(location.hash.slice(1), 10);
      return n >= 1 && n <= total ? n : 1;
    }

    function setLink(link, n) {
      var wasFocused = document.activeElement === link;
      if (n >= 1 && n <= total) {
        link.href = "#" + n;
        link.removeAttribute("aria-disabled");
      } else {
        link.removeAttribute("href");
        link.setAttribute("aria-disabled", "true");
        /* Keep keyboard focus on the page when a link switches off */
        if (wasFocused) (link === next ? prev : next).focus();
      }
    }

    function show() {
      var n = current();
      var p = album.photos[n - 1];
      photo.src = p.url;
      photo.alt = p.caption;
      caption.textContent = p.caption;
      counter.textContent = T.photo_counter.replace("{n}", n).replace("{total}", total);
      setLink(prev, n - 1);
      setLink(next, n + 1);
      /* Load the next photo early so clicking Next feels instant */
      if (n < total) new Image().src = album.photos[n].url;
    }

    function go(n) {
      if (n >= 1 && n <= total) location.hash = "#" + n;
    }

    document.addEventListener("keydown", function (e) {
      if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
      if (e.key === "ArrowLeft") go(current() - 1);
      else if (e.key === "ArrowRight") go(current() + 1);
    });

    window.addEventListener("hashchange", show);
    show();
  }
})();
