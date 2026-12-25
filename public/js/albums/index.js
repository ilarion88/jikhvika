/* Photo Albums list (/albums, /en/albums) <- GET /api/albums. Needs js/site.js. */
(function () {
  var T = Site.T;
  var el = Site.el;
  var list = document.getElementById("albums");
  var base = location.pathname.replace(/\/$/, "");

  Site.api("/albums").then(function (albums) {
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
    Site.message(list, T.load_failed);
  });
})();
