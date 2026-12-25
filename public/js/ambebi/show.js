/* One Ambebi story (/ambebi/3, /en/ambebi/3) <- GET /api/ambebi/3. Needs js/site.js. */
(function () {
  var T = Site.T;
  var el = Site.el;
  var story = document.getElementById("story");
  var body = document.getElementById("story-body");

  Site.api("/ambebi/" + story.getAttribute("data-id")).then(function (post) {
    story.querySelector("h1").textContent = post.title;
    document.getElementById("story-date").textContent = Site.niceDate(post.published_at);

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
  }).catch(function (error) {
    Site.message(body, error.status === 404 ? T.story_not_found : T.load_failed);
  });
})();
