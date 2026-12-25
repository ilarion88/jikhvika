/* Photo Albums, from the API in the page's language:
     list:   /albums, /en/albums        <- GET /api/albums?lang=..
     album:  /albums/3, /en/albums/3    <- GET /api/albums/3?lang=..   (all photos; "#5" opens photo 5 large)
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

  /* --- One album: every photo as a thumbnail; a click opens it large in the lightbox --- */
  var grid = document.getElementById("photo-grid");
  if (grid) {
    api("/albums/" + grid.getAttribute("data-album")).then(function (album) {
      if (!album.photos.length) throw new Error("empty");
      showAlbum(album);
    }).catch(function () {
      grid.textContent = "";
      document.getElementById("not-found").hidden = false;
    });
  }

  function showAlbum(album) {
    var total = album.photos.length;
    var lightbox = document.getElementById("lightbox");
    var photo = document.getElementById("photo");
    var caption = document.getElementById("caption");
    var counter = document.getElementById("counter");
    var prev = document.getElementById("prev");
    var next = document.getElementById("next");
    var close = document.getElementById("lightbox-close");
    var opener = null;

    document.getElementById("album-title").textContent = album.title;
    document.getElementById("album-place").textContent = album.place;

    /* The grid: each thumbnail links to "#n", so Back closes the lightbox and #n links work */
    grid.textContent = "";
    album.photos.forEach(function (p, i) {
      var figure = el("figure");
      var link = el("a", { href: "#" + (i + 1) });
      link.appendChild(el("img", { "class": "frame", src: p.thumb, alt: p.caption, loading: "lazy" }));
      figure.appendChild(link);
      if (p.caption) figure.appendChild(el("figcaption", {}, p.caption));
      grid.appendChild(figure);
    });

    /* "#5" -> 5; 0 when the hash is not a photo number */
    function current() {
      var n = parseInt(location.hash.slice(1), 10);
      return n >= 1 && n <= total ? n : 0;
    }

    function setLink(link, n) {
      var wasFocused = document.activeElement === link;
      if (n >= 1 && n <= total) {
        link.href = "#" + n;
        link.removeAttribute("aria-disabled");
      } else {
        link.removeAttribute("href");
        link.setAttribute("aria-disabled", "true");
        /* Keep keyboard focus inside the lightbox when a link switches off */
        if (wasFocused) close.focus();
      }
    }

    function show() {
      var n = current();

      if (!n) {
        if (!lightbox.hidden) {
          lightbox.hidden = true;
          document.body.classList.remove("lightbox-open");
          if (opener) opener.focus();
        }
        return;
      }

      var p = album.photos[n - 1];
      photo.src = p.url;
      photo.alt = p.caption;
      caption.textContent = p.caption;
      counter.textContent = T.photo_counter.replace("{n}", n).replace("{total}", total);
      setLink(prev, n - 1);
      setLink(next, n + 1);

      if (lightbox.hidden) {
        lightbox.hidden = false;
        document.body.classList.add("lightbox-open");
        opener = grid.querySelectorAll("a")[n - 1];
        close.focus();
      }
      /* Load the next photo early so clicking Next feels instant */
      if (n < total) new Image().src = album.photos[n].url;
    }

    /* Closing removes "#n" without adding a history step, and hides the lightbox */
    function closeLightbox() {
      history.replaceState(null, "", location.pathname + location.search);
      show();
    }

    function go(n) {
      if (n >= 1 && n <= total) location.replace("#" + n);
    }

    close.addEventListener("click", closeLightbox);

    /* A click on the dark backdrop (not on the white box) closes it */
    lightbox.addEventListener("click", function (e) {
      if (e.target === lightbox) closeLightbox();
    });

    /* Previous/Next replace the history step instead of adding one per photo */
    [prev, next].forEach(function (link) {
      link.addEventListener("click", function (e) {
        e.preventDefault();
        if (link.hasAttribute("href")) go(parseInt(link.getAttribute("href").slice(1), 10));
      });
    });

    document.addEventListener("keydown", function (e) {
      if (lightbox.hidden || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
      if (e.key === "ArrowLeft") go(current() - 1);
      else if (e.key === "ArrowRight") go(current() + 1);
      else if (e.key === "Escape") closeLightbox();
    });

    window.addEventListener("hashchange", show);
    show();
  }
})();
