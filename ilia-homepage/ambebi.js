/* Ambebi pages, filled in from the API in the page's language:
     list:  /ambebi, /en/ambebi (?page=2)  <- GET /api/ambebi?page=2&lang=..
     story: /ambebi/3, /en/ambebi/3        <- GET /api/ambebi/3?lang=..
   Interface text comes from the page's i18n strings (views/layout.php). All API text is
   inserted with textContent, never as HTML. */
(function () {
  var T = JSON.parse(document.getElementById("i18n").textContent);
  var lang = document.documentElement.lang;
  var list = document.getElementById("stories");
  var story = document.getElementById("story");

  function el(tag, attrs, text) {
    var node = document.createElement(tag);
    for (var k in attrs) node.setAttribute(k, attrs[k]);
    if (text != null) node.textContent = text;
    return node;
  }

  function fill(text, params) {
    return text.replace(/\{(\w+)\}/g, function (m, k) { return k in params ? params[k] : m; });
  }

  /* "2026-12-25 10:00:00" -> "25 December 2026" / "25 დეკემბერი 2026" */
  function niceDate(value) {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || "");
    return m ? +m[3] + " " + T.months.split(",")[m[2] - 1] + " " + m[1] : "";
  }

  function api(path) {
    return fetch("/api" + path + (path.indexOf("?") < 0 ? "?" : "&") + "lang=" + lang, {
      headers: { Accept: "application/json" }
    }).then(function (res) {
      return res.json().then(function (body) { return { status: res.status, ok: res.ok, body: body }; });
    });
  }

  function message(box, text) {
    box.textContent = "";
    box.appendChild(el("p", {}, text));
  }

  /* --- List page --- */
  if (list) {
    var base = location.pathname.replace(/\/$/, "");
    var page = Math.max(1, parseInt(new URLSearchParams(location.search).get("page"), 10) || 1);

    api("/ambebi?page=" + page).then(function (res) {
      if (!res.ok) throw new Error(res.status);
      var data = res.body.data;
      list.textContent = "";

      if (!data.items.length) {
        message(list, T.no_stories);
        return;
      }

      data.items.forEach(function (item) {
        var href = base + "/" + item.id;
        var article = el("article", { "class": "entry" });

        if (item.cover) {
          var coverLink = el("a", { href: href, tabindex: "-1", "aria-hidden": "true" });
          coverLink.appendChild(el("img", { "class": "frame story-cover", src: item.cover, alt: "" }));
          article.appendChild(coverLink);
        }

        var text = el("div", { "class": "entry-text" });
        var heading = el("h2");
        heading.appendChild(el("a", { href: href }, item.title));
        text.appendChild(heading);
        text.appendChild(el("p", { "class": "meta" }, niceDate(item.published_at)));
        if (item.excerpt) text.appendChild(el("p", {}, item.excerpt));
        text.appendChild(el("a", { "class": "more", href: href }, T.read_more));
        article.appendChild(text);

        list.appendChild(article);
      });

      /* Newer | Page 2 of 5 | Older */
      if (data.pages > 1) {
        var pager = document.getElementById("pager");
        var pageLink = function (n) { return n === 1 ? base : base + "?page=" + n; };
        pager.appendChild(data.page > 1 ? el("a", { href: pageLink(data.page - 1), rel: "prev" }, T.newer) : el("span"));
        pager.appendChild(el("span", {}, fill(T.page_of, { n: data.page, total: data.pages })));
        pager.appendChild(data.page < data.pages ? el("a", { href: pageLink(data.page + 1), rel: "next" }, T.older) : el("span"));
        pager.hidden = false;
      }
    }).catch(function () {
      message(list, T.load_failed);
    });
  }

  /* --- One story --- */
  if (story) {
    var body = document.getElementById("story-body");

    api("/ambebi/" + story.getAttribute("data-id")).then(function (res) {
      if (res.status === 404) {
        message(body, T.story_not_found);
        return;
      }
      if (!res.ok) throw new Error(res.status);

      var post = res.body.data;
      story.querySelector("h1").textContent = post.title;
      document.getElementById("story-date").textContent = niceDate(post.published_at);

      if (post.cover) {
        story.insertBefore(el("img", { "class": "frame", src: post.cover, alt: "" }), body);
      }

      body.textContent = "";
      post.body.split(/\n\s*\n/).forEach(function (paragraph) {
        if (paragraph.trim()) body.appendChild(el("p", {}, paragraph.trim()));
      });

      /* More photos: each opens the full-size image */
      var photos = document.getElementById("story-photos");
      post.photos.forEach(function (photo) {
        var figure = el("figure");
        var link = el("a", { href: photo.url });
        link.appendChild(el("img", { "class": "frame", src: photo.thumb, alt: photo.caption, loading: "lazy" }));
        figure.appendChild(link);
        if (photo.caption) figure.appendChild(el("figcaption", {}, photo.caption));
        photos.appendChild(figure);
      });
    }).catch(function () {
      message(body, T.load_failed);
    });
  }
})();
