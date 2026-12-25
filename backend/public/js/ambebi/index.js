/* Ambebi list (/ambebi, /en/ambebi, ?page=2) <- GET /api/ambebi?page=2. Needs js/site.js. */
(function () {
  var T = Site.T;
  var el = Site.el;
  var list = document.getElementById("stories");
  var base = location.pathname.replace(/\/$/, "");
  var page = Math.max(1, parseInt(new URLSearchParams(location.search).get("page"), 10) || 1);

  Site.api("/ambebi?page=" + page).then(function (data) {
    list.textContent = "";

    if (!data.items.length) {
      Site.message(list, T.no_stories);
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
      text.appendChild(el("p", { "class": "meta" }, Site.niceDate(item.published_at)));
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
      pager.appendChild(el("span", {}, Site.fill(T.page_of, { n: data.page, total: data.pages })));
      pager.appendChild(data.page < data.pages ? el("a", { href: pageLink(data.page + 1), rel: "next" }, T.older) : el("span"));
      pager.hidden = false;
    }
  }).catch(function () {
    Site.message(list, T.load_failed);
  });
})();
